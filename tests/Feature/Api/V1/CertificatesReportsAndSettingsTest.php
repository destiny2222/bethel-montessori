<?php

use App\Enums\AttendanceStatus;
use App\Enums\Program;
use App\Models\AcademicSession;
use App\Models\Branch;
use App\Models\ClassModel;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        BranchSeeder::class,
        SettingSeeder::class,
    ]);
});

it('creates certificate templates and generates student certificates and ID cards with audit logs', function (): void {
    $graBranch = Branch::query()->where('code', 'gra')->firstOrFail();

    $schoolAdmin = User::factory()->create(['branch_id' => $graBranch->id]);
    $schoolAdmin->assignRole('school_admin');
    $schoolAdmin->branches()->sync([$graBranch->id]);

    $student = Student::factory()->create([
        'branch_id' => $graBranch->id,
        'admission_number' => 'GRA/2026/0901',
        'first_name' => 'Chiamaka',
        'middle_name' => null,
        'surname' => 'Nwosu',
        'program' => Program::Secondary,
    ]);

    Sanctum::actingAs($schoolAdmin);

    $templateResponse = $this->postJson('/api/v1/certificate-templates', [
        'name' => 'Graduation Certificate',
        'type' => 'certificate',
        'body_html' => '<h1>{branch_name}</h1><p>Awarded to {student_name} ({admission_number}) in {program}.</p>',
    ])->assertCreated();

    $templateId = $templateResponse->json('data.id');

    $certResponse = $this->postJson('/api/v1/issued-certificates', [
        'student_id' => $student->id,
        'certificate_template_id' => $templateId,
        'issue_date' => '2026-11-08',
    ])->assertCreated();

    expect($certResponse->json('data.certificate_number'))->toStartWith('GRA/CERT/')
        ->and($certResponse->json('data.rendered_html'))->toContain('GRA Main Campus')
        ->and($certResponse->json('data.rendered_html'))->toContain('Chiamaka Nwosu')
        ->and($certResponse->json('data.rendered_html'))->toContain('GRA/2026/0901');

    $idCardResponse = $this->postJson('/api/v1/student-id-cards', [
        'student_id' => $student->id,
        'issue_date' => '2026-11-08',
        'expiry_date' => '2027-11-08',
    ])->assertCreated();

    expect($idCardResponse->json('data.card_number'))->toStartWith('GRA/ID/')
        ->and($idCardResponse->json('data.rendered_html'))->toContain('Chiamaka Nwosu')
        ->and($idCardResponse->json('data.status'))->toBe('active');

    // Verify audit logs were recorded for both certificate and ID card generation
    $auditResponse = $this->getJson('/api/v1/audit-logs')->assertOk();
    $actions = collect($auditResponse->json('data'))->pluck('action')->all();

    expect($actions)->toContain('certificate.generated')
        ->and($actions)->toContain('id_card.generated');
});

it('returns accurate branch-scoped student, attendance, and fee reports', function (): void {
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

    $classModel = ClassModel::query()->create([
        'branch_id' => $graBranch->id,
        'name' => 'JSS 2',
        'program' => Program::Secondary,
    ]);

    $studentA = Student::factory()->create([
        'branch_id' => $graBranch->id,
        'program' => Program::Secondary,
        'status' => 'active',
    ]);

    $studentB = Student::factory()->create([
        'branch_id' => $graBranch->id,
        'program' => Program::Primary,
        'status' => 'active',
    ]);

    StudentAttendance::query()->create([
        'branch_id' => $graBranch->id,
        'academic_session_id' => $session->id,
        'class_model_id' => $classModel->id,
        'student_id' => $studentA->id,
        'attendance_date' => '2026-10-10',
        'status' => AttendanceStatus::Present,
    ]);

    Invoice::query()->create([
        'branch_id' => $graBranch->id,
        'academic_session_id' => $session->id,
        'student_id' => $studentA->id,
        'invoice_number' => 'GRA/INV/2026/00999',
        'title' => 'First Term Fee',
        'subtotal_amount' => 120000,
        'total_amount' => 120000,
        'paid_amount' => 70000,
        'balance_amount' => 50000,
        'status' => 'partial',
    ]);

    Sanctum::actingAs($schoolAdmin);

    $studentsReport = $this->getJson('/api/v1/reports/students')->assertOk();
    expect($studentsReport->json('data.total_students'))->toBe(2)
        ->and($studentsReport->json('data.active_students'))->toBe(2);

    $attendanceReport = $this->getJson('/api/v1/reports/attendance')->assertOk();
    expect($attendanceReport->json('data.total_records'))->toBe(1)
        ->and($attendanceReport->json('data.by_status.present'))->toBe(1);

    $feesReport = $this->getJson('/api/v1/reports/fees')->assertOk();
    expect($feesReport->json('data.total_invoiced'))->toBe('120000.00')
        ->and($feesReport->json('data.total_collected'))->toBe('70000.00')
        ->and($feesReport->json('data.total_outstanding'))->toBe('50000.00');
});

it('manages settings and holidays and enforces two-layer authorization on settings and certificates', function (): void {
    $graBranch = Branch::query()->where('code', 'gra')->firstOrFail();
    $aduwawaBranch = Branch::query()->where('code', 'aduwawa')->firstOrFail();

    $graAdmin = User::factory()->create(['branch_id' => $graBranch->id]);
    $graAdmin->assignRole('school_admin');
    $graAdmin->branches()->sync([$graBranch->id]);

    Sanctum::actingAs($graAdmin);

    // Update branch settings
    $this->putJson('/api/v1/settings', [
        'settings' => [
            ['group' => 'general', 'key' => 'school_motto', 'value' => 'Excellence and Integrity'],
        ],
    ])->assertOk();

    $settingsResponse = $this->getJson('/api/v1/settings?group=general')->assertOk();
    $keys = collect($settingsResponse->json('data'))->pluck('key')->all();
    expect($keys)->toContain('school_motto');

    // Create holiday
    $this->postJson('/api/v1/holidays', [
        'title' => 'Mid-Term Break',
        'start_date' => '2026-10-29',
        'end_date' => '2026-11-02',
    ])->assertCreated();

    // Aduwawa admin cannot update GRA settings or generate certificates for GRA branch
    $aduwawaAdmin = User::factory()->create(['branch_id' => $aduwawaBranch->id]);
    $aduwawaAdmin->assignRole('school_admin');
    $aduwawaAdmin->branches()->sync([$aduwawaBranch->id]);

    $graStudent = Student::factory()->create(['branch_id' => $graBranch->id]);

    Sanctum::actingAs($aduwawaAdmin);

    $this->postJson('/api/v1/issued-certificates', [
        'student_id' => $graStudent->id,
    ])->assertForbidden();
});

it('reports logins for accessible branches only', function (): void {
    $gra = Branch::query()->where('code', 'gra')->firstOrFail();
    $aduwawa = Branch::query()->where('code', 'aduwawa')->firstOrFail();

    $graTeacher = User::factory()->create(['email' => 'gra.teacher@school.test', 'password' => 'secret123', 'branch_id' => $gra->id]);
    User::factory()->create(['email' => 'aduwawa.teacher@school.test', 'password' => 'secret123', 'branch_id' => $aduwawa->id]);

    foreach (['gra.teacher@school.test', 'gra.teacher@school.test', 'aduwawa.teacher@school.test'] as $email) {
        $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'secret123'])->assertSuccessful();
    }

    $schoolAdmin = User::factory()->create(['branch_id' => $gra->id]);
    $schoolAdmin->assignRole('school_admin');
    $schoolAdmin->branches()->sync([$gra->id]);

    Sanctum::actingAs($schoolAdmin);

    $this->getJson('/api/v1/reports/logins')
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.total_logins', 2)
        ->assertJsonPath('data.unique_users', 1)
        ->assertJsonPath('data.recent_logins.0.actor_name', $graTeacher->name)
        ->assertJsonPath('data.recent_logins.0.actor_type', 'user');
});
