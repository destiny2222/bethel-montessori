<?php

use App\Models\Branch;
use App\Models\Guardian;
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

    $this->gra = Branch::query()->where('code', 'gra')->firstOrFail();

    $this->schoolAdmin = User::factory()->create(['branch_id' => $this->gra->id]);
    $this->schoolAdmin->assignRole('school_admin');
    $this->schoolAdmin->branches()->sync([$this->gra->id]);

    $this->student = Student::factory()->create([
        'branch_id' => $this->gra->id,
        'first_name' => 'Chiamaka',
        'middle_name' => null,
        'surname' => 'Nwosu',
    ]);

    Sanctum::actingAs($this->schoolAdmin);

    $this->certificate = $this->postJson('/api/v1/issued-certificates', [
        'student_id' => $this->student->id,
        'issue_date' => '2026-11-08',
    ])->assertCreated()->json('data');

    $this->idCard = $this->postJson('/api/v1/student-id-cards', [
        'student_id' => $this->student->id,
        'issue_date' => '2026-11-08',
        'expiry_date' => '2027-11-08',
    ])->assertCreated()->json('data');
});

test('certificate and id card resources expose a pdf url', function (): void {
    expect($this->certificate['pdf_url'])->toEndWith("/api/v1/issued-certificates/{$this->certificate['id']}/pdf")
        ->and($this->idCard['pdf_url'])->toEndWith("/api/v1/student-id-cards/{$this->idCard['id']}/pdf");
});

test('staff can download an issued certificate as a pdf', function (): void {
    $response = $this->get($this->certificate['pdf_url'])->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->headers->get('Content-Disposition'))->toContain('gra-cert-')
        ->and($response->getContent())->toStartWith('%PDF-');
});

test('staff can download a student id card as a pdf', function (): void {
    $response = $this->get($this->idCard['pdf_url'])->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->getContent())->toStartWith('%PDF-');
});

test('a parent can download their own child\'s certificate but not another student\'s', function (): void {
    $parent = User::factory()->create(['branch_id' => $this->gra->id]);
    $parent->assignRole('parent');
    $parent->branches()->sync([$this->gra->id]);
    $guardian = Guardian::factory()->create(['branch_id' => $this->gra->id, 'user_id' => $parent->id]);

    Sanctum::actingAs($parent);
    $this->getJson($this->certificate['pdf_url'])->assertForbidden();

    $this->student->guardians()->attach($guardian->id);
    $this->get($this->certificate['pdf_url'])->assertOk();
});

test('users from another branch cannot download the pdfs', function (): void {
    $aduwawa = Branch::query()->where('code', 'aduwawa')->firstOrFail();
    $otherAdmin = User::factory()->create(['branch_id' => $aduwawa->id]);
    $otherAdmin->assignRole('school_admin');
    $otherAdmin->branches()->sync([$aduwawa->id]);

    Sanctum::actingAs($otherAdmin);

    $this->getJson($this->certificate['pdf_url'])->assertForbidden();
    $this->getJson($this->idCard['pdf_url'])->assertForbidden();
});
