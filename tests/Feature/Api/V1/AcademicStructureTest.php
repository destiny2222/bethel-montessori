<?php

use App\Models\AcademicSession;
use App\Models\Branch;
use App\Models\ClassModel;
use App\Models\Classroom;
use App\Models\Section;
use App\Models\Staff;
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
});

test('school admin can create academic session, subjects, classes, sections, staff, classrooms, and routines', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $schoolAdmin = User::factory()->create(['branch_id' => $gra->id]);
    $schoolAdmin->assignRole('school_admin');
    $schoolAdmin->branches()->sync([$gra->id]);

    Sanctum::actingAs($schoolAdmin);

    // 1. Academic Session
    $sessionResponse = $this->postJson('/api/v1/academic-sessions', [
        'name' => '2026/2027',
        'term' => 'First Term',
        'start_date' => '2026-09-07',
        'end_date' => '2026-12-18',
        'is_current' => true,
    ]);
    $sessionResponse->assertCreated()->assertJsonPath('data.is_current', true);
    $sessionId = $sessionResponse->json('data.id');

    // 2. Subject
    $subjectResponse = $this->postJson('/api/v1/subjects', [
        'name' => 'Physics',
        'code' => 'PHY101',
        'type' => 'both',
    ]);
    $subjectResponse->assertCreated()->assertJsonPath('data.code', 'PHY101');
    $subjectId = $subjectResponse->json('data.id');

    // 3. ClassModel with Subject attached
    $classResponse = $this->postJson('/api/v1/school-classes', [
        'program' => 'secondary',
        'name' => 'SSS 1',
        'code' => 'SSS1',
        'level' => 4,
        'subject_ids' => [$subjectId],
    ]);
    $classResponse->assertCreated()->assertJsonPath('data.name', 'SSS 1');
    $classId = $classResponse->json('data.id');

    // 4. Staff (Teacher)
    $staffResponse = $this->postJson('/api/v1/staff', [
        'surname' => 'Omoregie',
        'first_name' => 'Osahon',
        'email' => 'osahon.teacher@school.test',
        'designation' => 'Physics Teacher',
        'department' => 'Sciences',
    ]);
    $staffResponse->assertCreated();
    $staffId = $staffResponse->json('data.id');
    expect($staffResponse->json('data.employee_number'))->toStartWith('GRA/STF/');

    // 5. Section with Class Teacher
    $sectionResponse = $this->postJson('/api/v1/sections', [
        'class_model_id' => $classId,
        'class_teacher_id' => $staffId,
        'name' => 'Science A',
        'capacity' => 30,
    ]);
    $sectionResponse->assertCreated()->assertJsonPath('data.name', 'Science A');
    $sectionId = $sectionResponse->json('data.id');

    // 6. Teacher Subject Assignment
    $this->postJson('/api/v1/teacher-subjects', [
        'academic_session_id' => $sessionId,
        'staff_id' => $staffId,
        'class_model_id' => $classId,
        'section_id' => $sectionId,
        'subject_id' => $subjectId,
    ])->assertCreated();

    // 7. Classroom & Class Routine
    $classroom = Classroom::factory()->create(['branch_id' => $gra->id]);

    $this->postJson('/api/v1/class-routines', [
        'academic_session_id' => $sessionId,
        'class_model_id' => $classId,
        'section_id' => $sectionId,
        'subject_id' => $subjectId,
        'staff_id' => $staffId,
        'classroom_id' => $classroom->id,
        'day_of_week' => 'monday',
        'start_time' => '08:00',
        'end_time' => '09:00',
    ])
        ->assertCreated()
        ->assertJsonPath('data.day_of_week', 'monday')
        ->assertJsonPath('data.subject.code', 'PHY101');
});

test('student can be assigned to multiple classes in a session and promoted to a new session', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $schoolAdmin = User::factory()->create(['branch_id' => $gra->id]);
    $schoolAdmin->assignRole('school_admin');
    $schoolAdmin->branches()->sync([$gra->id]);

    $session1 = AcademicSession::factory()->create([
        'branch_id' => $gra->id,
        'name' => '2025/2026',
        'is_current' => false,
    ]);
    $session2 = AcademicSession::factory()->create([
        'branch_id' => $gra->id,
        'name' => '2026/2027',
        'is_current' => true,
    ]);

    $jss1 = ClassModel::factory()->create(['branch_id' => $gra->id, 'name' => 'JSS 1', 'level' => 1]);
    $extraCodingClass = ClassModel::factory()->create(['branch_id' => $gra->id, 'name' => 'Coding Club', 'level' => 1]);
    $jss2 = ClassModel::factory()->create(['branch_id' => $gra->id, 'name' => 'JSS 2', 'level' => 2]);

    $sectionA = Section::factory()->create(['branch_id' => $gra->id, 'class_model_id' => $jss1->id, 'name' => 'A']);
    $sectionB = Section::factory()->create(['branch_id' => $gra->id, 'class_model_id' => $jss2->id, 'name' => 'B']);

    $student = Student::factory()->create(['branch_id' => $gra->id]);

    Sanctum::actingAs($schoolAdmin);

    // Assign primary class in session 1
    $this->postJson("/api/v1/students/{$student->id}/classes", [
        'academic_session_id' => $session1->id,
        'class_model_id' => $jss1->id,
        'section_id' => $sectionA->id,
        'roll_number' => '001',
    ])->assertCreated();

    // Assign secondary/elective class in same session (multi-class support per TDD 7.3)
    $this->postJson("/api/v1/students/{$student->id}/classes", [
        'academic_session_id' => $session1->id,
        'class_model_id' => $extraCodingClass->id,
    ])->assertCreated();

    expect($student->studentClasses()->where('academic_session_id', $session1->id)->count())->toBe(2);

    // Promote student to JSS 2 in Session 2
    $this->postJson("/api/v1/students/{$student->id}/promote", [
        'target_academic_session_id' => $session2->id,
        'target_class_model_id' => $jss2->id,
        'target_section_id' => $sectionB->id,
        'roll_number' => '001',
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.class_model.name', 'JSS 2')
        ->assertJsonPath('data.is_current', true);

    expect($student->studentClasses()->where('academic_session_id', $session1->id)->where('is_current', true)->count())->toBe(0)
        ->and($student->studentClasses()->where('academic_session_id', $session1->id)->where('status', 'promoted')->count())->toBe(2)
        ->and($student->studentClasses()->where('academic_session_id', $session2->id)->where('is_current', true)->count())->toBe(1);
});

test('academic structure policies enforce both spatie permission and branch ownership', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();
    $aduwawa = Branch::query()->where('code', 'aduwawa')->firstOrFail();

    $aduwawaClass = ClassModel::factory()->create(['branch_id' => $aduwawa->id, 'name' => 'Aduwawa JSS 1']);
    $graClass = ClassModel::factory()->create(['branch_id' => $gra->id, 'name' => 'GRA JSS 1']);

    // 1. GRA School Admin has `academics.update` permission, but cannot update Aduwawa class
    $graAdmin = User::factory()->create(['branch_id' => $gra->id]);
    $graAdmin->assignRole('school_admin');
    $graAdmin->branches()->sync([$gra->id]);

    Sanctum::actingAs($graAdmin);

    $this->putJson("/api/v1/school-classes/{$aduwawaClass->id}", [
        'name' => 'Hijacked Class',
    ])->assertForbidden();

    // 2. GRA Teacher belongs to GRA branch, can view GRA class, but lacks `academics.update` permission
    $graTeacher = User::factory()->create(['branch_id' => $gra->id]);
    $graTeacher->assignRole('teacher');
    $graTeacher->branches()->sync([$gra->id]);

    Sanctum::actingAs($graTeacher);

    $this->getJson("/api/v1/school-classes/{$graClass->id}")
        ->assertSuccessful();

    $this->putJson("/api/v1/school-classes/{$graClass->id}", [
        'name' => 'Teacher Modified Class',
    ])->assertForbidden();
});
