<?php

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        BranchSeeder::class,
    ]);

    $this->user = User::factory()->create([
        'email' => 'parent@school.test',
        'password' => 'old-password',
        'branch_id' => Branch::query()->where('code', 'gra')->value('id'),
    ]);
});

test('forgot password emails a reset link pointing at the frontend', function (): void {
    Notification::fake();
    config(['app.frontend_url' => 'https://portal.school.test']);

    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'parent@school.test'])
        ->assertSuccessful()
        ->assertJsonPath('success', true);

    Notification::assertSentTo($this->user, ResetPassword::class, function (ResetPassword $notification): bool {
        $url = $notification->toMail($this->user)->actionUrl;

        return str_starts_with($url, 'https://portal.school.test/reset-password?token=')
            && str_contains($url, 'email=parent%40school.test');
    });
});

test('forgot password does not reveal whether an email is registered', function (): void {
    Notification::fake();

    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@school.test'])
        ->assertSuccessful()
        ->assertJsonPath('success', true);

    Notification::assertNothingSent();
});

test('a valid token resets the password, revokes api tokens and is audited', function (): void {
    $this->user->createToken('old-device');
    $token = Password::broker('users')->createToken($this->user);

    $this->postJson('/api/v1/auth/reset-password', [
        'token' => $token,
        'email' => 'parent@school.test',
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ])->assertSuccessful()->assertJsonPath('success', true);

    $this->user->refresh();

    expect(Hash::check('new-secure-password', $this->user->password))->toBeTrue()
        ->and($this->user->tokens()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'auth.password_reset')->exists())->toBeTrue();
});

test('an invalid token is rejected', function (): void {
    $this->postJson('/api/v1/auth/reset-password', [
        'token' => 'not-a-real-token',
        'email' => 'parent@school.test',
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ])->assertUnprocessable()->assertJsonPath('success', false);

    expect(Hash::check('old-password', $this->user->refresh()->password))->toBeTrue();
});

test('logging in and out is recorded in the audit log', function (): void {
    $token = $this->postJson('/api/v1/auth/login', [
        'email' => 'parent@school.test',
        'password' => 'old-password',
    ])->assertSuccessful()->json('data.token');

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertSuccessful();

    expect(AuditLog::query()->where('action', 'auth.login')->where('actor_id', $this->user->id)->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'auth.logout')->where('actor_id', $this->user->id)->exists())->toBeTrue();
});
