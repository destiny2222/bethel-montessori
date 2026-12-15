<?php

use App\Enums\EnrollmentStatus;
use App\Models\Branch;
use App\Models\EnrollmentApplication;
use App\Models\Guardian;
use App\Models\Setting;
use App\Models\Student;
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

test('public user can submit an online enrollment application without authentication', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $response = $this->postJson('/api/v1/enrollments', [
        'branch_id' => $gra->id,
        'program' => 'primary',
        'surname' => 'Osagie',
        'first_name' => 'Efosa',
        'middle_name' => 'Nosakhare',
        'gender' => 'male',
        'dob' => '2018-05-14',
        'place_of_birth' => 'Benin City',
        'address' => '22 Airport Road, Benin City',
        'state_of_origin' => 'Edo',
        'lga' => 'Oredo',
        'religion' => 'Christianity',
        'previous_school' => 'Bright Star Nursery',
        'last_class_passed' => 'Nursery 3',
        'blood_group' => 'O+',
        'genotype' => 'AA',
        'parent_name' => 'Dr. Osagie Igbinedion',
        'parent_email' => 'osagie.parent@example.com',
        'parent_phone' => '08031234567',
        'occupation' => 'Surgeon',
        'relationship' => 'father',
        'parent_address' => '22 Airport Road, Benin City',
    ]);

    $response->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.program', 'primary')
        ->assertJsonPath('data.surname', 'Osagie')
        ->assertJsonPath('data.branch.code', 'gra');

    $this->assertDatabaseHas('enrollment_applications', [
        'branch_id' => $gra->id,
        'surname' => 'Osagie',
        'parent_email' => 'osagie.parent@example.com',
        'status' => EnrollmentStatus::Pending->value,
    ]);
});

test('public user can fetch dynamic enrollment configuration without authentication', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    // 1. Fetch default enrollment configuration
    $response = $this->getJson('/api/v1/enrollments/config');

    $response->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'programFees' => [
                    'nursery' => ['name', 'age', 'fee', 'amount'],
                    'primary' => ['name', 'age', 'fee', 'amount'],
                    'secondary' => ['name', 'age', 'fee', 'amount'],
                ],
                'branches',
                'branchesById',
                'branchList',
            ],
        ])
        ->assertJsonPath('data.programFees.nursery.amount', 20000)
        ->assertJsonPath('data.programFees.primary.amount', 25000)
        ->assertJsonPath('data.programFees.secondary.amount', 30000)
        ->assertJsonPath('data.branches.gra.id', $gra->id);

    // 2. Override with custom branch settings
    Setting::query()->create([
        'branch_id' => $gra->id,
        'group' => 'fees',
        'key' => 'enrollment_fee_primary',
        'value' => 35000,
    ]);

    $branchScopedResponse = $this->getJson("/api/v1/enrollments/config?branch_id={$gra->id}");
    $branchScopedResponse->assertSuccessful()
        ->assertJsonPath('data.programFees.primary.amount', 35000)
        ->assertJsonPath('data.programFees.primary.fee', '₦35,000');

    // 3. Public standalone endpoint for programs
    $programsResponse = $this->getJson('/api/v1/enrollments/programs');
    $programsResponse->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'nursery' => ['name', 'age', 'fee', 'amount'],
                'primary' => ['name', 'age', 'fee', 'amount'],
                'secondary' => ['name', 'age', 'fee', 'amount'],
            ],
        ]);
});

test('super admin and school admin can dynamically set programDefs via API', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $schoolAdmin = User::factory()->create(['branch_id' => $gra->id]);
    $schoolAdmin->assignRole('school_admin');
    $schoolAdmin->branches()->sync([$gra->id]);

    $teacher = User::factory()->create(['branch_id' => $gra->id]);
    $teacher->assignRole('teacher');
    $teacher->branches()->sync([$gra->id]);

    $newDefs = [
        'nursery' => [
            'name' => 'Early Explorers (Nursery)',
            'age' => '1 – 4 Years',
            'amount' => 22000,
        ],
        'primary' => [
            'name' => 'Junior Academy (Primary)',
            'age' => '5 – 10 Years',
            'amount' => 28000,
        ],
        'secondary' => [
            'name' => 'Senior College',
            'age' => '11 – 18 Years',
            'amount' => 35000,
        ],
    ];

    // 1. Unauthenticated / non-admin cannot update
    $this->putJson('/api/v1/enrollments/config', [
        'branch_id' => $gra->id,
        'programDefs' => $newDefs,
    ])->assertUnauthorized();

    Sanctum::actingAs($teacher);
    $this->putJson('/api/v1/enrollments/config', [
        'branch_id' => $gra->id,
        'programDefs' => $newDefs,
    ])->assertForbidden();

    // 2. School Admin can update for their branch
    Sanctum::actingAs($schoolAdmin);
    $updateResponse = $this->putJson('/api/v1/enrollments/config', [
        'branch_id' => $gra->id,
        'programDefs' => $newDefs,
    ]);

    $updateResponse->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.programDefs.nursery.name', 'Early Explorers (Nursery)')
        ->assertJsonPath('data.programDefs.nursery.amount', 22000)
        ->assertJsonPath('data.programDefs.nursery.fee', '₦22,000')
        ->assertJsonPath('data.programDefs.secondary.amount', 35000);

    // 3. Public GET endpoint immediately returns the updated programDefs without auth
    $publicConfig = $this->getJson("/api/v1/enrollments/config?branch_id={$gra->id}");
    $publicConfig->assertSuccessful()
        ->assertJsonPath('data.programFees.nursery.name', 'Early Explorers (Nursery)')
        ->assertJsonPath('data.programFees.nursery.amount', 22000)
        ->assertJsonPath('data.programFees.primary.amount', 28000)
        ->assertJsonPath('data.programFees.secondary.amount', 35000);

    // 4. Standalone public programs endpoint also serves the updated programDefs
    $publicPrograms = $this->getJson("/api/v1/enrollments/programs?branch_id={$gra->id}");
    $publicPrograms->assertSuccessful()
        ->assertJsonPath('data.nursery.name', 'Early Explorers (Nursery)')
        ->assertJsonPath('data.secondary.fee', '₦35,000');
});

test('public users can browse /api/v1/programs and admins can perform full CRUD', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $schoolAdmin = User::factory()->create(['branch_id' => $gra->id]);
    $schoolAdmin->assignRole('school_admin');
    $schoolAdmin->branches()->sync([$gra->id]);

    // 1. Public list of programs without auth
    $listResponse = $this->getJson('/api/v1/programs');
    $listResponse->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                '*' => ['id', 'name', 'code', 'age_range', 'fee_amount', 'fee', 'is_active'],
            ],
        ]);

    // 2. Guest cannot create program
    $this->postJson('/api/v1/programs', [
        'name' => 'Daycare & Toddlers',
        'code' => 'toddlers',
        'age_range' => '6 Months – 2 Years',
        'fee_amount' => 18000,
    ])->assertUnauthorized();

    // 3. School admin creates program
    Sanctum::actingAs($schoolAdmin);
    $createResponse = $this->postJson('/api/v1/programs', [
        'branch_id' => $gra->id,
        'name' => 'Daycare & Toddlers',
        'code' => 'toddlers',
        'age_range' => '6 Months – 2 Years',
        'fee_amount' => 18000,
        'description' => 'Gentle nursery care.',
        'is_active' => true,
    ]);

    $createResponse->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.name', 'Daycare & Toddlers')
        ->assertJsonPath('data.code', 'toddlers')
        ->assertJsonPath('data.fee_amount', 18000);

    $programId = $createResponse->json('data.id');

    // 4. Public single view
    $this->getJson("/api/v1/programs/{$programId}")
        ->assertSuccessful()
        ->assertJsonPath('data.code', 'toddlers');

    // 5. Update program
    $this->putJson("/api/v1/programs/{$programId}", [
        'name' => 'Premium Daycare & Toddlers',
        'fee_amount' => 20000,
    ])->assertSuccessful()
        ->assertJsonPath('data.name', 'Premium Daycare & Toddlers')
        ->assertJsonPath('data.fee_amount', 20000);

    // 6. Delete program
    $this->deleteJson("/api/v1/programs/{$programId}")
        ->assertSuccessful()
        ->assertJsonPath('success', true);

    $this->assertSoftDeleted('admission_programs', ['id' => $programId]);
});

test('school admin can accept a pending enrollment in their branch which creates and links student and guardian', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $schoolAdmin = User::factory()->create(['branch_id' => $gra->id]);
    $schoolAdmin->assignRole('school_admin');
    $schoolAdmin->branches()->sync([$gra->id]);

    $enrollment = EnrollmentApplication::factory()->create([
        'branch_id' => $gra->id,
        'program' => 'secondary',
        'surname' => 'Obaseki',
        'first_name' => 'Amenze',
        'parent_name' => 'Mrs. Adesuwa Obaseki',
        'parent_email' => 'adesuwa@example.com',
        'parent_phone' => '08055554444',
        'relationship' => 'mother',
    ]);

    Sanctum::actingAs($schoolAdmin);

    $response = $this->postJson("/api/v1/enrollments/{$enrollment->id}/review", [
        'action' => 'accept',
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.status', 'accepted')
        ->assertJsonPath('data.student.surname', 'Obaseki');

    $studentId = $response->json('data.student_id');
    expect($studentId)->not->toBeNull();

    $student = Student::query()->with('guardians')->findOrFail($studentId);
    expect($student->admission_number)->toStartWith('GRA/'.now()->format('Y').'/')
        ->and($student->guardians)->toHaveCount(1)
        ->and($student->guardians->first()->email)->toBe('adesuwa@example.com')
        ->and((bool) $student->guardians->first()->pivot->is_primary)->toBeTrue();
});

test('school admin can reject a pending enrollment with a required rejection reason', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $schoolAdmin = User::factory()->create(['branch_id' => $gra->id]);
    $schoolAdmin->assignRole('school_admin');
    $schoolAdmin->branches()->sync([$gra->id]);

    $enrollment = EnrollmentApplication::factory()->create([
        'branch_id' => $gra->id,
    ]);

    Sanctum::actingAs($schoolAdmin);

    // Missing rejection_reason fails validation
    $this->postJson("/api/v1/enrollments/{$enrollment->id}/review", [
        'action' => 'reject',
    ])->assertUnprocessable();

    $this->postJson("/api/v1/enrollments/{$enrollment->id}/review", [
        'action' => 'reject',
        'rejection_reason' => 'Incomplete birth certificate documentation.',
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.status', 'rejected')
        ->assertJsonPath('data.rejection_reason', 'Incomplete birth certificate documentation.');
});

test('enrollment policy enforces both spatie permission and branch ownership', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();
    $aduwawa = Branch::query()->where('code', 'aduwawa')->firstOrFail();

    $aduwawaEnrollment = EnrollmentApplication::factory()->create([
        'branch_id' => $aduwawa->id,
    ]);

    // 1. School Admin assigned ONLY to GRA has `enrollment.review` permission, but NOT for Aduwawa branch
    $graAdmin = User::factory()->create(['branch_id' => $gra->id]);
    $graAdmin->assignRole('school_admin');
    $graAdmin->branches()->sync([$gra->id]);

    Sanctum::actingAs($graAdmin);

    $this->postJson("/api/v1/enrollments/{$aduwawaEnrollment->id}/review", [
        'action' => 'accept',
    ])->assertForbidden();

    // 2. Teacher assigned to Aduwawa belongs to the branch, but lacks `enrollment.review` Spatie permission
    $aduwawaTeacher = User::factory()->create(['branch_id' => $aduwawa->id]);
    $aduwawaTeacher->assignRole('teacher');
    $aduwawaTeacher->branches()->sync([$aduwawa->id]);

    Sanctum::actingAs($aduwawaTeacher);

    $this->postJson("/api/v1/enrollments/{$aduwawaEnrollment->id}/review", [
        'action' => 'accept',
    ])->assertForbidden();
});

test('student policy enforces branch ownership and allows parents to view only their linked children', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $ownChild = Student::factory()->create(['branch_id' => $gra->id, 'surname' => 'Edozien']);
    $otherChild = Student::factory()->create(['branch_id' => $gra->id, 'surname' => 'Igbinedion']);

    $parentUser = User::factory()->create(['branch_id' => $gra->id]);
    $parentUser->assignRole('parent');
    $parentUser->branches()->sync([$gra->id]);

    $guardian = Guardian::factory()->create([
        'branch_id' => $gra->id,
        'user_id' => $parentUser->id,
    ]);
    $guardian->students()->attach($ownChild->id, ['relationship' => 'father', 'is_primary' => true]);

    Sanctum::actingAs($parentUser);

    $this->getJson("/api/v1/students/{$ownChild->id}")
        ->assertSuccessful()
        ->assertJsonPath('data.surname', 'Edozien');

    $this->getJson("/api/v1/students/{$otherChild->id}")
        ->assertForbidden();
});
