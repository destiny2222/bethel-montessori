<?php

use App\Enums\Program;
use App\Models\AcademicSession;
use App\Models\Branch;
use App\Models\EnrollmentApplication;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\PaymentMethodSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        BranchSeeder::class,
        PaymentMethodSeeder::class,
    ]);
});

it('allows admin to configure paystack, flutterwave, and korapay and switch the default active provider', function (): void {
    $graBranch = Branch::query()->where('code', 'gra')->firstOrFail();

    $schoolAdmin = User::factory()->create(['branch_id' => $graBranch->id]);
    $schoolAdmin->assignRole('school_admin');
    $schoolAdmin->branches()->sync([$graBranch->id]);

    Sanctum::actingAs($schoolAdmin);

    // Configure Paystack as enabled & default
    $this->putJson('/api/v1/payment-gateways', [
        'provider' => 'paystack',
        'is_enabled' => true,
        'is_default' => true,
        'mode' => 'test',
        'public_key' => 'pk_test_paystack_123',
        'secret_key' => 'sk_test_paystack_secret',
        'webhook_secret' => 'whsec_paystack_123',
    ])->assertOk()
        ->assertJsonPath('data.provider', 'paystack')
        ->assertJsonPath('data.is_enabled', true)
        ->assertJsonPath('data.is_default', true)
        ->assertJsonPath('data.has_secret_key', true);

    // Configure Korapay as enabled and make it the new default
    $this->putJson('/api/v1/payment-gateways', [
        'provider' => 'korapay',
        'is_enabled' => true,
        'is_default' => true,
        'mode' => 'live',
        'public_key' => 'pk_live_korapay_123',
        'secret_key' => 'sk_live_korapay_secret',
    ])->assertOk()
        ->assertJsonPath('data.provider', 'korapay')
        ->assertJsonPath('data.is_default', true);

    // Configure Flutterwave as disabled
    $this->putJson('/api/v1/payment-gateways', [
        'provider' => 'flutterwave',
        'is_enabled' => false,
        'is_default' => false,
        'mode' => 'test',
        'public_key' => 'FLWPUBK_TEST-123',
        'secret_key' => 'FLWSECK_TEST-123',
    ])->assertOk();

    // Check active gateways endpoint: Korapay is now default, Paystack & Korapay are enabled, Flutterwave is not
    $activeResponse = $this->getJson('/api/v1/payment-gateways/active')->assertOk();

    expect($activeResponse->json('data.default_provider'))->toBe('korapay')
        ->and(collect($activeResponse->json('data.enabled_providers'))->pluck('provider')->all())
        ->toEqual(['korapay', 'paystack']);
});

it('initializes and verifies online fee payments across paystack, flutterwave, and korapay', function (): void {
    Http::fake([
        'api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/test_auth_code',
                'access_code' => 'test_auth_code',
                'reference' => 'ref_1',
            ],
        ], 200),
        'api.paystack.co/transaction/verify/*' => Http::response([
            'status' => true,
            'data' => [
                'id' => 987654,
                'status' => 'success',
                'amount' => 5000000, // 50,000.00 in kobo
            ],
        ], 200),
        'api.flutterwave.com/v3/payments' => Http::response([
            'status' => 'success',
            'data' => [
                'link' => 'https://checkout.flutterwave.com/v3/hosted/pay/flw_test',
            ],
        ], 200),
        'api.flutterwave.com/v3/transactions/verify_by_reference*' => Http::response([
            'status' => 'success',
            'data' => [
                'id' => 445566,
                'flw_ref' => 'FLW-REF-999',
                'status' => 'successful',
                'amount' => 40000,
            ],
        ], 200),
        'api.korapay.com/merchant/api/v1/charges/initialize' => Http::response([
            'status' => true,
            'data' => [
                'checkout_url' => 'https://test-checkout.korapay.com/pay/kora_test',
                'reference' => 'KORA-REF-1',
            ],
        ], 200),
        'api.korapay.com/merchant/api/v1/charges/*' => Http::response([
            'status' => true,
            'data' => [
                'reference' => 'KORA-REF-1',
                'payment_reference' => 'KORA-PAY-888',
                'status' => 'success',
                'amount' => 30000,
            ],
        ], 200),
    ]);

    $graBranch = Branch::query()->where('code', 'gra')->firstOrFail();

    $schoolAdmin = User::factory()->create(['branch_id' => $graBranch->id]);
    $schoolAdmin->assignRole('school_admin');
    $schoolAdmin->branches()->sync([$graBranch->id]);

    $session = AcademicSession::query()->create([
        'branch_id' => $graBranch->id,
        'name' => '2026/2027 Session',
        'start_date' => '2026-09-01',
        'end_date' => '2027-07-31',
        'is_current' => true,
    ]);

    $student = Student::factory()->create([
        'branch_id' => $graBranch->id,
        'admission_number' => 'GRA/2026/0950',
        'program' => Program::Secondary,
    ]);

    $parentUser = User::factory()->create([
        'branch_id' => $graBranch->id,
        'email' => 'parent.payer@school.test',
    ]);
    $parentUser->assignRole('parent');
    $parentUser->branches()->sync([$graBranch->id]);

    $guardian = Guardian::factory()->create([
        'user_id' => $parentUser->id,
        'branch_id' => $graBranch->id,
        'email' => 'parent.payer@school.test',
    ]);
    $guardian->students()->attach($student->id, ['is_primary' => true]);

    $invoice = Invoice::query()->create([
        'branch_id' => $graBranch->id,
        'academic_session_id' => $session->id,
        'student_id' => $student->id,
        'invoice_number' => 'GRA/INV/2026/00950',
        'title' => 'Full Term Fees',
        'subtotal_amount' => 120000,
        'total_amount' => 120000,
        'balance_amount' => 120000,
    ]);

    // Admin enables Paystack (default) and Korapay, leaves Flutterwave disabled initially
    Sanctum::actingAs($schoolAdmin);

    $this->putJson('/api/v1/payment-gateways', [
        'provider' => 'paystack',
        'is_enabled' => true,
        'is_default' => true,
        'secret_key' => 'sk_test_paystack',
    ])->assertOk();

    $this->putJson('/api/v1/payment-gateways', [
        'provider' => 'korapay',
        'is_enabled' => true,
        'is_default' => false,
        'secret_key' => 'sk_test_korapay',
    ])->assertOk();

    // Parent logs in and pays 50,000 using default provider (Paystack)
    Sanctum::actingAs($parentUser);

    // Attempting to use disabled provider (flutterwave) fails validation
    $this->postJson('/api/v1/online-payments/initialize', [
        'invoice_id' => $invoice->id,
        'provider' => 'flutterwave',
        'amount' => 50000,
    ])->assertUnprocessable();

    // Initialize without specifying provider -> uses admin's default (paystack)
    $paystackInit = $this->postJson('/api/v1/online-payments/initialize', [
        'invoice_id' => $invoice->id,
        'amount' => 50000,
    ])->assertCreated();

    $paystackRef = $paystackInit->json('data.reference');
    expect($paystackInit->json('data.provider'))->toBe('paystack')
        ->and($paystackInit->json('data.checkout_url'))->toBe('https://checkout.paystack.com/test_auth_code');

    // Verify Paystack payment -> settles 50,000 on invoice (balance becomes 70,000, status partial)
    $paystackVerify = $this->postJson("/api/v1/online-payments/{$paystackRef}/verify")->assertOk();
    expect($paystackVerify->json('data.status'))->toBe('successful')
        ->and($paystackVerify->json('data.payment.provider'))->toBe('paystack')
        ->and($paystackVerify->json('data.invoice.paid_amount'))->toBe('50000.00')
        ->and($paystackVerify->json('data.invoice.balance_amount'))->toBe('70000.00')
        ->and($paystackVerify->json('data.invoice.status'))->toBe('partial');

    // Initialize second installment of 30,000 with Korapay (enabled by admin)
    $korapayInit = $this->postJson('/api/v1/online-payments/initialize', [
        'invoice_id' => $invoice->id,
        'provider' => 'korapay',
        'amount' => 30000,
    ])->assertCreated();

    $korapayRef = $korapayInit->json('data.reference');
    expect($korapayInit->json('data.provider'))->toBe('korapay')
        ->and($korapayInit->json('data.checkout_url'))->toBe('https://test-checkout.korapay.com/pay/kora_test');

    $korapayVerify = $this->postJson("/api/v1/online-payments/{$korapayRef}/verify")->assertOk();
    expect($korapayVerify->json('data.status'))->toBe('successful')
        ->and($korapayVerify->json('data.payment.provider'))->toBe('korapay')
        ->and($korapayVerify->json('data.invoice.paid_amount'))->toBe('80000.00')
        ->and($korapayVerify->json('data.invoice.balance_amount'))->toBe('40000.00')
        ->and($korapayVerify->json('data.invoice.status'))->toBe('partial');

    // Admin now enables Flutterwave as the default provider
    Sanctum::actingAs($schoolAdmin);
    $this->putJson('/api/v1/payment-gateways', [
        'provider' => 'flutterwave',
        'is_enabled' => true,
        'is_default' => true,
        'secret_key' => 'FLWSECK_TEST_123',
    ])->assertOk();

    // Parent pays remaining 40,000 balance (default provider is now Flutterwave)
    Sanctum::actingAs($parentUser);
    $flwInit = $this->postJson('/api/v1/online-payments/initialize', [
        'invoice_id' => $invoice->id,
    ])->assertCreated();

    $flwRef = $flwInit->json('data.reference');
    expect($flwInit->json('data.provider'))->toBe('flutterwave')
        ->and($flwInit->json('data.amount'))->toBe('40000.00');

    $flwVerify = $this->postJson("/api/v1/online-payments/{$flwRef}/verify")->assertOk();
    expect($flwVerify->json('data.status'))->toBe('successful')
        ->and($flwVerify->json('data.payment.provider'))->toBe('flutterwave')
        ->and($flwVerify->json('data.invoice.paid_amount'))->toBe('120000.00')
        ->and($flwVerify->json('data.invoice.balance_amount'))->toBe('0.00')
        ->and($flwVerify->json('data.invoice.status'))->toBe('paid');
});

it('handles the sequenced online enrollment-to-payment flow including failure retry, expiration reactivation, and student linking', function (): void {
    $graBranch = Branch::query()->where('code', 'gra')->firstOrFail();

    $schoolAdmin = User::factory()->create(['branch_id' => $graBranch->id]);
    $schoolAdmin->assignRole('school_admin');
    $schoolAdmin->branches()->sync([$graBranch->id]);

    Sanctum::actingAs($schoolAdmin);
    $this->putJson('/api/v1/payment-gateways', [
        'provider' => 'paystack',
        'is_enabled' => true,
        'is_default' => true,
        'public_key' => 'pk_test_paystack_enroll',
        'secret_key' => 'sk_test_paystack_enroll',
    ])->assertOk();

    // 1. Applicant submits public enrollment form
    $enrollResponse = $this->postJson('/api/v1/enrollments', [
        'branch_id' => $graBranch->id,
        'program' => 'secondary',
        'surname' => 'Okonkwo',
        'first_name' => 'Lotanna',
        'gender' => 'male',
        'dob' => '2014-03-21',
        'address' => '10 Reservations Road, Benin City',
        'parent_name' => 'Chief Chinedu Okonkwo',
        'parent_email' => 'chinedu.okonkwo@example.com',
        'parent_phone' => '08039998877',
        'relationship' => 'father',
    ])->assertCreated();

    $enrollmentId = $enrollResponse->json('data.id');
    $paymentToken = $enrollResponse->json('data.payment_token');
    $appNumber = $enrollResponse->json('data.application_number');

    expect($appNumber)->toStartWith('GRA/APP/')
        ->and($paymentToken)->not->toBeEmpty()
        ->and($enrollResponse->json('data.payment_status'))->toBe('unpaid')
        ->and($enrollResponse->json('data.enrollment_fee_amount'))->toBe('15000.00');

    // 2. Public status lookup shows payment prompt & active gateway
    $lookupResponse = $this->getJson("/api/v1/enrollments/status/{$paymentToken}")->assertOk();
    expect($lookupResponse->json('data.payment_summary.default_provider'))->toBe('paystack')
        ->and($lookupResponse->json('data.payment_summary.amount_due'))->toBe('15000.00')
        ->and($lookupResponse->json('data.payment_summary.payment_status'))->toBe('unpaid');

    // 3. First payment attempt fails (declined card)
    Http::fakeSequence()
        ->push([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/enroll_attempt_1',
                'access_code' => 'acc_1',
            ],
        ], 200)
        ->push([
            'status' => true,
            'data' => [
                'id' => 1001,
                'status' => 'failed',
                'amount' => 1500000,
            ],
        ], 200)
        ->push([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/enroll_attempt_2',
                'access_code' => 'acc_2',
            ],
        ], 200)
        ->push([
            'status' => true,
            'data' => [
                'id' => 1002,
                'status' => 'success',
                'amount' => 1500000,
            ],
        ], 200);

    $firstAttempt = $this->postJson("/api/v1/enrollments/{$paymentToken}/pay")->assertCreated();
    $firstRef = $firstAttempt->json('data.reference');
    expect($firstAttempt->json('data.enrollment.payment_status'))->toBe('pending');

    $failedVerify = $this->postJson("/api/v1/enrollments/payments/{$firstRef}/verify")->assertOk();
    expect($failedVerify->json('data.status'))->toBe('failed')
        ->and($failedVerify->json('data.enrollment.payment_status'))->toBe('failed');

    // 4. Simulate 48-hour expiry -> requires reactivate=true
    EnrollmentApplication::withoutGlobalScopes()
        ->where('id', $enrollmentId)
        ->update(['expires_at' => now()->subHour()]);

    $this->postJson("/api/v1/enrollments/{$paymentToken}/pay")->assertUnprocessable();

    // 5. Retry with reactivate=true -> succeeds and confirms enrollment as paid
    $secondAttempt = $this->postJson("/api/v1/enrollments/{$paymentToken}/pay", [
        'reactivate' => true,
    ])->assertCreated();

    $secondRef = $secondAttempt->json('data.reference');

    $successVerify = $this->postJson("/api/v1/enrollments/payments/{$secondRef}/verify")->assertOk();
    expect($successVerify->json('data.status'))->toBe('successful')
        ->and($successVerify->json('data.enrollment.payment_status'))->toBe('paid')
        ->and($successVerify->json('data.enrollment.paid_at'))->not->toBeNull();

    // 6. Prevent duplicate payment once already paid
    $this->postJson("/api/v1/enrollments/{$paymentToken}/pay")->assertUnprocessable();

    // 7. Admin accepts the paid enrollment -> links payment transactions to the newly created Student record
    Sanctum::actingAs($schoolAdmin);
    $reviewResponse = $this->postJson("/api/v1/enrollments/{$enrollmentId}/review", [
        'action' => 'accept',
    ])->assertOk();

    $createdStudentId = $reviewResponse->json('data.student_id');
    expect($createdStudentId)->not->toBeNull();

    $this->assertDatabaseHas('payment_transactions', [
        'reference' => $secondRef,
        'enrollment_application_id' => $enrollmentId,
        'student_id' => $createdStudentId,
        'status' => 'successful',
    ]);
});
