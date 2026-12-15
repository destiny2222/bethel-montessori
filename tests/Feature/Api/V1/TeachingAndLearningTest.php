<?php

use App\Models\AcademicSession;
use App\Models\Branch;
use App\Models\ClassModel;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    Storage::fake('private');

    $this->seed([
        RolePermissionSeeder::class,
        BranchSeeder::class,
    ]);
});

test('teacher can create lessons, topics, lesson plans, assignments, and syllabi in their branch', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $teacher = User::factory()->create(['branch_id' => $gra->id]);
    $teacher->assignRole('teacher');
    $teacher->branches()->sync([$gra->id]);

    $session = AcademicSession::factory()->create(['branch_id' => $gra->id]);
    $classModel = ClassModel::factory()->create(['branch_id' => $gra->id]);
    $section = Section::factory()->create(['branch_id' => $gra->id, 'class_model_id' => $classModel->id]);
    $subject = Subject::factory()->create(['branch_id' => $gra->id]);

    Sanctum::actingAs($teacher);

    // 1. Lesson
    $lessonResponse = $this->postJson('/api/v1/lessons', [
        'academic_session_id' => $session->id,
        'class_model_id' => $classModel->id,
        'section_id' => $section->id,
        'subject_id' => $subject->id,
        'title' => 'Algebraic Expressions',
        'description' => 'Introduction to variables and linear equations.',
    ]);
    $lessonResponse->assertCreated()->assertJsonPath('data.title', 'Algebraic Expressions');
    $lessonId = $lessonResponse->json('data.id');

    // 2. Topic
    $topicResponse = $this->postJson('/api/v1/topics', [
        'lesson_id' => $lessonId,
        'title' => 'Solving Linear Equations in One Variable',
    ]);
    $topicResponse->assertCreated()->assertJsonPath('data.lesson_id', $lessonId);
    $topicId = $topicResponse->json('data.id');

    // 3. Lesson Plan
    $this->postJson('/api/v1/lesson-plans', [
        'academic_session_id' => $session->id,
        'class_model_id' => $classModel->id,
        'section_id' => $section->id,
        'subject_id' => $subject->id,
        'lesson_id' => $lessonId,
        'topic_id' => $topicId,
        'lesson_date' => '2026-10-15',
        'start_time' => '09:00',
        'end_time' => '10:00',
        'objectives' => 'Students will solve 10 linear equations.',
        'teaching_method' => 'Guided problem solving',
    ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'planned');

    // 4. Assignment with PDF attachment
    $assignmentFile = UploadedFile::fake()->create('algebra-worksheet.pdf', 150, 'application/pdf');
    $this->postJson('/api/v1/assignments', [
        'academic_session_id' => $session->id,
        'class_model_id' => $classModel->id,
        'subject_id' => $subject->id,
        'title' => 'Term Paper on Linear Algebra',
        'due_date' => '2026-10-30',
        'max_marks' => 50,
        'file' => $assignmentFile,
    ])
        ->assertCreated()
        ->assertJsonPath('data.original_filename', 'algebra-worksheet.pdf');

    // 5. Syllabus
    $syllabusFile = UploadedFile::fake()->create('jss1-math-syllabus.pdf', 200, 'application/pdf');
    $this->postJson('/api/v1/syllabi', [
        'academic_session_id' => $session->id,
        'class_model_id' => $classModel->id,
        'subject_id' => $subject->id,
        'title' => 'First Term Mathematics Syllabus',
        'file' => $syllabusFile,
    ])
        ->assertCreated()
        ->assertJsonPath('data.original_filename', 'jss1-math-syllabus.pdf');
});

test('homework lifecycle: teacher creates homework, student submits work, and teacher evaluates submission', function (): void {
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

    // 1. Teacher creates homework
    Sanctum::actingAs($teacher);

    $hwResponse = $this->postJson('/api/v1/homeworks', [
        'academic_session_id' => $session->id,
        'class_model_id' => $classModel->id,
        'subject_id' => $subject->id,
        'title' => 'Chapter 2 Practice Questions',
        'homework_date' => '2026-10-10',
        'submission_date' => '2026-10-14',
        'max_marks' => 20,
    ]);
    $hwResponse->assertCreated();
    $homeworkId = $hwResponse->json('data.id');

    // 2. Student submits homework
    Sanctum::actingAs($studentUser);

    $submissionFile = UploadedFile::fake()->create('my-answers.pdf', 120, 'application/pdf');
    $submitResponse = $this->postJson("/api/v1/homeworks/{$homeworkId}/submissions", [
        'student_id' => $student->id,
        'content' => 'Attached are my solutions to questions 1-5.',
        'file' => $submissionFile,
    ]);
    $submitResponse->assertCreated()
        ->assertJsonPath('data.status', 'submitted')
        ->assertJsonPath('data.original_filename', 'my-answers.pdf');

    $submissionId = $submitResponse->json('data.id');

    // 3. Teacher evaluates the submission
    Sanctum::actingAs($teacher);

    $this->postJson("/api/v1/homeworks/{$homeworkId}/submissions/{$submissionId}/evaluate", [
        'marks_obtained' => 18.5,
        'evaluation_remarks' => 'Well structured solutions!',
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.status', 'evaluated')
        ->assertJsonPath('data.marks_obtained', 18.5);
});

test('study materials validate allowed mime types, store on private disk, and generate working temporary signed download urls', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $teacher = User::factory()->create(['branch_id' => $gra->id]);
    $teacher->assignRole('teacher');
    $teacher->branches()->sync([$gra->id]);

    $session = AcademicSession::factory()->create(['branch_id' => $gra->id]);
    $classModel = ClassModel::factory()->create(['branch_id' => $gra->id]);
    $subject = Subject::factory()->create(['branch_id' => $gra->id]);

    Sanctum::actingAs($teacher);

    // Disallowed file extension (.exe) must fail validation
    $badFile = UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload');
    $this->postJson('/api/v1/study-materials', [
        'academic_session_id' => $session->id,
        'class_model_id' => $classModel->id,
        'subject_id' => $subject->id,
        'title' => 'Invalid Executable',
        'file' => $badFile,
    ])->assertUnprocessable();

    // Valid PDF upload
    $pdfFile = UploadedFile::fake()->create('lecture-notes.pdf', 250, 'application/pdf');
    $uploadResponse = $this->postJson('/api/v1/study-materials', [
        'academic_session_id' => $session->id,
        'class_model_id' => $classModel->id,
        'subject_id' => $subject->id,
        'title' => 'Week 1 Lecture Notes',
        'file' => $pdfFile,
    ]);

    $uploadResponse->assertCreated()
        ->assertJsonPath('data.original_filename', 'lecture-notes.pdf');

    $downloadUrl = $uploadResponse->json('data.download_url');
    expect($downloadUrl)->toContain('signature=');

    // Signed download URL works
    $this->get($downloadUrl)->assertSuccessful();
});

test('teaching policies enforce both spatie permission and branch ownership', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();
    $aduwawa = Branch::query()->where('code', 'aduwawa')->firstOrFail();

    $session = AcademicSession::factory()->create(['branch_id' => $aduwawa->id]);
    $classModel = ClassModel::factory()->create(['branch_id' => $aduwawa->id]);
    $subject = Subject::factory()->create(['branch_id' => $aduwawa->id]);

    $aduwawaLesson = Lesson::query()->create([
        'branch_id' => $aduwawa->id,
        'academic_session_id' => $session->id,
        'class_model_id' => $classModel->id,
        'subject_id' => $subject->id,
        'title' => 'Aduwawa Biology Lesson',
    ]);

    // GRA teacher has `teaching.update` permission, but cannot update Aduwawa lesson
    $graTeacher = User::factory()->create(['branch_id' => $gra->id]);
    $graTeacher->assignRole('teacher');
    $graTeacher->branches()->sync([$gra->id]);

    Sanctum::actingAs($graTeacher);

    $this->putJson("/api/v1/lessons/{$aduwawaLesson->id}", [
        'title' => 'Unauthorized Cross-Branch Edit',
    ])->assertForbidden();
});
