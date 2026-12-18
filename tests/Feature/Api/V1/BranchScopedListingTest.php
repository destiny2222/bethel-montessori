<?php

use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\FeeGroup;
use App\Models\Holiday;
use App\Models\Invoice;
use App\Models\PaymentGatewayConfig;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        BranchSeeder::class,
    ]);

    $this->graBranch = Branch::query()->where('code', 'gra')->firstOrFail();
    $this->aduwawaBranch = Branch::query()->where('code', 'aduwawa')->firstOrFail();

    foreach ([$this->graBranch, $this->aduwawaBranch] as $branch) {
        $code = strtoupper($branch->code);

        FeeGroup::query()->create([
            'branch_id' => $branch->id,
            'name' => "{$code} Fee Group",
        ]);

        BankAccount::query()->create([
            'branch_id' => $branch->id,
            'bank_name' => "{$code} Bank",
            'account_name' => "{$code} Account",
            'account_number' => fake()->numerify('##########'),
        ]);

        Holiday::query()->create([
            'branch_id' => $branch->id,
            'title' => "{$code} Holiday",
            'start_date' => '2026-12-24',
            'end_date' => '2026-12-26',
        ]);

        PaymentGatewayConfig::query()->create([
            'branch_id' => $branch->id,
            'provider' => 'paystack',
            'is_enabled' => true,
            'is_default' => true,
            'mode' => 'test',
            'public_key' => "pk_{$branch->code}",
        ]);

        AuditLog::query()->create([
            'branch_id' => $branch->id,
            'action' => "{$branch->code}.audited",
        ]);

        $session = AcademicSession::query()->create([
            'branch_id' => $branch->id,
            'name' => "{$code} 2026/2027 Session",
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_current' => true,
        ]);

        $student = Student::factory()->create([
            'branch_id' => $branch->id,
            'admission_number' => "{$code}/2026/0001",
        ]);

        Invoice::query()->create([
            'branch_id' => $branch->id,
            'academic_session_id' => $session->id,
            'student_id' => $student->id,
            'invoice_number' => "INV-{$code}-0001",
            'title' => "{$code} Invoice",
            'subtotal_amount' => 1000,
            'total_amount' => 1000,
            'balance_amount' => 1000,
        ]);
    }
});

/**
 * Create a user with the given role assigned only to the GRA branch.
 */
function graOnlyUser(string $role): User
{
    $graBranch = Branch::query()->where('code', 'gra')->firstOrFail();

    $user = User::factory()->create(['branch_id' => $graBranch->id]);
    $user->assignRole($role);
    $user->branches()->sync([$graBranch->id]);

    return $user;
}

it('only lists records from the branches a school admin can access', function (string $uri): void {
    Sanctum::actingAs(graOnlyUser('school_admin'));

    $response = $this->getJson($uri)
        ->assertOk()
        ->assertJsonPath('success', true);

    $branchIds = collect($response->json('data'))->pluck('branch_id')->unique()->values()->all();

    expect($branchIds)->toBe([$this->graBranch->id]);
})->with([
    'fee groups' => '/api/v1/fee-groups',
    'invoices' => '/api/v1/invoices',
    'bank accounts' => '/api/v1/bank-accounts',
    'holidays' => '/api/v1/holidays',
    'payment gateways' => '/api/v1/payment-gateways',
    'audit logs' => '/api/v1/audit-logs',
]);

it('reports paginated totals for the accessible branch only', function (): void {
    Sanctum::actingAs(graOnlyUser('accountant'));

    $this->getJson('/api/v1/invoices')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.invoice_number', 'INV-GRA-0001');

    $this->getJson('/api/v1/fee-groups')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.name', 'GRA Fee Group');
});

it('limits fee report aggregates to the accessible branch', function (): void {
    Sanctum::actingAs(graOnlyUser('accountant'));

    $this->getJson('/api/v1/reports/fees')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.total_invoiced', '1000.00')
        ->assertJsonPath('data.invoices_by_status.unpaid', 1);
});

it('lets a super admin list records from every branch', function (): void {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('super_admin');

    Sanctum::actingAs($superAdmin);

    $this->getJson('/api/v1/fee-groups')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('meta.total', 2);
});
