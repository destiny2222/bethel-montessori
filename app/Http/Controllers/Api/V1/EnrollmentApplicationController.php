<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Enrollment\InitiateEnrollmentPaymentAction;
use App\Actions\Enrollment\ReviewEnrollmentApplicationAction;
use App\Actions\Fee\VerifyOnlinePaymentAction;
use App\Enums\EnrollmentStatus;
use App\Enums\PaymentProvider;
use App\Http\Controllers\Controller;
use App\Http\Requests\Enrollment\InitiateEnrollmentPaymentRequest;
use App\Http\Requests\Enrollment\ReviewEnrollmentApplicationRequest;
use App\Http\Requests\Enrollment\StoreEnrollmentApplicationRequest;
use App\Http\Resources\EnrollmentApplicationResource;
use App\Http\Resources\PaymentTransactionResource;
use App\Mail\EnrollmentApplicationReceivedMail;
use App\Models\Admin;
use App\Models\AdmissionProgram;
use App\Models\Branch;
use App\Models\EnrollmentApplication;
use App\Models\PaymentGatewayConfig;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

class EnrollmentApplicationController extends Controller
{
    /**
     * Public endpoint: Fetch dynamic enrollment configuration (program fees and active campuses).
     * GET /api/v1/enrollments/config
     */
    public function config(Request $request): JsonResponse
    {
        $branchId = $request->string('branch_id')->toString() ?: null;
        $branchCode = $request->string('branch')->toString() ?: null;

        if (! $branchId && $branchCode) {
            $branchId = Branch::query()->where('code', $branchCode)->value('id');
        }

        $activeBranches = Branch::query()
            ->where('is_active', true)
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get();

        $targetBranchId = $branchId ?: $activeBranches->firstWhere('is_main', true)?->id ?? $activeBranches->first()?->id;

        $settings = $targetBranchId
            ? Setting::withoutGlobalScopes()
                ->where('branch_id', $targetBranchId)
                ->pluck('value', 'key')
            : collect();

        $currency = (string) $settings->get('currency', '₦');
        $currencySymbol = ($currency === 'NGN' || $currency === 'NGN ' || $currency === '₦') ? '₦' : ($currency.' ');

        $programFees = $this->resolveProgramFees($targetBranchId, $settings->all(), $currencySymbol);

        $branchesData = [];
        $branchesById = [];
        $branchList = [];

        foreach ($activeBranches as $branch) {
            $data = [
                'id' => $branch->id,
                'code' => $branch->code,
                'name' => $branch->name,
                'address' => $branch->address,
                'phone' => $branch->phone,
                'email' => $branch->email,
                'is_main' => (bool) $branch->is_main,
                'is_active' => (bool) $branch->is_active,
                'features' => $branch->features ?? [],
            ];

            $branchesData[$branch->code] = $data;
            $branchesById[$branch->id] = $data;
            $branchList[] = $data;
        }

        return $this->successResponse([
            'programFees' => $programFees,
            'branches' => $branchesData,
            'branchesById' => $branchesById,
            'branchList' => $branchList,
        ], 'Enrollment configuration retrieved successfully.');
    }

    /**
     * Public endpoint: Fetch dynamic program definitions & fees.
     * GET /api/v1/enrollments/programs
     */
    public function programs(Request $request): JsonResponse
    {
        $config = $this->config($request)->getData(true);

        return $this->successResponse(
            $config['data']['programFees'] ?? [],
            'Program definitions retrieved successfully.',
        );
    }

    /**
     * Protected endpoint: Configure program definitions & fees (Super Admin and School Admin).
     * PUT /api/v1/enrollments/config
     */
    public function updateConfig(Request $request): JsonResponse
    {
        /** @var User|Admin $user */
        $user = $request->user();

        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $user?->branch_id);

        if (! $user->isSuperAdmin()) {
            if (! $user->hasRole('school_admin') && ! $user->hasPermissionTo('settings.manage')) {
                abort(403, 'Unauthorized. Only Super Admin and School Admin can configure program definitions.');
            }

            if ($branchId && ! $user->canAccessBranch($branchId)) {
                abort(403, 'Unauthorized to configure settings for this branch.');
            }
        }

        if (! $branchId) {
            $branchId = Branch::query()->where('is_main', true)->value('id')
                ?? Branch::query()->value('id');
        }

        $inputDefs = $request->input('programDefs') ?? $request->input('program_defs') ?? $request->input('programFees');
        if ($inputDefs) {
            $request->merge(['programDefs' => $inputDefs]);
        }

        $validated = $request->validate([
            'branch_id' => ['nullable', 'uuid', 'exists:branches,id'],
            'programDefs' => ['required', 'array', 'min:1'],
            'programDefs.*.name' => ['required', 'string', 'max:100'],
            'programDefs.*.age' => ['required', 'string', 'max:50'],
            'programDefs.*.amount' => ['required', 'numeric', 'min:0'],
            'programDefs.*.fee' => ['nullable', 'string', 'max:50'],
        ]);

        $currency = Setting::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->where('key', 'currency')
            ->value('value') ?? '₦';

        $currencySymbol = ($currency === 'NGN' || $currency === 'NGN ' || $currency === '₦') ? '₦' : ($currency.' ');

        $normalizedDefs = [];
        foreach ($validated['programDefs'] as $key => $prog) {
            $amount = (int) $prog['amount'];
            $feeStr = ! empty($prog['fee'])
                ? (string) $prog['fee']
                : $currencySymbol.number_format($amount);

            $normalizedDefs[$key] = [
                'name' => (string) $prog['name'],
                'age' => (string) $prog['age'],
                'fee' => $feeStr,
                'amount' => $amount,
            ];

            // Keep enrollment_fee_{$key} in sync for direct lookups
            Setting::withoutGlobalScopes()->updateOrCreate(
                [
                    'branch_id' => $branchId,
                    'key' => "enrollment_fee_{$key}",
                ],
                [
                    'group' => 'fees',
                    'value' => $amount,
                ],
            );
        }

        Setting::withoutGlobalScopes()->updateOrCreate(
            [
                'branch_id' => $branchId,
                'key' => 'program_defs',
            ],
            [
                'group' => 'enrollment',
                'value' => $normalizedDefs,
            ],
        );

        return $this->successResponse([
            'branch_id' => $branchId,
            'programDefs' => $normalizedDefs,
        ], 'Program definitions configured successfully.');
    }

    /**
     * Public endpoint: Submit a new online enrollment application and return payment prompt details.
     */
    public function store(StoreEnrollmentApplicationRequest $request): JsonResponse
    {
        $branchId = $request->string('branch_id')->toString();
        $program = $request->string('program')->toString();

        $savedDefs = Setting::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->where('key', 'program_defs')
            ->value('value');

        $configuredFee = Setting::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->whereIn('key', ["enrollment_fee_{$program}", 'enrollment_fee'])
            ->orderByRaw('CASE WHEN `key` = ? THEN 0 ELSE 1 END', ["enrollment_fee_{$program}"])
            ->first();

        $programModel = AdmissionProgram::query()
            ->active()
            ->forBranch($branchId ?: null)
            ->where('code', $program)
            ->orderByRaw('CASE WHEN branch_id IS NOT NULL THEN 0 ELSE 1 END')
            ->first();

        if ($programModel) {
            $enrollmentFeeAmount = (float) $programModel->fee_amount;
        } elseif (is_array($savedDefs) && isset($savedDefs[$program]['amount'])) {
            $enrollmentFeeAmount = (float) $savedDefs[$program]['amount'];
        } elseif (is_numeric($configuredFee?->value)) {
            $enrollmentFeeAmount = (float) $configuredFee->value;
        } else {
            $enrollmentFeeAmount = 15000.00;
        }

        $enrollment = EnrollmentApplication::query()->create([
            ...$request->validated(),
            'status' => EnrollmentStatus::Pending,
            'enrollment_fee_amount' => $enrollmentFeeAmount,
            'payment_status' => 'unpaid',
            'expires_at' => now()->addHours(48),
        ]);

        $enrollment->load('branch');

        Mail::to($enrollment->parent_email)->queue(new EnrollmentApplicationReceivedMail($enrollment));

        return $this->successResponse(
            new EnrollmentApplicationResource($enrollment),
            'Enrollment application submitted. Please proceed to complete your enrollment fee payment.',
            201,
        );
    }

    /**
     * Public endpoint: Look up enrollment application status & payment options by ID, application_number, or payment_token.
     */
    public function statusLookup(string $identifier): JsonResponse
    {
        $enrollment = $this->resolveEnrollmentByIdentifier($identifier);

        if (
            $enrollment->payment_status !== 'paid'
            && $enrollment->expires_at !== null
            && $enrollment->expires_at->isPast()
        ) {
            $enrollment->update(['payment_status' => 'expired']);
        }

        $enabledGateways = PaymentGatewayConfig::withoutGlobalScopes()
            ->where('branch_id', $enrollment->branch_id)
            ->where('is_enabled', true)
            ->orderByDesc('is_default')
            ->get();

        $defaultGateway = $enabledGateways->firstWhere('is_default', true) ?? $enabledGateways->first();

        $enrollment->load(['branch', 'paymentTransactions']);

        return response()->json([
            'success' => true,
            'data' => [
                'enrollment' => new EnrollmentApplicationResource($enrollment),
                'payment_summary' => [
                    'amount_due' => $enrollment->enrollment_fee_amount,
                    'currency' => 'NGN',
                    'payment_status' => $enrollment->payment_status,
                    'is_expired' => $enrollment->payment_status === 'expired',
                    'expires_at' => $enrollment->expires_at?->toISOString(),
                    'default_provider' => $defaultGateway?->provider instanceof PaymentProvider
                        ? $defaultGateway->provider->value
                        : $defaultGateway?->provider,
                    'enabled_providers' => $enabledGateways->map(fn (PaymentGatewayConfig $c) => [
                        'provider' => $c->provider instanceof PaymentProvider ? $c->provider->value : (string) $c->provider,
                        'is_default' => $c->is_default,
                        'public_key' => $c->public_key,
                    ])->values(),
                ],
            ],
        ]);
    }

    /**
     * Public endpoint: Initiate or retry online payment for an enrollment application.
     */
    public function initiatePayment(
        string $identifier,
        InitiateEnrollmentPaymentRequest $request,
        InitiateEnrollmentPaymentAction $action,
    ): JsonResponse {
        $enrollment = $this->resolveEnrollmentByIdentifier($identifier);

        $transaction = $action->execute($enrollment, $request->validated());

        return (new PaymentTransactionResource($transaction))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Public endpoint: Verify an online enrollment payment transaction by reference.
     */
    public function verifyPayment(
        string $reference,
        VerifyOnlinePaymentAction $action,
    ): PaymentTransactionResource {
        $verified = $action->execute($reference);

        return new PaymentTransactionResource($verified);
    }

    /**
     * Protected endpoint: List enrollment applications scoped to the user's accessible branches.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', EnrollmentApplication::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = EnrollmentApplication::query()->with(['branch', 'student', 'paymentTransactions'])->accessibleBy($user);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->string('payment_status')->toString());
        }

        if ($request->filled('program')) {
            $query->where('program', $request->string('program')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('surname', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('application_number', 'like', "%{$search}%")
                    ->orWhere('parent_name', 'like', "%{$search}%")
                    ->orWhere('parent_email', 'like', "%{$search}%");
            });
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $enrollments = $query->latest()->paginate($perPage);

        return $this->successResponse(
            EnrollmentApplicationResource::collection($enrollments),
            'Enrollment applications retrieved successfully.',
        );
    }

    /**
     * Protected endpoint: View a single enrollment application.
     */
    public function show(EnrollmentApplication $enrollment): JsonResponse
    {
        Gate::authorize('view', $enrollment);

        $enrollment->load(['branch', 'student.guardians', 'paymentTransactions']);

        return $this->successResponse(
            new EnrollmentApplicationResource($enrollment),
            'Enrollment application retrieved successfully.',
        );
    }

    /**
     * Protected endpoint: Review (accept or reject) an enrollment application.
     */
    public function review(
        ReviewEnrollmentApplicationRequest $request,
        EnrollmentApplication $enrollment,
        ReviewEnrollmentApplicationAction $reviewAction,
    ): JsonResponse {
        /** @var User|Admin $reviewer */
        $reviewer = $request->user();
        $action = $request->string('action')->toString();

        if ($action === 'accept') {
            $updated = $reviewAction->accept(
                $enrollment,
                $reviewer,
                $request->validated('admission_number'),
            );

            return $this->successResponse(
                new EnrollmentApplicationResource($updated),
                'Enrollment application accepted and student record created.',
            );
        }

        $updated = $reviewAction->reject(
            $enrollment,
            $reviewer,
            $request->string('rejection_reason')->toString(),
        );

        return $this->successResponse(
            new EnrollmentApplicationResource($updated),
            'Enrollment application rejected.',
        );
    }

    /**
     * Protected endpoint: Soft-delete an enrollment application.
     */
    public function destroy(EnrollmentApplication $enrollment): JsonResponse
    {
        Gate::authorize('delete', $enrollment);

        $enrollment->delete();

        return $this->successResponse(null, 'Enrollment application deleted successfully.');
    }

    /**
     * Build the public program fee map for a branch.
     *
     * Dedicated admission program records take precedence. Otherwise the default
     * program definitions are overlaid with the branch's `program_defs` setting
     * and then any per-program `enrollment_fee_{code}` overrides.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, array{name: string, age: string, fee: string, amount: int, id?: string, code?: string}>
     */
    protected function resolveProgramFees(?string $branchId, array $settings, string $currencySymbol): array
    {
        $dbPrograms = AdmissionProgram::query()
            ->active()
            ->forBranch($branchId)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        if ($dbPrograms->isNotEmpty()) {
            return $dbPrograms->mapWithKeys(fn (AdmissionProgram $program): array => [
                $program->code => [
                    'id' => $program->id,
                    'name' => $program->name,
                    'code' => $program->code,
                    'age' => (string) $program->age_range,
                    'fee' => $currencySymbol.number_format((int) $program->fee_amount),
                    'amount' => (int) $program->fee_amount,
                ],
            ])->all();
        }

        $savedDefinitions = is_array($settings['program_defs'] ?? null) ? $settings['program_defs'] : [];
        $programFees = [];

        foreach (AdmissionProgram::defaultDefinitions() as $code => $default) {
            $saved = is_array($savedDefinitions[$code] ?? null) ? $savedDefinitions[$code] : [];
            $amount = (int) ($saved['amount'] ?? $default['fee_amount']);

            if (is_numeric($settings["enrollment_fee_{$code}"] ?? null)) {
                $amount = (int) $settings["enrollment_fee_{$code}"];
            }

            $programFees[$code] = [
                'name' => (string) ($saved['name'] ?? $default['name']),
                'age' => (string) ($saved['age'] ?? $default['age_range']),
                'fee' => $currencySymbol.number_format($amount),
                'amount' => $amount,
            ];
        }

        foreach ($savedDefinitions as $code => $saved) {
            if (! isset($programFees[$code]) && is_array($saved) && isset($saved['amount'])) {
                $amount = (int) $saved['amount'];
                $programFees[$code] = [
                    'name' => (string) ($saved['name'] ?? $code),
                    'age' => (string) ($saved['age'] ?? ''),
                    'fee' => $currencySymbol.number_format($amount),
                    'amount' => $amount,
                ];
            }
        }

        return $programFees;
    }

    protected function resolveEnrollmentByIdentifier(string $identifier): EnrollmentApplication
    {
        return EnrollmentApplication::query()
            ->where('id', $identifier)
            ->orWhere('payment_token', $identifier)
            ->orWhere('application_number', $identifier)
            ->firstOrFail();
    }
}
