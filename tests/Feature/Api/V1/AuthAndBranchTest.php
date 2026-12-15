<?php

use App\Models\Admin;
use App\Models\Branch;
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

test('a user can log in and receive token, roles, permissions, and branch context', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $user = User::factory()->create([
        'email' => 'teacher@school.test',
        'password' => 'secret123',
        'branch_id' => $gra->id,
    ]);
    $user->assignRole('teacher');
    $user->branches()->sync([$gra->id]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'teacher@school.test',
        'password' => 'secret123',
        'device_name' => 'pest-suite',
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.email', 'teacher@school.test')
        ->assertJsonPath('data.user.account_type', 'user')
        ->assertJsonPath('data.user.current_branch.code', 'gra')
        ->assertJsonFragment(['roles' => ['teacher']])
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'token',
                'token_type',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'branch_id',
                    'current_branch',
                    'accessible_branches',
                    'roles',
                    'permissions',
                ],
            ],
        ]);
});

test('an admin model can also log in via the unified v1 login endpoint', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $admin = Admin::factory()->superAdmin()->create([
        'email' => 'admin@school.test',
        'password' => 'adminsecret',
        'branch_id' => $gra->id,
    ]);
    $admin->assignRole('super_admin');

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'admin@school.test',
        'password' => 'adminsecret',
        'guard' => 'admin',
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.account_type', 'admin')
        ->assertJsonPath('data.user.is_super_admin', true)
        ->assertJsonPath('data.user.current_branch.code', 'gra');
});

test('authenticated user can fetch me endpoint and switch between accessible branches', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();
    $aduwawa = Branch::query()->where('code', 'aduwawa')->firstOrFail();

    $user = User::factory()->create([
        'branch_id' => $gra->id,
    ]);
    $user->assignRole('school_admin');
    $user->branches()->sync([$gra->id, $aduwawa->id]);

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/auth/me')
        ->assertSuccessful()
        ->assertJsonPath('data.branch_id', $gra->id);

    $this->postJson('/api/v1/auth/switch-branch', [
        'branch_id' => $aduwawa->id,
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.current_branch.code', 'aduwawa')
        ->assertJsonPath('data.user.branch_id', $aduwawa->id);

    expect($user->fresh()->branch_id)->toBe($aduwawa->id);
});

test('a user cannot switch to or pass X-Branch-Id for an unauthorized branch', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();
    $aduwawa = Branch::query()->where('code', 'aduwawa')->firstOrFail();

    $user = User::factory()->create([
        'branch_id' => $gra->id,
    ]);
    $user->assignRole('teacher');
    $user->branches()->sync([$gra->id]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/auth/switch-branch', [
        'branch_id' => $aduwawa->id,
    ])
        ->assertForbidden()
        ->assertJsonPath('success', false);

    $this->withHeader('X-Branch-Id', $aduwawa->id)
        ->getJson('/api/v1/auth/me')
        ->assertForbidden()
        ->assertJsonPath('success', false);
});

test('super admin can create, update, list, and soft-delete non-main branches', function (): void {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('super_admin');

    Sanctum::actingAs($superAdmin);

    $createResponse = $this->postJson('/api/v1/branches', [
        'code' => 'ekpoma',
        'name' => 'Ekpoma Campus',
        'address' => '10 University Way, Ekpoma',
        'phone' => '08001000003',
        'email' => 'ekpoma@school.test',
        'features' => ['online_enrollment' => true],
        'is_main' => false,
        'is_active' => true,
    ]);

    $createResponse->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.code', 'ekpoma');

    $branchId = $createResponse->json('data.id');

    $this->putJson("/api/v1/branches/{$branchId}", [
        'name' => 'Ekpoma Annex Campus',
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.name', 'Ekpoma Annex Campus');

    $this->getJson('/api/v1/branches')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 3);

    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $this->deleteJson("/api/v1/branches/{$gra->id}")
        ->assertUnprocessable()
        ->assertJsonPath('success', false);

    $this->deleteJson("/api/v1/branches/{$branchId}")
        ->assertSuccessful()
        ->assertJsonPath('success', true);

    $this->assertSoftDeleted('branches', ['id' => $branchId]);
});

test('non-authorized user cannot create or delete branches', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $teacher = User::factory()->create(['branch_id' => $gra->id]);
    $teacher->assignRole('teacher');
    $teacher->branches()->sync([$gra->id]);

    Sanctum::actingAs($teacher);

    $this->postJson('/api/v1/branches', [
        'code' => 'ugbowo',
        'name' => 'Ugbowo Campus',
        'address' => 'Ugbowo Lagos Road',
    ])->assertForbidden();

    $this->deleteJson("/api/v1/branches/{$gra->id}")
        ->assertForbidden();
});

test('policy requires both spatie permission and branch assignment for resource-level actions', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();
    $aduwawa = Branch::query()->where('code', 'aduwawa')->firstOrFail();

    $schoolAdmin = User::factory()->create(['branch_id' => $gra->id]);
    $schoolAdmin->assignRole('school_admin'); // has branches.update permission
    $schoolAdmin->branches()->sync([$gra->id]); // only assigned to GRA

    Sanctum::actingAs($schoolAdmin);

    // Allowed: has branches.update AND is assigned to GRA
    $this->putJson("/api/v1/branches/{$gra->id}", [
        'name' => 'GRA Updated Name',
    ])->assertSuccessful();

    // Denied by Policy: has branches.update permission, but NOT assigned to Aduwawa branch
    $this->putJson("/api/v1/branches/{$aduwawa->id}", [
        'name' => 'Aduwawa Unauthorized Update',
    ])->assertForbidden();
});

test('unauthenticated guests can fetch public branches listing and details', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();

    // 1. Fetch paginated public branches
    $response = $this->getJson('/api/v1/branches');
    $response->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                '*' => ['id', 'code', 'name', 'address', 'is_main', 'is_active'],
            ],
            'meta',
        ]);

    // 2. Fetch all public branches without pagination (branches/all)
    $allResponse = $this->getJson('/api/v1/branches/all');
    $allResponse->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                '*' => ['id', 'code', 'name'],
            ],
        ]);
    expect($allResponse->json('data'))->toHaveCount(2);

    // 3. Fetch single public branch
    $showResponse = $this->getJson("/api/v1/branches/{$gra->id}");
    $showResponse->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.code', 'gra');

    // 4. Mutation endpoints remain strictly protected
    $this->postJson('/api/v1/branches', ['name' => 'Attempt'])
        ->assertUnauthorized();
});
