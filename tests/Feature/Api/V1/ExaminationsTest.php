<?php

use App\Models\AcademicSession;
use App\Models\Branch;
use App\Models\ClassModel;
use App\Models\Exam;
use App\Models\ExamType;
use App\Models\Mark;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\GradeScaleSeeder;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        BranchSeeder::class,
        GradeScaleSeeder::class,
    ]);
});

test('school admin and teacher can set up exams, enter marks, and auto-calculate grades from grade scale', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $schoolAdmin = User::factory()->create(['branch_id' => $gra->id]);
    $schoolAdmin->assignRole('school_admin');
    $schoolAdmin->branches()->sync([$gra->id]);

    $teacher = User::factory()->create(['branch_id' => $gra->id]);
    $teacher->assignRole('teacher');
    $teacher->branches()->sync([$gra->id]);

    $session = AcademicSession::factory()->create(['branch_id' => $gra->id]);
    $classModel = ClassModel::factory()->create(['branch_id' => $gra->id]);
    $section = Section::factory()->create(['branch_id' => $gra->id, 'class_model_id' => $classModel->id]);
    $subject = Subject::factory()->create(['branch_id' => $gra->id]);
    $student1 = Student::factory()->create(['branch_id' => $gra->id]);
    $student2 = Student::factory()->create(['branch_id' => $gra->id]);

    Sanctum::actingAs($schoolAdmin);

    // 1. Create ExamType with sum calculation rule
    $typeResponse = $this->postJson('/api/v1/exam-types', [
        'name' => 'End of Term Examination',
        'default_weight' => 100,
        'calculation_rules' => ['mode' => 'sum'],
    ]);
    $typeResponse->assertCreated();
    $examTypeId = $typeResponse->json('data.id');

    // 2. Create Exam
    $examResponse = $this->postJson('/api/v1/exams', [
        'academic_session_id' => $session->id,
        'exam_type_id' => $examTypeId,
        'name' => 'First Term Exam 2026',
        'start_date' => '2026-11-20',
        'end_date' => '2026-12-05',
    ]);
    $examResponse->assertCreated();
    $examId = $examResponse->json('data.id');

    // 3. Create Exam Schedule
    $this->postJson('/api/v1/exam-schedules', [
        'exam_id' => $examId,
        'class_model_id' => $classModel->id,
        'section_id' => $section->id,
        'subject_id' => $subject->id,
        'exam_date' => '2026-11-22',
        'start_time' => '09:00',
        'end_time' => '11:00',
        'max_ca_marks' => 40,
        'max_exam_marks' => 60,
        'pass_marks' => 40,
    ])->assertCreated();

    // 4. Teacher enters marks -> total_score and grade are automatically resolved from GradeScale
    Sanctum::actingAs($teacher);

    $marksResponse = $this->postJson('/api/v1/marks', [
        'exam_id' => $examId,
        'class_model_id' => $classModel->id,
        'section_id' => $section->id,
        'subject_id' => $subject->id,
        'records' => [
            ['student_id' => $student1->id, 'ca_score' => 32, 'exam_score' => 45], // Total 77 => Grade A
            ['student_id' => $student2->id, 'ca_score' => 20, 'exam_score' => 35], // Total 55 => Grade C
        ],
    ]);

    $marksResponse->assertCreated()
        ->assertJsonCount(2, 'data');

    $student1Mark = Mark::query()->where('student_id', $student1->id)->firstOrFail();
    $student2Mark = Mark::query()->where('student_id', $student2->id)->firstOrFail();

    expect((float) $student1Mark->total_score)->toBe(77.0)
        ->and($student1Mark->grade)->toBe('A')
        ->and((float) $student2Mark->total_score)->toBe(55.0)
        ->and($student2Mark->grade)->toBe('C');
});

test('question bank and online exam auto-grading work for mcq, true_false, and fill_blank questions', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $teacher = User::factory()->create(['branch_id' => $gra->id]);
    $teacher->assignRole('teacher');
    $teacher->branches()->sync([$gra->id]);

    $studentUser = User::factory()->create(['branch_id' => $gra->id]);
    $studentUser->assignRole('student');
    $studentUser->branches()->sync([$gra->id]);

    $student = Student::factory()->create([
        'branch_id' => $gra->id,
        'user_id' => $studentUser->id,
    ]);

    $session = AcademicSession::factory()->create(['branch_id' => $gra->id]);
    $classModel = ClassModel::factory()->create(['branch_id' => $gra->id]);
    $subject = Subject::factory()->create(['branch_id' => $gra->id]);

    Sanctum::actingAs($teacher);

    // 1. MCQ Question (5 marks)
    $mcqResponse = $this->postJson('/api/v1/questions', [
        'class_model_id' => $classModel->id,
        'subject_id' => $subject->id,
        'type' => 'mcq',
        'question_text' => 'What is 12 x 12?',
        'marks' => 5,
        'options' => [
            ['option_text' => '120', 'is_correct' => false],
            ['option_text' => '144', 'is_correct' => true],
            ['option_text' => '164', 'is_correct' => false],
        ],
    ]);
    $mcqResponse->assertCreated();
    $mcqId = $mcqResponse->json('data.id');
    $correctOptionId = collect($mcqResponse->json('data.options'))->firstWhere('is_correct', true)['id'];

    // 2. True/False Question (3 marks)
    $tfResponse = $this->postJson('/api/v1/questions', [
        'class_model_id' => $classModel->id,
        'subject_id' => $subject->id,
        'type' => 'true_false',
        'question_text' => 'Zero is an even number.',
        'marks' => 3,
        'correct_answer' => 'true',
    ]);
    $tfResponse->assertCreated();
    $tfId = $tfResponse->json('data.id');

    // 3. Fill in the Blank Question (2 marks)
    $fbResponse = $this->postJson('/api/v1/questions', [
        'class_model_id' => $classModel->id,
        'subject_id' => $subject->id,
        'type' => 'fill_blank',
        'question_text' => 'The square root of 81 is ____.',
        'marks' => 2,
        'correct_answer' => '9',
    ]);
    $fbResponse->assertCreated();
    $fbId = $fbResponse->json('data.id');

    // 4. Create Online Exam with all 3 questions (Total = 10 marks, pass = 60%)
    $onlineExamResponse = $this->postJson('/api/v1/online-exams', [
        'academic_session_id' => $session->id,
        'class_model_id' => $classModel->id,
        'subject_id' => $subject->id,
        'title' => 'Mid-Term CBT Quiz',
        'starts_at' => now()->subHour()->toISOString(),
        'ends_at' => now()->addHours(2)->toISOString(),
        'duration_minutes' => 30,
        'pass_percentage' => 60,
        'is_published' => true,
        'question_ids' => [$mcqId, $tfId, $fbId],
    ]);
    $onlineExamResponse->assertCreated();
    $onlineExamId = $onlineExamResponse->json('data.id');

    // 5. Student takes and submits the Online Exam (gets MCQ + True/False right = 8/10 = 80%)
    Sanctum::actingAs($studentUser);

    $attemptResponse = $this->postJson("/api/v1/online-exams/{$onlineExamId}/attempts", [
        'student_id' => $student->id,
        'answers' => [
            ['question_id' => $mcqId, 'selected_option_id' => $correctOptionId],
            ['question_id' => $tfId, 'answer_text' => 'True'],
            ['question_id' => $fbId, 'answer_text' => '8'], // wrong
        ],
    ]);

    $attemptResponse->assertCreated()
        ->assertJsonPath('data.total_marks', 10)
        ->assertJsonPath('data.obtained_marks', 8)
        ->assertJsonPath('data.percentage', 80)
        ->assertJsonPath('data.is_passed', true)
        ->assertJsonPath('data.status', 'submitted');
});

test('mark policy enforces both spatie permission and branch ownership', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();
    $aduwawa = Branch::query()->where('code', 'aduwawa')->firstOrFail();

    $session = AcademicSession::factory()->create(['branch_id' => $aduwawa->id]);
    $classModel = ClassModel::factory()->create(['branch_id' => $aduwawa->id]);
    $subject = Subject::factory()->create(['branch_id' => $aduwawa->id]);
    $student = Student::factory()->create(['branch_id' => $aduwawa->id]);

    $examType = ExamType::query()->create([
        'branch_id' => $aduwawa->id,
        'name' => 'Aduwawa Exam Type',
    ]);
    $exam = Exam::query()->create([
        'branch_id' => $aduwawa->id,
        'academic_session_id' => $session->id,
        'exam_type_id' => $examType->id,
        'name' => 'Aduwawa First Term',
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-15',
    ]);

    $aduwawaMark = Mark::query()->create([
        'branch_id' => $aduwawa->id,
        'academic_session_id' => $session->id,
        'exam_id' => $exam->id,
        'class_model_id' => $classModel->id,
        'subject_id' => $subject->id,
        'student_id' => $student->id,
        'ca_score' => 25,
        'exam_score' => 45,
        'total_score' => 70,
        'grade' => 'A',
    ]);

    // GRA Teacher has `marks.update` permission, but cannot update an Aduwawa mark
    $graTeacher = User::factory()->create(['branch_id' => $gra->id]);
    $graTeacher->assignRole('teacher');
    $graTeacher->branches()->sync([$gra->id]);

    Sanctum::actingAs($graTeacher);

    $this->putJson("/api/v1/marks/{$aduwawaMark->id}", [
        'exam_score' => 55,
    ])->assertForbidden();
});
