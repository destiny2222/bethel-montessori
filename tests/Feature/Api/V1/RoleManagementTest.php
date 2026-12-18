<?php

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        BranchSeeder::class,
    ]);

    $this->gra = Branch::query()->where('code', 'gra')->firstOrFail();
    $this->aduwawa = Branch::query()->where('code', 'aduwawa')->firstOrFail();

    $this->superAdmin = User::factory()->create(['branch_id' => $this->gra->id]);
    $this->superAdmin->assignRole('super_admin');

    $this->roleManager = User::factory()->create(['branch_id' => $this->gra->id]);
    $this->roleManager->assignRole('school_admin');
    $this->roleManager->givePermissionTo('roles.manage');
    $this->roleManager->branches()->sync([$this->gra->id]);
});

test('role managers can list roles and grouped permissions', function (): void {
    Sanctum::actingAs($this->roleManager);

    $this->getJson('/api/v1/roles')
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonFragment(['name' => 'teacher', 'is_system' => true]);

    $this->getJson('/api/v1/permissions')
        ->assertSuccessful()
        ->assertJsonPath('data.grouped.roles', ['roles.manage']);
});

test('users without roles.manage cannot manage roles', function (): void {
    $teacher = User::factory()->create(['branch_id' => $this->gra->id]);
    $teacher->assignRole('teacher');
    Sanctum::actingAs($teacher);

    $this->getJson('/api/v1/roles')->assertForbidden();
    $this->postJson('/api/v1/roles', ['name' => 'librarian', 'permissions' => []])->assertForbidden();
});

test('a custom role can be created, updated and deleted with every change audited', function (): void {
    Sanctum::actingAs($this->roleManager);

    $roleId = $this->postJson('/api/v1/roles', [
        'name' => 'exam_officer',
        'permissions' => ['exams.view', 'exams.manage'],
    ])->assertCreated()
        ->assertJsonPath('data.name', 'exam_officer')
        ->assertJsonPath('data.is_system', false)
        ->json('data.id');

    $this->putJson("/api/v1/roles/{$roleId}", [
        'name' => 'chief_exam_officer',
        'permissions' => ['exams.view', 'marks.view'],
    ])->assertSuccessful()
        ->assertJsonPath('data.name', 'chief_exam_officer')
        ->assertJsonPath('data.permissions', ['exams.view', 'marks.view']);

    $this->deleteJson("/api/v1/roles/{$roleId}")->assertSuccessful();

    expect(Role::query()->whereKey($roleId)->exists())->toBeFalse()
        ->and(AuditLog::query()->whereIn('action', ['role.created', 'role.updated', 'role.deleted'])->count())->toBe(3);
});

test('role names must be snake case and unknown permissions are rejected', function (): void {
    Sanctum::actingAs($this->roleManager);

    $this->postJson('/api/v1/roles', [
        'name' => 'Exam Officer',
        'permissions' => ['does.not.exist'],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'permissions.0']);
});

test('system roles cannot be renamed or deleted and super_admin cannot be edited', function (): void {
    Sanctum::actingAs($this->superAdmin);

    $teacherRole = Role::findByName('teacher', 'web');
    $superAdminRole = Role::findByName('super_admin', 'web');

    $this->putJson("/api/v1/roles/{$teacherRole->id}", ['name' => 'tutor'])->assertUnprocessable();
    $this->deleteJson("/api/v1/roles/{$teacherRole->id}")->assertUnprocessable();
    $this->putJson("/api/v1/roles/{$superAdminRole->id}", ['permissions' => []])->assertUnprocessable();

    $this->putJson("/api/v1/roles/{$teacherRole->id}", ['permissions' => ['teaching.view']])
        ->assertSuccessful()
        ->assertJsonPath('data.permissions', ['teaching.view']);
});

test('a role assigned to users cannot be deleted', function (): void {
    Sanctum::actingAs($this->roleManager);

    $role = Role::create(['name' => 'librarian', 'guard_name' => 'web']);
    User::factory()->create(['branch_id' => $this->gra->id])->assignRole($role);

    $this->deleteJson("/api/v1/roles/{$role->id}")->assertUnprocessable();
});

test('role managers can change roles of users in their branch and the change is audited', function (): void {
    Sanctum::actingAs($this->roleManager);

    $staff = User::factory()->create(['branch_id' => $this->gra->id]);
    $staff->assignRole('teacher');

    $this->putJson("/api/v1/users/{$staff->id}/roles", ['roles' => ['teacher', 'accountant']])
        ->assertSuccessful()
        ->assertJsonPath('data.roles', ['teacher', 'accountant']);

    $log = AuditLog::query()->where('action', 'user.roles_updated')->firstOrFail();

    expect($log->old_values)->toBe(['roles' => ['teacher']])
        ->and($log->new_values)->toBe(['roles' => ['accountant', 'teacher']]);
});

test('role managers cannot change roles of users in another branch', function (): void {
    Sanctum::actingAs($this->roleManager);

    $otherBranchUser = User::factory()->create(['branch_id' => $this->aduwawa->id]);

    $this->putJson("/api/v1/users/{$otherBranchUser->id}/roles", ['roles' => ['teacher']])
        ->assertForbidden();
});

test('only super admins can grant or revoke the super_admin role', function (): void {
    $staff = User::factory()->create(['branch_id' => $this->gra->id]);

    Sanctum::actingAs($this->roleManager);
    $this->putJson("/api/v1/users/{$staff->id}/roles", ['roles' => ['super_admin']])->assertForbidden();
    $this->putJson("/api/v1/users/{$this->superAdmin->id}/roles", ['roles' => ['teacher']])->assertForbidden();

    Sanctum::actingAs($this->superAdmin);
    $this->putJson("/api/v1/users/{$staff->id}/roles", ['roles' => ['super_admin']])->assertSuccessful();

    expect($staff->fresh()->isSuperAdmin())->toBeTrue();
});
