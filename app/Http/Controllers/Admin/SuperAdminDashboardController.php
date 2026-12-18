<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Certificate\GenerateStudentCertificateAction;
use App\Actions\Certificate\GenerateStudentIdCardAction;
use App\Actions\Enrollment\ReviewEnrollmentApplicationAction;
use App\Actions\Fee\ConfigurePaymentGatewayAction;
use App\Actions\Fee\GenerateStudentInvoiceAction;
use App\Actions\Fee\RecordFeePaymentAction;
use App\Actions\Student\EnrollAndPromoteStudentAction;
use App\Enums\PaymentProvider;
use App\Enums\Program;
use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\AdmissionProgram;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\CertificateTemplate;
use App\Models\ClassModel;
use App\Models\Classroom;
use App\Models\EnrollmentApplication;
use App\Models\Exam;
use App\Models\ExamType;
use App\Models\FeeDiscount;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\GradeScale;
use App\Models\Guardian;
use App\Models\Holiday;
use App\Models\Invoice;
use App\Models\IssuedCertificate;
use App\Models\Mark;
use App\Models\OnlineExam;
use App\Models\Payment;
use App\Models\PaymentGatewayConfig;
use App\Models\PaymentTransaction;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentIdCard;
use App\Models\Subject;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class SuperAdminDashboardController extends Controller
{
    protected function activeBranchId(): ?string
    {
        $branchId = session('admin_selected_branch_id');

        return is_string($branchId) && $branchId !== '' ? $branchId : null;
    }

    protected function defaultBranchId(): string
    {
        return $this->activeBranchId()
            ?? (string) (Branch::query()->where('is_main', true)->value('id') ?? Branch::query()->value('id'));
    }

    public function switchBranch(Request $request): RedirectResponse
    {
        $branchId = $request->input('branch_id');

        if (empty($branchId) || $branchId === 'all') {
            session()->forget('admin_selected_branch_id');

            return back()->with('success', 'Switched view to All Branches.');
        }

        $branch = Branch::query()->findOrFail($branchId);
        session(['admin_selected_branch_id' => $branch->id]);

        return back()->with('success', "Switched active branch to {$branch->name}.");
    }

    // =========================================================================
    // 1. BRANCHES MANAGEMENT
    // =========================================================================

    public function branches(): View
    {
        $branches = Branch::query()
            ->withCount(['students', 'staff', 'users'])
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get();

        return view('admin.branches.index', compact('branches'));
    }

    public function storeBranch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', 'unique:branches,code'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_main' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (! empty($validated['is_main'])) {
            Branch::query()->update(['is_main' => false]);
        }

        $branch = Branch::query()->create([
            ...$validated,
            'code' => strtolower($validated['code']),
            'is_main' => (bool) ($validated['is_main'] ?? false),
            'is_active' => $request->boolean('is_active', true),
            'features' => [
                'online_enrollment' => true,
                'online_exams' => true,
                'certificates' => true,
            ],
        ]);

        AuditLogService::record('branch.created', $branch, Auth::guard('admin')->user(), null, $branch->toArray(), $branch->id);

        return back()->with('success', "Branch '{$branch->name}' created successfully.");
    }

    public function updateBranch(Request $request, Branch $branch): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', Rule::unique('branches', 'code')->ignore($branch->id)],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_main' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($request->boolean('is_main')) {
            Branch::query()->where('id', '!=', $branch->id)->update(['is_main' => false]);
        }

        $branch->update([
            'name' => $validated['name'],
            'code' => strtolower($validated['code']),
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'is_main' => $request->boolean('is_main'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Branch '{$branch->name}' updated successfully.");
    }

    public function deleteBranch(Branch $branch): RedirectResponse
    {
        if ($branch->is_main) {
            return back()->with('error', "Cannot delete the main branch '{$branch->name}'.");
        }

        $branch->delete();

        return back()->with('success', "Branch '{$branch->name}' deleted successfully.");
    }

    // =========================================================================
    // 2. ONLINE ENROLLMENTS MANAGEMENT
    // =========================================================================

    public function enrollments(Request $request): View
    {
        $branchId = $this->activeBranchId();

        $query = EnrollmentApplication::query()
            ->with(['branch', 'student', 'paymentTransactions'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')))
            ->when($request->filled('program'), fn ($q) => $q->where('program', $request->string('program')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->string('search');
                $q->where(function ($sub) use ($s) {
                    $sub->where('surname', 'like', "%{$s}%")
                        ->orWhere('first_name', 'like', "%{$s}%")
                        ->orWhere('application_number', 'like', "%{$s}%")
                        ->orWhere('parent_name', 'like', "%{$s}%")
                        ->orWhere('parent_email', 'like', "%{$s}%");
                });
            })
            ->latest();

        $enrollments = $query->paginate(20)->withQueryString();
        $branches = Branch::query()->orderBy('name')->get();

        return view('admin.enrollments.index', compact('enrollments', 'branches'));
    }

    public function reviewEnrollment(
        Request $request,
        string $id,
        ReviewEnrollmentApplicationAction $action,
    ): RedirectResponse {
        $enrollment = EnrollmentApplication::query()->findOrFail($id);
        $reviewer = Auth::guard('admin')->user();
        $decision = $request->string('action')->toString();

        if ($decision === 'accept') {
            $action->accept($enrollment, $reviewer, $request->input('admission_number') ?: null);

            return back()->with('success', "Application {$enrollment->application_number} accepted and Student record created!");
        }

        $request->validate(['rejection_reason' => ['required', 'string', 'max:500']]);
        $action->reject($enrollment, $reviewer, $request->string('rejection_reason')->toString());

        return back()->with('success', "Application {$enrollment->application_number} rejected.");
    }

    // =========================================================================
    // 3. STUDENTS, GUARDIANS & STAFF DIRECTORY
    // =========================================================================

    public function students(Request $request): View
    {
        $branchId = $this->activeBranchId();

        $students = Student::query()
            ->with(['branch', 'guardians', 'studentClasses.classModel', 'studentClasses.section'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($request->filled('program'), fn ($q) => $q->where('program', $request->string('program')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->string('search');
                $q->where(function ($sub) use ($s) {
                    $sub->where('surname', 'like', "%{$s}%")
                        ->orWhere('first_name', 'like', "%{$s}%")
                        ->orWhere('admission_number', 'like', "%{$s}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $branches = Branch::query()->orderBy('name')->get();
        $sessions = AcademicSession::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderByDesc('is_current')
            ->get();
        $classes = ClassModel::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('name')
            ->get();
        $sections = Section::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('name')
            ->get();

        return view('admin.students.index', compact('students', 'branches', 'sessions', 'classes', 'sections'));
    }

    public function storeStudent(Request $request, ReviewEnrollmentApplicationAction $admissionGenerator): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'uuid', 'exists:branches,id'],
            'program' => ['required', Rule::enum(Program::class)],
            'surname' => ['required', 'string', 'max:255'],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'gender' => ['required', 'in:male,female'],
            'dob' => ['nullable', 'date'],
            'admission_number' => ['nullable', 'string', 'max:100', 'unique:students,admission_number'],
            'address' => ['nullable', 'string', 'max:500'],
            'profile_picture' => ['nullable', 'file', 'image', 'max:2048'],
        ]);

        $branch = Branch::query()->findOrFail($validated['branch_id']);
        $admissionNumber = ! empty($validated['admission_number'])
            ? $validated['admission_number']
            : $admissionGenerator->generateAdmissionNumber($branch);

        $photoPath = null;
        if ($request->hasFile('profile_picture')) {
            $photoPath = $request->file('profile_picture')->store('student-passports', 'public');
        }

        Student::query()->create([
            ...$validated,
            'dob' => $validated['dob'] ?? now()->subYears(8)->toDateString(),
            'address' => $validated['address'] ?? $branch->address ?? 'Lagos, Nigeria',
            'admission_number' => $admissionNumber,
            'profile_picture' => $photoPath,
            'status' => 'active',
            'admitted_at' => now()->toDateString(),
        ]);

        return back()->with('success', "Student created with Admission No: {$admissionNumber}.");
    }

    public function assignStudentClass(Request $request, string $id, EnrollAndPromoteStudentAction $action): RedirectResponse
    {
        $student = Student::query()->findOrFail($id);

        $validated = $request->validate([
            'academic_session_id' => ['required', 'uuid', 'exists:academic_sessions,id'],
            'class_model_id' => ['required', 'uuid', 'exists:classes,id'],
            'section_id' => ['nullable', 'uuid', 'exists:sections,id'],
            'roll_number' => ['nullable', 'string', 'max:50'],
        ]);

        $action->assignToClass(
            $student,
            $validated['academic_session_id'],
            $validated['class_model_id'],
            $validated['section_id'] ?? null,
            $validated['roll_number'] ?? null,
        );

        return back()->with('success', "Student {$student->first_name} {$student->surname} assigned/promoted to class successfully.");
    }

    public function staff(Request $request): View
    {
        $branchId = $this->activeBranchId();

        $staffMembers = Staff::query()
            ->with(['branch', 'user'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $branches = Branch::query()->orderBy('name')->get();
        $roles = Role::query()->orderBy('name')->get();

        return view('admin.staff.index', compact('staffMembers', 'branches', 'roles'));
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'uuid', 'exists:branches,id'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'designation' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'in:male,female'],
            'address' => ['nullable', 'string', 'max:500'],
            'role' => ['required', 'string', 'exists:roles,name'],
            'password' => ['required', 'string', 'min:6'],
            'profile_picture' => ['nullable', 'file', 'image', 'max:2048'],
        ]);

        $branch = Branch::query()->findOrFail($validated['branch_id']);

        $photoPath = null;
        if ($request->hasFile('profile_picture')) {
            $photoPath = $request->file('profile_picture')->store('staff-passports', 'public');
        }

        $user = User::query()->create([
            'branch_id' => $branch->id,
            'name' => "{$validated['first_name']} {$validated['last_name']}",
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'avatar' => $photoPath,
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make($validated['password']),
        ]);

        $user->assignRole($validated['role']);
        $user->branches()->syncWithoutDetaching([$branch->id]);

        $count = Staff::query()->withTrashed()->where('branch_id', $branch->id)->count() + 1;
        $employeeId = strtoupper($branch->code).'/STF/'.now()->format('Y').'/'.str_pad((string) $count, 4, '0', STR_PAD_LEFT);

        Staff::query()->create([
            'branch_id' => $branch->id,
            'user_id' => $user->id,
            'employee_number' => $employeeId,
            'first_name' => $validated['first_name'],
            'surname' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'gender' => $validated['gender'] ?? 'male',
            'profile_picture' => $photoPath,
            'address' => $validated['address'] ?? null,
            'designation' => $validated['designation'],
            'department' => $validated['department'] ?? null,
            'joined_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        return back()->with('success', "Staff member created with Employee ID: {$employeeId}.");
    }

    public function guardians(Request $request): View
    {
        $branchId = $this->activeBranchId();

        $guardians = Guardian::query()
            ->with(['branch', 'students'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $branches = Branch::query()->orderBy('name')->get();

        return view('admin.guardians.index', compact('guardians', 'branches'));
    }

    // =========================================================================
    // 4. ACADEMIC STRUCTURE (SESSIONS, CLASSES, SECTIONS, SUBJECTS, CLASSROOMS)
    // =========================================================================

    public function academics(): View
    {
        $branchId = $this->activeBranchId();

        $branches = Branch::query()->orderBy('name')->get();
        $sessions = AcademicSession::query()
            ->with('branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest('start_date')
            ->get();

        $classes = ClassModel::query()
            ->with(['branch', 'sections'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('name')
            ->get();

        $subjects = Subject::query()
            ->with('branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('name')
            ->get();

        $classrooms = Classroom::query()
            ->with('branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('name')
            ->get();

        return view('admin.academics.index', compact('branches', 'sessions', 'classes', 'subjects', 'classrooms'));
    }

    public function storeAcademicSession(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'uuid', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_current' => ['sometimes', 'boolean'],
        ]);

        if ($request->boolean('is_current')) {
            AcademicSession::query()
                ->where('branch_id', $validated['branch_id'])
                ->update(['is_current' => false]);
        }

        AcademicSession::query()->create([
            ...$validated,
            'is_current' => $request->boolean('is_current'),
        ]);

        return back()->with('success', 'Academic session created successfully.');
    }

    public function storeSchoolClass(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'uuid', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:255'],
            'program' => ['required', Rule::enum(Program::class)],
        ]);

        ClassModel::query()->create($validated);

        return back()->with('success', 'Class created successfully.');
    }

    public function storeSection(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'uuid', 'exists:branches,id'],
            'class_model_id' => ['required', 'uuid', 'exists:classes,id'],
            'name' => ['required', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1'],
        ]);

        Section::query()->create($validated);

        return back()->with('success', 'Section created successfully.');
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'uuid', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'type' => ['required', 'in:theory,practical,both'],
        ]);

        Subject::query()->create($validated);

        return back()->with('success', 'Subject created successfully.');
    }

    public function storeClassroom(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'uuid', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1'],
        ]);

        Classroom::query()->create($validated);

        return back()->with('success', 'Classroom created successfully.');
    }

    // =========================================================================
    // 5. ATTENDANCE & EXAMINATIONS
    // =========================================================================

    public function attendance(Request $request): View
    {
        $branchId = $this->activeBranchId();

        $attendances = StudentAttendance::withoutGlobalScopes()
            ->with(['branch', 'student', 'classModel', 'subject'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('attendance_date', $request->string('date')))
            ->latest('attendance_date')
            ->paginate(25)
            ->withQueryString();

        $summary = StudentAttendance::withoutGlobalScopes()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.attendance.index', compact('attendances', 'summary'));
    }

    public function examinations(): View
    {
        $branchId = $this->activeBranchId();

        $branches = Branch::query()->orderBy('name')->get();
        $sessions = AcademicSession::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->get();
        $examTypes = ExamType::query()
            ->with('branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->get();
        $exams = Exam::query()
            ->with(['branch', 'academicSession', 'examType'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest()
            ->get();
        $gradeScales = GradeScale::query()
            ->with('branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderByDesc('min_score')
            ->get();
        $onlineExams = OnlineExam::query()
            ->with(['branch', 'classModel', 'subject'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest()
            ->get();
        $recentMarks = Mark::withoutGlobalScopes()
            ->with(['student', 'subject', 'exam'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest()
            ->limit(25)
            ->get();

        return view('admin.examinations.index', compact(
            'branches',
            'sessions',
            'examTypes',
            'exams',
            'gradeScales',
            'onlineExams',
            'recentMarks',
        ));
    }

    public function storeExam(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'uuid', 'exists:branches,id'],
            'academic_session_id' => ['required', 'uuid', 'exists:academic_sessions,id'],
            'exam_type_id' => ['nullable', 'uuid', 'exists:exam_types,id'],
            'name' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        if (empty($validated['exam_type_id'])) {
            $examType = ExamType::query()->firstOrCreate(
                ['branch_id' => $validated['branch_id'], 'name' => 'Terminal Examination'],
                ['calculation_rules' => ['mode' => 'sum'], 'is_active' => true],
            );
            $validated['exam_type_id'] = $examType->id;
        }

        Exam::query()->create([
            ...$validated,
            'is_published' => true,
        ]);

        return back()->with('success', 'Examination created successfully.');
    }

    // =========================================================================
    // 6. FEES, INVOICES, PAYMENTS & PAYMENT GATEWAYS (PAYSTACK, FLUTTERWAVE, KORAPAY)
    // =========================================================================

    public function fees(): View
    {
        $branchId = $this->activeBranchId();

        $branches = Branch::query()->orderBy('name')->get();
        $sessions = AcademicSession::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->get();
        $students = Student::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('surname')
            ->get();
        $feeGroups = FeeGroup::query()
            ->with('branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->get();
        $feeTypes = FeeType::query()
            ->with(['branch', 'feeGroup'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->get();
        $feeDiscounts = FeeDiscount::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->get();
        $invoices = Invoice::query()
            ->with(['branch', 'student', 'payments'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest()
            ->paginate(20);
        $payments = Payment::query()
            ->with(['branch', 'student', 'invoice'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest()
            ->limit(20)
            ->get();

        return view('admin.fees.index', compact(
            'branches',
            'sessions',
            'students',
            'feeGroups',
            'feeTypes',
            'feeDiscounts',
            'invoices',
            'payments',
        ));
    }

    public function storeInvoice(Request $request, GenerateStudentInvoiceAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'uuid', 'exists:branches,id'],
            'academic_session_id' => ['required', 'uuid', 'exists:academic_sessions,id'],
            'student_id' => ['required', 'uuid', 'exists:students,id'],
            'title' => ['required', 'string', 'max:255'],
            'subtotal_amount' => ['required', 'numeric', 'min:0'],
            'fine_amount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
        ]);

        $invoice = $action->execute($validated, Auth::guard('admin')->user());

        return back()->with('success', "Invoice {$invoice->invoice_number} generated for ₦".number_format((float) $invoice->total_amount, 2).'.');
    }

    public function storeManualPayment(Request $request, RecordFeePaymentAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'invoice_id' => ['required', 'uuid', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = $action->execute($validated, Auth::guard('admin')->user());

        return back()->with('success', "Payment recorded! Receipt No: {$payment->receipt_number}.");
    }

    public function paymentGateways(): View
    {
        $branchId = $this->defaultBranchId();
        $branches = Branch::query()->orderBy('name')->get();
        $selectedBranch = Branch::query()->find($branchId) ?? $branches->first();

        $configs = PaymentGatewayConfig::withoutGlobalScopes()
            ->where('branch_id', $selectedBranch?->id)
            ->get()
            ->keyBy(fn (PaymentGatewayConfig $c) => $c->provider instanceof PaymentProvider ? $c->provider->value : (string) $c->provider);

        $recentTransactions = PaymentTransaction::withoutGlobalScopes()
            ->with(['branch', 'student', 'invoice', 'enrollmentApplication'])
            ->when($this->activeBranchId(), fn ($q, $b) => $q->where('branch_id', $b))
            ->latest()
            ->limit(25)
            ->get();

        return view('admin.payment_gateways.index', compact(
            'branches',
            'selectedBranch',
            'configs',
            'recentTransactions',
        ));
    }

    public function updatePaymentGateway(Request $request, ConfigurePaymentGatewayAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'uuid', 'exists:branches,id'],
            'provider' => ['required', Rule::enum(PaymentProvider::class)],
            'is_enabled' => ['sometimes', 'boolean'],
            'is_default' => ['sometimes', 'boolean'],
            'mode' => ['required', 'in:test,live'],
            'public_key' => ['nullable', 'string', 'max:500'],
            'secret_key' => ['nullable', 'string', 'max:500'],
            'webhook_secret' => ['nullable', 'string', 'max:500'],
        ]);

        $payload = [
            'branch_id' => $validated['branch_id'],
            'provider' => $validated['provider'],
            'is_enabled' => $request->boolean('is_enabled'),
            'is_default' => $request->boolean('is_default'),
            'mode' => $validated['mode'],
        ];

        if ($request->filled('public_key')) {
            $payload['public_key'] = $validated['public_key'];
        }
        if ($request->filled('secret_key')) {
            $payload['secret_key'] = $validated['secret_key'];
        }
        if ($request->filled('webhook_secret')) {
            $payload['webhook_secret'] = $validated['webhook_secret'];
        }

        $config = $action->execute($payload, Auth::guard('admin')->user());

        $providerLabel = $config->provider instanceof PaymentProvider ? $config->provider->label() : ucfirst((string) $config->provider);

        return back()->with('success', "{$providerLabel} gateway configuration saved successfully.");
    }

    // =========================================================================
    // 7. CERTIFICATES, ID CARDS, SETTINGS, HOLIDAYS & AUDIT LOGS
    // =========================================================================

    public function certificates(): View
    {
        $branchId = $this->activeBranchId();

        $branches = Branch::query()->orderBy('name')->get();
        $students = Student::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('surname')
            ->get();
        $templates = CertificateTemplate::query()
            ->with('branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest()
            ->get();
        $issuedCertificates = IssuedCertificate::query()
            ->with(['branch', 'student', 'template'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest()
            ->limit(25)
            ->get();
        $idCards = StudentIdCard::query()
            ->with(['branch', 'student'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest()
            ->limit(25)
            ->get();

        return view('admin.certificates.index', compact(
            'branches',
            'students',
            'templates',
            'issuedCertificates',
            'idCards',
        ));
    }

    public function storeCertificate(Request $request, GenerateStudentCertificateAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'uuid', 'exists:students,id'],
            'type' => ['required', 'string', 'max:100'],
            'issue_date' => ['required', 'date'],
        ]);

        $student = Student::query()->findOrFail($validated['student_id']);

        $cert = $action->execute([
            'branch_id' => $student->branch_id,
            'student_id' => $student->id,
            'type' => $validated['type'],
            'issue_date' => $validated['issue_date'],
        ], Auth::guard('admin')->user());

        return back()->with('success', "Certificate {$cert->certificate_number} issued to {$student->first_name} {$student->surname}.");
    }

    public function storeIdCard(Request $request, GenerateStudentIdCardAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'uuid', 'exists:students,id'],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after_or_equal:issue_date'],
        ]);

        $student = Student::query()->findOrFail($validated['student_id']);

        $card = $action->execute([
            'branch_id' => $student->branch_id,
            'student_id' => $student->id,
            'issue_date' => $validated['issue_date'],
            'expiry_date' => $validated['expiry_date'],
        ], Auth::guard('admin')->user());

        return back()->with('success', "Student ID Card {$card->card_number} generated for {$student->first_name} {$student->surname}.");
    }

    public function settings(): View
    {
        $branchId = $this->defaultBranchId();
        $branches = Branch::query()->orderBy('name')->get();
        $selectedBranch = Branch::query()->find($branchId) ?? $branches->first();

        $settings = Setting::withoutGlobalScopes()
            ->where('branch_id', $selectedBranch?->id)
            ->pluck('value', 'key');

        $holidays = Holiday::query()
            ->with('branch')
            ->when($this->activeBranchId(), fn ($q, $b) => $q->where('branch_id', $b))
            ->orderBy('start_date')
            ->get();

        return view('admin.system_settings.index', compact('branches', 'selectedBranch', 'settings', 'holidays'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'uuid', 'exists:branches,id'],
            'school_name' => ['required', 'string', 'max:255'],
            'school_motto' => ['nullable', 'string', 'max:255'],
            'currency' => ['required', 'string', 'max:10'],
            'enrollment_fee' => ['nullable', 'numeric', 'min:0'],
            'attendance_mode' => ['required', 'in:daily,subject,both'],
            ...collect(array_keys(AdmissionProgram::defaultDefinitions()))
                ->flatMap(fn (string $code): array => [
                    "{$code}_fee" => ['nullable', 'numeric', 'min:0'],
                    "{$code}_age" => ['nullable', 'string', 'max:50'],
                ])->all(),
        ]);

        $branchId = $validated['branch_id'];
        $pairs = [
            'school_name' => ['group' => 'general', 'value' => $validated['school_name']],
            'school_motto' => ['group' => 'general', 'value' => $validated['school_motto'] ?? ''],
            'currency' => ['group' => 'general', 'value' => $validated['currency']],
            'attendance_mode' => ['group' => 'academics', 'value' => $validated['attendance_mode']],
        ];

        if (isset($validated['enrollment_fee'])) {
            $pairs['enrollment_fee'] = ['group' => 'fees', 'value' => (float) $validated['enrollment_fee']];
        }

        $currencySymbol = in_array(trim($validated['currency']), ['NGN', '₦'], true) ? '₦' : $validated['currency'].' ';
        $programDefinitions = [];
        foreach (AdmissionProgram::defaultDefinitions() as $code => $default) {
            if (! isset($validated["{$code}_fee"])) {
                continue;
            }

            $amount = (int) $validated["{$code}_fee"];
            $programDefinitions[$code] = [
                'name' => $default['name'],
                'age' => $validated["{$code}_age"] ?? $default['age_range'],
                'fee' => $currencySymbol.number_format($amount),
                'amount' => $amount,
            ];
            $pairs["enrollment_fee_{$code}"] = ['group' => 'fees', 'value' => $amount];
        }

        if ($programDefinitions !== []) {
            $pairs['program_defs'] = ['group' => 'enrollment', 'value' => $programDefinitions];
        }

        foreach ($pairs as $key => $meta) {
            Setting::withoutGlobalScopes()->updateOrCreate(
                ['branch_id' => $branchId, 'key' => $key],
                ['group' => $meta['group'], 'value' => $meta['value']],
            );
        }

        return back()->with('success', 'School & branch settings updated successfully.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'uuid', 'exists:branches,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        Holiday::query()->create($validated);

        return back()->with('success', 'Holiday added to academic calendar.');
    }

    public function auditLogs(Request $request): View
    {
        $branchId = $this->activeBranchId();

        $logs = AuditLog::withoutGlobalScopes()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->string('action')))
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit_logs.index', compact('logs'));
    }

    public function programs(Request $request): View
    {
        $branchId = $this->activeBranchId();
        $branches = Branch::query()->orderBy('name')->get();
        $selectedBranch = $branchId ? Branch::query()->find($branchId) : null;

        $programs = AdmissionProgram::query()
            ->with('branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId)->orWhereNull('branch_id'))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $search = $request->string('search')->toString();
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.programs.index', compact('programs', 'branches', 'selectedBranch'));
    }

    public function storeProgram(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'uuid', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50'],
            'age_range' => ['required', 'string', 'max:50'],
            'fee_amount' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = Str::slug($validated['code']);
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        $program = AdmissionProgram::query()->create($validated);

        return back()->with('success', "Admission program '{$program->name}' created successfully.");
    }

    public function updateProgram(Request $request, AdmissionProgram $program): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'uuid', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50'],
            'age_range' => ['required', 'string', 'max:50'],
            'fee_amount' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = Str::slug($validated['code']);
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : $program->is_active;

        $program->update($validated);

        return back()->with('success', "Admission program '{$program->name}' updated successfully.");
    }

    public function deleteProgram(AdmissionProgram $program): RedirectResponse
    {
        $name = $program->name;
        $program->delete();

        return back()->with('success', "Admission program '{$name}' deleted successfully.");
    }
}
