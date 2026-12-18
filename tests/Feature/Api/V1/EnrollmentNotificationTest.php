<?php

use App\Mail\EnrollmentApplicationReceivedMail;
use App\Mail\EnrollmentApplicationReviewedMail;
use App\Models\Branch;
use App\Models\EnrollmentApplication;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Mail;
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
});

test('submitting an enrollment queues a confirmation email to the parent', function (): void {
    Mail::fake();

    $this->postJson('/api/v1/enrollments', [
        'branch_id' => $this->gra->id,
        'program' => 'primary',
        'surname' => 'Osagie',
        'first_name' => 'Efosa',
        'gender' => 'male',
        'dob' => '2018-05-14',
        'address' => '22 Airport Road, Benin City',
        'parent_name' => 'Dr. Osagie Igbinedion',
        'parent_email' => 'osagie.parent@example.com',
        'parent_phone' => '08031234567',
        'relationship' => 'father',
    ])->assertCreated();

    Mail::assertQueued(EnrollmentApplicationReceivedMail::class, function (EnrollmentApplicationReceivedMail $mail): bool {
        return $mail->hasTo('osagie.parent@example.com')
            && $mail->enrollment->application_number !== null;
    });
});

test('accepting an enrollment queues an acceptance email with the admission number', function (): void {
    Mail::fake();
    $enrollment = EnrollmentApplication::factory()->create([
        'branch_id' => $this->gra->id,
        'parent_email' => 'adesuwa@example.com',
    ]);

    Sanctum::actingAs($this->schoolAdmin);
    $this->postJson("/api/v1/enrollments/{$enrollment->id}/review", ['action' => 'accept'])->assertSuccessful();

    Mail::assertQueued(EnrollmentApplicationReviewedMail::class, function (EnrollmentApplicationReviewedMail $mail): bool {
        $mail->assertSeeInHtml('accepted');
        $mail->assertSeeInHtml($mail->enrollment->student->admission_number);

        return $mail->hasTo('adesuwa@example.com') && $mail->isAccepted();
    });
});

test('rejecting an enrollment queues an email that includes the reason', function (): void {
    Mail::fake();
    $enrollment = EnrollmentApplication::factory()->create([
        'branch_id' => $this->gra->id,
        'parent_email' => 'adesuwa@example.com',
    ]);

    Sanctum::actingAs($this->schoolAdmin);
    $this->postJson("/api/v1/enrollments/{$enrollment->id}/review", [
        'action' => 'reject',
        'rejection_reason' => 'Class capacity reached for this session.',
    ])->assertSuccessful();

    Mail::assertQueued(EnrollmentApplicationReviewedMail::class, function (EnrollmentApplicationReviewedMail $mail): bool {
        $mail->assertSeeInHtml('Class capacity reached for this session.');

        return ! $mail->isAccepted();
    });
});
