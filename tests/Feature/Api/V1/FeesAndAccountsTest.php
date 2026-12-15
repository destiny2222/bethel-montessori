<?php

use App\Enums\Program;
use App\Models\AcademicSession;
use App\Models\Branch;
use App\Models\ClassModel;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\PaymentMethodSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        BranchSeeder::class,
        PaymentMethodSeeder::class,
    ]);
});

it('configures fee master and generates student invoice with discount calculation', function (): void {
    $graBranch = Branch::query()->where('code', 'gra')->firstOrFail();

    $accountant = User::factory()->create(['branch_id' => $graBranch->id]);
    $accountant->assignRole('accountant');
    $accountant->branches()->sync([$graBranch->id]);

    $session = AcademicSession::query()->create([
        'branch_id' => $graBranch->id,
        'name' => '2026/2027 Session',
        'start_date' => '2026-09-01',
        'end_date' => '2027-07-31',
        'is_current' => true,
    ]);

    $classModel = ClassModel::query()->create([
        'branch_id' => $graBranch->id,
        'name' => 'Primary 4',
        'program' => Program::Primary,
    ]);

    $student = Student::factory()->create([
        'branch_id' => $graBranch->id,
        'admission_number' => 'GRA/2026/0801',
        'program' => Program::Primary,
    ]);

    Sanctum::actingAs($accountant);

    $feeGroupResponse = $this->postJson('/api/v1/fee-groups', [
        'name' => 'First Term School Fees',
        'description' => 'Mandatory tuition and learning fees',
    ])->assertCreated();

    $feeGroupId = $feeGroupResponse->json('data.id');

    $feeTypeResponse = $this->postJson('/api/v1/fee-types', [
        'fee_group_id' => $feeGroupId,
        'name' => 'First Term Tuition',
        'code' => 'TUITION_T1',
    ])->assertCreated();

    $feeTypeId = $feeTypeResponse->json('data.id');

    $feeMasterResponse = $this->postJson('/api/v1/fee-masters', [
        'academic_session_id' => $session->id,
        'class_model_id' => $classModel->id,
        'fee_group_id' => $feeGroupId,
        'fee_type_id' => $feeTypeId,
        'amount' => 150000,
        'due_date' => '2026-10-15',
        'fine_amount' => 5000,
    ])->assertCreated();

    $feeMasterId = $feeMasterResponse->json('data.id');

    $discountResponse = $this->postJson('/api/v1/fee-discounts', [
        'name' => 'Sibling Scholarship 10%',
        'code' => 'SIBLING_10',
        'discount_type' => 'percentage',
        'value' => 10,
    ])->assertCreated();

    $discountId = $discountResponse->json('data.id');

    // Subtotal 150,000 - 10% (15,000) + Fine 5,000 = 140,000
    $invoiceResponse = $this->postJson('/api/v1/invoices', [
        'academic_session_id' => $session->id,
        'student_id' => $student->id,
        'fee_master_id' => $feeMasterId,
        'fee_discount_id' => $discountId,
    ])->assertCreated();

    expect($invoiceResponse->json('data.invoice_number'))->toStartWith('GRA/INV/')
        ->and($invoiceResponse->json('data.subtotal_amount'))->toBe('150000.00')
        ->and($invoiceResponse->json('data.discount_amount'))->toBe('15000.00')
        ->and($invoiceResponse->json('data.fine_amount'))->toBe('5000.00')
        ->and($invoiceResponse->json('data.total_amount'))->toBe('140000.00')
        ->and($invoiceResponse->json('data.paid_amount'))->toBe('0.00')
        ->and($invoiceResponse->json('data.balance_amount'))->toBe('140000.00')
        ->and($invoiceResponse->json('data.status'))->toBe('unpaid');
});

it('records partial and full fee payments and updates invoice status and balance', function (): void {
    $graBranch = Branch::query()->where('code', 'gra')->firstOrFail();

    $accountant = User::factory()->create(['branch_id' => $graBranch->id]);
    $accountant->assignRole('accountant');
    $accountant->branches()->sync([$graBranch->id]);

    $session = AcademicSession::query()->create([
        'branch_id' => $graBranch->id,
        'name' => '2026/2027 Session',
        'start_date' => '2026-09-01',
        'end_date' => '2027-07-31',
        'is_current' => true,
    ]);

    $student = Student::factory()->create([
        'branch_id' => $graBranch->id,
        'admission_number' => 'GRA/2026/0802',
        'program' => Program::Secondary,
    ]);

    Sanctum::actingAs($accountant);

    $bankResponse = $this->postJson('/api/v1/bank-accounts', [
        'bank_name' => 'First Bank',
        'account_name' => 'Dexnovate Academy GRA',
        'account_number' => '2039485761',
    ])->assertCreated();

    $invoiceResponse = $this->postJson('/api/v1/invoices', [
        'academic_session_id' => $session->id,
        'student_id' => $student->id,
        'title' => 'First Term Boarding & Tuition',
        'subtotal_amount' => 100000,
        'fine_amount' => 0,
    ])->assertCreated();

    $invoiceId = $invoiceResponse->json('data.id');

    // Record partial payment of 60,000
    $firstPaymentResponse = $this->postJson('/api/v1/payments', [
        'invoice_id' => $invoiceId,
        'bank_account_id' => $bankResponse->json('data.id'),
        'amount' => 60000,
        'payment_date' => '2026-10-05',
        'reference' => 'TRF-001',
    ])->assertCreated();

    expect($firstPaymentResponse->json('data.receipt_number'))->toStartWith('GRA/RCP/')
        ->and($firstPaymentResponse->json('data.invoice.paid_amount'))->toBe('60000.00')
        ->and($firstPaymentResponse->json('data.invoice.balance_amount'))->toBe('40000.00')
        ->and($firstPaymentResponse->json('data.invoice.status'))->toBe('partial');

    // Overpayment attempt of 50,000 (when balance is 40,000) should fail validation
    $this->postJson('/api/v1/payments', [
        'invoice_id' => $invoiceId,
        'amount' => 50000,
        'payment_date' => '2026-10-06',
    ])->assertUnprocessable();

    // Final payment of 40,000 marks invoice as paid
    $secondPaymentResponse = $this->postJson('/api/v1/payments', [
        'invoice_id' => $invoiceId,
        'amount' => 40000,
        'payment_date' => '2026-10-06',
        'reference' => 'TRF-002',
    ])->assertCreated();

    expect($secondPaymentResponse->json('data.invoice.paid_amount'))->toBe('100000.00')
        ->and($secondPaymentResponse->json('data.invoice.balance_amount'))->toBe('0.00')
        ->and($secondPaymentResponse->json('data.invoice.status'))->toBe('paid');
});

it('enforces two-layer policy for cross-branch accountants and allows parent self-service invoice viewing', function (): void {
    $graBranch = Branch::query()->where('code', 'gra')->firstOrFail();
    $aduwawaBranch = Branch::query()->where('code', 'aduwawa')->firstOrFail();

    $session = AcademicSession::query()->create([
        'branch_id' => $graBranch->id,
        'name' => '2026/2027 Session',
        'start_date' => '2026-09-01',
        'end_date' => '2027-07-31',
        'is_current' => true,
    ]);

    $ownChild = Student::factory()->create([
        'branch_id' => $graBranch->id,
        'admission_number' => 'GRA/2026/0803',
        'program' => Program::Primary,
    ]);

    $otherChild = Student::factory()->create([
        'branch_id' => $graBranch->id,
        'admission_number' => 'GRA/2026/0804',
        'program' => Program::Primary,
    ]);

    $ownInvoice = Invoice::query()->create([
        'branch_id' => $graBranch->id,
        'academic_session_id' => $session->id,
        'student_id' => $ownChild->id,
        'invoice_number' => 'GRA/INV/2026/00901',
        'title' => 'Kemi Tuition',
        'subtotal_amount' => 80000,
        'total_amount' => 80000,
        'balance_amount' => 80000,
    ]);

    $otherInvoice = Invoice::query()->create([
        'branch_id' => $graBranch->id,
        'academic_session_id' => $session->id,
        'student_id' => $otherChild->id,
        'invoice_number' => 'GRA/INV/2026/00902',
        'title' => 'Musa Tuition',
        'subtotal_amount' => 80000,
        'total_amount' => 80000,
        'balance_amount' => 80000,
    ]);

    // Aduwawa branch accountant has fee.collect permission, but NOT on GRA branch
    $aduwawaAccountant = User::factory()->create(['branch_id' => $aduwawaBranch->id]);
    $aduwawaAccountant->assignRole('accountant');
    $aduwawaAccountant->branches()->sync([$aduwawaBranch->id]);

    Sanctum::actingAs($aduwawaAccountant);

    $this->postJson('/api/v1/payments', [
        'invoice_id' => $ownInvoice->id,
        'amount' => 20000,
        'payment_date' => '2026-10-07',
    ])->assertForbidden();

    // Parent user linked to ownChild can view ownChild's invoice, but not otherChild's invoice
    $parentUser = User::factory()->create(['branch_id' => $graBranch->id]);
    $parentUser->assignRole('parent');
    $parentUser->branches()->sync([$graBranch->id]);

    $guardian = Guardian::factory()->create([
        'user_id' => $parentUser->id,
        'branch_id' => $graBranch->id,
    ]);
    $guardian->students()->attach($ownChild->id, ['is_primary' => true]);

    Sanctum::actingAs($parentUser);

    $this->getJson("/api/v1/invoices/{$ownInvoice->id}")->assertOk();
    $this->getJson("/api/v1/invoices/{$otherInvoice->id}")->assertForbidden();
});
