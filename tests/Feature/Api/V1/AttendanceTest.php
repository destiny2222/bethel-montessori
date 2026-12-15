<?php

use App\Models\AcademicSession;
use App\Models\Branch;
use App\Models\ClassModel;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentAttendance;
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
});

test('teacher can mark both daily and subject-wise student attendance in their branch', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $teacher = User::factory()->create(['branch_id' => $gra->id]);
    $teacher->assignRole('teacher');
    $teacher->branches()->sync([$gra->id]);

    $session = AcademicSession::factory()->create(['branch_id' => $gra->id]);
    $classModel = ClassModel::factory()->create(['branch_id' => $gra->id]);
    $section = Section::factory()->create(['branch_id' => $gra->id, 'class_model_id' => $classModel->id]);
    $subject = Subject::factory()->create(['branch_id' => $gra->id]);

    $student1 = Student::factory()->create(['branch_id' => $gra->id]);
    $student2 = Student::factory()->create(['branch_id' => $gra->id]);

    Sanctum::actingAs($teacher);

    // 1. Mark Daily Attendance (subject_id = null)
    $dailyResponse = $this->postJson('/api/v1/student-attendances', [
        'academic_session_id' => $session->id,
        'class_model_id' => $classModel->id,
        'section_id' => $section->id,
        'attendance_date' => '2026-10-12',
        'records' => [
            ['student_id' => $student1->id, 'status' => 'present'],
            ['student_id' => $student2->id, 'status' => 'late', 'remarks' => 'Arrived 15 mins late'],
        ],
    ]);

    $dailyResponse->assertCreated()
        ->assertJsonCount(2, 'data');

    // 2. Mark Subject-wise Attendance (subject_id provided) on the same date
    $subjectResponse = $this->postJson('/api/v1/student-attendances', [
        'academic_session_id' => $session->id,
        'class_model_id' => $classModel->id,
        'section_id' => $section->id,
        'subject_id' => $subject->id,
        'attendance_date' => '2026-10-12',
        'records' => [
            ['student_id' => $student1->id, 'status' => 'present'],
            ['student_id' => $student2->id, 'status' => 'absent', 'remarks' => 'Missed Physics lab'],
        ],
    ]);

    $subjectResponse->assertCreated()
        ->assertJsonCount(2, 'data');

    expect(StudentAttendance::query()->whereDate('attendance_date', '2026-10-12')->count())->toBe(4);
});

test('school admin can mark and update staff attendance', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $schoolAdmin = User::factory()->create(['branch_id' => $gra->id]);
    $schoolAdmin->assignRole('school_admin');
    $schoolAdmin->branches()->sync([$gra->id]);

    $staff1 = Staff::factory()->create(['branch_id' => $gra->id]);
    $staff2 = Staff::factory()->create(['branch_id' => $gra->id]);

    Sanctum::actingAs($schoolAdmin);

    $response = $this->postJson('/api/v1/staff-attendances', [
        'attendance_date' => '2026-10-12',
        'records' => [
            ['staff_id' => $staff1->id, 'status' => 'present', 'check_in_time' => '07:45', 'check_out_time' => '15:30'],
            ['staff_id' => $staff2->id, 'status' => 'excused', 'remarks' => 'Medical appointment'],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonCount(2, 'data');

    $attendanceId = $response->json('data.0.id');

    $this->putJson("/api/v1/staff-attendances/{$attendanceId}", [
        'status' => 'half_day',
        'remarks' => 'Left early at noon',
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.status', 'half_day');
});

test('student attendance policy enforces both spatie permission and branch ownership', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();
    $aduwawa = Branch::query()->where('code', 'aduwawa')->firstOrFail();

    $session = AcademicSession::factory()->create(['branch_id' => $aduwawa->id]);
    $classModel = ClassModel::factory()->create(['branch_id' => $aduwawa->id]);
    $student = Student::factory()->create(['branch_id' => $aduwawa->id]);

    $aduwawaAttendance = StudentAttendance::query()->create([
        'branch_id' => $aduwawa->id,
        'academic_session_id' => $session->id,
        'class_model_id' => $classModel->id,
        'student_id' => $student->id,
        'attendance_date' => '2026-10-12',
        'status' => 'present',
    ]);

    // 1. Teacher assigned to GRA has `attendance.update` permission, but NOT for Aduwawa branch
    $graTeacher = User::factory()->create(['branch_id' => $gra->id]);
    $graTeacher->assignRole('teacher');
    $graTeacher->branches()->sync([$gra->id]);

    Sanctum::actingAs($graTeacher);

    $this->putJson("/api/v1/student-attendances/{$aduwawaAttendance->id}", [
        'status' => 'absent',
    ])->assertForbidden();

    // 2. Accountant assigned to Aduwawa belongs to the branch, but lacks `attendance.update` Spatie permission
    $aduwawaAccountant = User::factory()->create(['branch_id' => $aduwawa->id]);
    $aduwawaAccountant->assignRole('accountant');
    $aduwawaAccountant->branches()->sync([$aduwawa->id]);

    Sanctum::actingAs($aduwawaAccountant);

    $this->putJson("/api/v1/student-attendances/{$aduwawaAttendance->id}", [
        'status' => 'absent',
    ])->assertForbidden();

    // 3. Teacher assigned to Aduwawa has BOTH `attendance.update` permission AND Aduwawa branch assignment
    $aduwawaTeacher = User::factory()->create(['branch_id' => $aduwawa->id]);
    $aduwawaTeacher->assignRole('teacher');
    $aduwawaTeacher->branches()->sync([$aduwawa->id]);

    Sanctum::actingAs($aduwawaTeacher);

    $this->putJson("/api/v1/student-attendances/{$aduwawaAttendance->id}", [
        'status' => 'absent',
        'remarks' => 'Verified absence',
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.status', 'absent');
});
