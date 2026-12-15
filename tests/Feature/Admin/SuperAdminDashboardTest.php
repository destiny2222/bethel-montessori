<?php

declare(strict_types=1);

use App\Models\Admin;
use App\Models\AdmissionProgram;
use App\Models\Branch;
use App\Models\PaymentGatewayConfig;
use App\Models\Setting;
use App\Models\Staff;
use App\Models\Student;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->admin = Admin::query()->first() ?? Admin::query()->create([
        'name' => 'Super Admin',
        'email' => 'admin@gmail.com',
        'password' => Hash::make('password'),
    ]);
    $this->branch = Branch::query()->firstOrFail();
});

it('redirects unauthenticated visitors on /admin/dashboard to /admin/login without throwing Route [login] not defined', function (): void {
    get('/admin/dashboard')
        ->assertRedirect(route('admin.login'));
});

it('renders all Super Admin dashboard modules cleanly', function (): void {
    actingAs($this->admin, 'admin');

    $pages = [
        route('admin.dashboard'),
        route('admin.branches.index'),
        route('admin.user-management'),
        route('admin.enrollments.index'),
        route('admin.students.index'),
        route('admin.staff.index'),
        route('admin.guardians.index'),
        route('admin.academics.index'),
        route('admin.attendance.index'),
        route('admin.examinations.index'),
        route('admin.fees.index'),
        route('admin.payment-gateways.index'),
        route('admin.certificates.index'),
        route('admin.settings.index'),
        route('admin.audit-logs.index'),
    ];

    foreach ($pages as $url) {
        get($url)->assertOk();
    }
});

it('renders examinations dashboard with grade scales ordered by min_score', function (): void {
    actingAs($this->admin, 'admin');

    get(route('admin.examinations.index'))
        ->assertOk()
        ->assertSee('Grading Scale')
        ->assertSee('100.00%');
});

it('allows Super Admin to configure Paystack, Flutterwave, or Korapay from the web dashboard', function (): void {
    actingAs($this->admin, 'admin');

    post(route('admin.payment-gateways.update'), [
        'branch_id' => $this->branch->id,
        'provider' => 'korapay',
        'mode' => 'test',
        'public_key' => 'pk_test_kora_dashboard',
        'secret_key' => 'sk_test_kora_dashboard',
        'is_enabled' => '1',
        'is_default' => '1',
    ])->assertRedirect();

    $config = PaymentGatewayConfig::withoutGlobalScopes()
        ->where('branch_id', $this->branch->id)
        ->where('provider', 'korapay')
        ->first();

    expect($config)->not->toBeNull()
        ->and($config->is_enabled)->toBeTrue()
        ->and($config->is_default)->toBeTrue();
});

it('allows Super Admin to create branches, classes, and students from the web dashboard', function (): void {
    actingAs($this->admin, 'admin');

    post(route('admin.branches.store'), [
        'name' => 'Victoria Island Campus',
        'code' => 'TBA-VI',
        'email' => 'vi@tbaworld.com',
        'phone' => '+2348000000000',
        'address' => 'Victoria Island, Lagos',
    ])->assertRedirect();

    expect(Branch::query()->where('code', 'tba-vi')->exists())->toBeTrue();

    post(route('admin.academics.classes.store'), [
        'branch_id' => $this->branch->id,
        'name' => 'Primary 4',
        'program' => 'primary',
    ])->assertRedirect();

    post(route('admin.students.store'), [
        'branch_id' => $this->branch->id,
        'program' => 'primary',
        'surname' => 'Adeyemi',
        'first_name' => 'Tolu',
        'gender' => 'female',
    ])->assertRedirect();

    $student = Student::withoutGlobalScopes()->where('surname', 'Adeyemi')->first();
    expect($student)->not->toBeNull();
    $student->update(['profile_picture' => 'student-passports/sample.jpg']);
    expect($student->passport)->toBe('student-passports/sample.jpg')
        ->and($student->profile_picture_url)->toContain('storage/student-passports/sample.jpg');

    post(route('admin.staff.store'), [
        'branch_id' => $this->branch->id,
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'john.doe@test.com',
        'phone' => '08012345678',
        'address' => '12 Victoria Island Way, Lagos',
        'designation' => 'Mathematics Teacher',
        'role' => 'teacher',
        'password' => 'secret123',
    ])->assertRedirect();

    $staff = Staff::withoutGlobalScopes()->where('email', 'john.doe@test.com')->first();
    expect($staff)->not->toBeNull()
        ->and($staff->address)->toBe('12 Victoria Island Way, Lagos');
    $staff->update(['profile_picture' => 'staff-passports/sample.jpg']);
    expect($staff->passport)->toBe('staff-passports/sample.jpg')
        ->and($staff->profile_picture_url)->toContain('storage/staff-passports/sample.jpg');
});

it('allows Super Admin to configure programDefs and admission fees from web settings', function (): void {
    actingAs($this->admin, 'admin');

    post(route('admin.settings.update'), [
        'branch_id' => $this->branch->id,
        'school_name' => 'The Blooming Academy International',
        'school_motto' => 'Excellence and Integrity',
        'currency' => 'NGN',
        'enrollment_fee' => 25000,
        'attendance_mode' => 'both',
        'nursery_fee' => 24000,
        'nursery_age' => '1 – 5 Years',
        'primary_fee' => 29000,
        'primary_age' => '5 – 11 Years',
        'secondary_fee' => 36000,
        'secondary_age' => '11 – 17 Years',
    ])->assertRedirect()->assertSessionHas('success');

    $setting = Setting::withoutGlobalScopes()
        ->where('branch_id', $this->branch->id)
        ->where('key', 'program_defs')
        ->first();

    expect($setting)->not->toBeNull()
        ->and($setting->value['nursery']['amount'])->toBe(24000)
        ->and($setting->value['primary']['amount'])->toBe(29000)
        ->and($setting->value['secondary']['amount'])->toBe(36000);
});

it('provides dedicated full CRUD on /admin/programs for admission programs', function (): void {
    actingAs($this->admin, 'admin');

    // 1. Visit index page
    get(route('admin.programs.index'))
        ->assertSuccessful()
        ->assertSee('Admission Programs')
        ->assertSee('New Admission Program');

    // 2. Create a new program
    post(route('admin.programs.store'), [
        'branch_id' => $this->branch->id,
        'name' => 'Cambridge A-Levels',
        'code' => 'a-levels',
        'age_range' => '16 – 19 Years',
        'fee_amount' => 50000,
        'description' => 'Advanced level pre-university curriculum.',
        'sort_order' => 5,
        'is_active' => 1,
    ])->assertRedirect()->assertSessionHas('success');

    $program = AdmissionProgram::query()->where('code', 'a-levels')->firstOrFail();
    expect($program->name)->toBe('Cambridge A-Levels')
        ->and($program->fee_amount)->toBe('50000.00')
        ->and($program->branch_id)->toBe($this->branch->id);

    // 3. Update the program
    put(route('admin.programs.update', $program), [
        'name' => 'Cambridge Advanced Level',
        'code' => 'a-levels',
        'age_range' => '16 – 19 Years',
        'fee_amount' => 55000,
        'is_active' => 1,
    ])->assertRedirect()->assertSessionHas('success');

    expect($program->fresh()->name)->toBe('Cambridge Advanced Level')
        ->and($program->fresh()->fee_amount)->toBe('55000.00');

    // 4. Delete the program
    delete(route('admin.programs.delete', $program))
        ->assertRedirect()->assertSessionHas('success');

    expect(AdmissionProgram::query()->where('code', 'a-levels')->first())->toBeNull()
        ->and(AdmissionProgram::withTrashed()->where('code', 'a-levels')->first())->not->toBeNull();
});
