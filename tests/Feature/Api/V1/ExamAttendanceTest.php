<?php

use App\Models\AcademicSession;
use App\Models\Branch;
use App\Models\ClassModel;
use App\Models\Exam;
use App\Models\ExamAttendance;
use App\Models\ExamSchedule;
use App\Models\ExamType;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        BranchSeeder::class,
    ]);

    $this->gra = Branch::query()->where('code', 'gra')->firstOrFail();
    $this->aduwawa = Branch::query()->where('code', 'aduwawa')->firstOrFail();

    $this->teacher = User::factory()->create(['branch_id' => $this->gra->id]);
    $this->teacher->assignRole('teacher');
    $this->teacher->branches()->sync([$this->gra->id]);

    $classModel = ClassModel::factory()->create(['branch_id' => $this->gra->id]);
    $examType = ExamType::query()->create(['branch_id' => $this->gra->id, 'name' => 'Terminal Exam']);
    $exam = Exam::query()->create([
        'branch_id' => $this->gra->id,
        'academic_session_id' => AcademicSession::factory()->create(['branch_id' => $this->gra->id])->id,
        'exam_type_id' => $examType->id,
        'name' => 'First Term Exam',
        'start_date' => '2026-11-20',
        'end_date' => '2026-12-05',
    ]);

    $this->schedule = ExamSchedule::query()->create([
        'branch_id' => $this->gra->id,
        'exam_id' => $exam->id,
        'class_model_id' => $classModel->id,
        'subject_id' => Subject::factory()->create(['branch_id' => $this->gra->id])->id,
        'exam_date' => '2026-11-22',
        'start_time' => '09:00',
        'end_time' => '11:00',
    ]);
});

test('a teacher can mark and correct exam attendance for a schedule', function (): void {
    $present = Student::factory()->create(['branch_id' => $this->gra->id]);
    $absent = Student::factory()->create(['branch_id' => $this->gra->id]);

    Sanctum::actingAs($this->teacher);

    $this->postJson('/api/v1/exam-attendances', [
        'exam_schedule_id' => $this->schedule->id,
        'records' => [
            ['student_id' => $present->id, 'status' => 'present'],
            ['student_id' => $absent->id, 'status' => 'absent', 'remarks' => 'Sick'],
        ],
    ])->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonCount(2, 'data');

    $this->postJson('/api/v1/exam-attendances', [
        'exam_schedule_id' => $this->schedule->id,
        'records' => [['student_id' => $absent->id, 'status' => 'late']],
    ])->assertCreated();

    expect(ExamAttendance::query()->count())->toBe(2)
        ->and(ExamAttendance::query()->where('student_id', $absent->id)->value('status'))->toBe('late');

    $this->getJson("/api/v1/exam-attendances?exam_schedule_id={$this->schedule->id}")
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 2);
});

test('students from another branch cannot be marked on a schedule', function (): void {
    $foreignStudent = Student::factory()->create(['branch_id' => $this->aduwawa->id]);

    Sanctum::actingAs($this->teacher);

    $this->postJson('/api/v1/exam-attendances', [
        'exam_schedule_id' => $this->schedule->id,
        'records' => [['student_id' => $foreignStudent->id, 'status' => 'present']],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['records.0.student_id']);
});

test('users without access to the schedule branch cannot mark attendance', function (): void {
    $otherTeacher = User::factory()->create(['branch_id' => $this->aduwawa->id]);
    $otherTeacher->assignRole('teacher');
    $otherTeacher->branches()->sync([$this->aduwawa->id]);

    Sanctum::actingAs($otherTeacher);

    $this->postJson('/api/v1/exam-attendances', [
        'exam_schedule_id' => $this->schedule->id,
        'records' => [['student_id' => Student::factory()->create(['branch_id' => $this->gra->id])->id, 'status' => 'present']],
    ])->assertForbidden();
});

test('a parent only sees exam attendance for their own children', function (): void {
    $child = Student::factory()->create(['branch_id' => $this->gra->id]);
    $otherStudent = Student::factory()->create(['branch_id' => $this->gra->id]);

    foreach ([$child, $otherStudent] as $student) {
        ExamAttendance::query()->create([
            'branch_id' => $this->gra->id,
            'exam_schedule_id' => $this->schedule->id,
            'student_id' => $student->id,
            'status' => 'present',
        ]);
    }

    $parent = User::factory()->create(['branch_id' => $this->gra->id]);
    $parent->assignRole('parent');
    $parent->branches()->sync([$this->gra->id]);
    $guardian = Guardian::factory()->create(['branch_id' => $this->gra->id, 'user_id' => $parent->id]);
    $child->guardians()->attach($guardian->id);

    Sanctum::actingAs($parent);

    $this->getJson('/api/v1/exam-attendances')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.student_id', $child->id);
});
