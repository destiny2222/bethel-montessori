<?php

use App\Models\Admin;
use App\Models\User;

test('api docs are hidden from guests outside the local environment', function (): void {
    $this->get('/docs/api')->assertForbidden();
    $this->get('/docs/api.json')->assertForbidden();
});

test('api docs are hidden from regular admins and api users', function (): void {
    $this->actingAs(Admin::factory()->create(), 'admin')->get('/docs/api')->assertForbidden();
    $this->actingAs(User::factory()->create())->get('/docs/api')->assertForbidden();
});

test('super admins signed in to the admin panel can view the api docs', function (): void {
    // Building the whole OpenAPI document live needs more than the default 128M; production serves it from `scramble:cache`.
    ini_set('memory_limit', '512M');
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');

    $this->get('/docs/api')->assertOk();

    $spec = $this->get('/docs/api.json')->assertOk()->json();

    expect($spec['paths'])->toHaveKey('/v1/enrollments')
        ->and($spec['components']['securitySchemes'])->toHaveKey('http')
        ->and($spec['paths']['/v1/enrollments']['post']['security'])->toBe([])
        ->and(array_keys($spec['paths']['/v1/fee-groups']['get']['responses']['200']['content']['application/json']['schema']['properties']))
        ->toBe(['success', 'message', 'data', 'meta']);
});
