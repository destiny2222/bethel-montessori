<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Fee\RecordFeePaymentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    /**
     * Display a paginated listing of payments visible to the user.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Payment::class);

        $query = Payment::query()
            ->accessibleBy($request->user())
            ->with(['invoice', 'student', 'paymentMethod', 'bankAccount']);

        $user = $request->user();
        if ($user instanceof User && ! $user->hasAnyRole(['super_admin', 'school_admin', 'accountant'])) {
            if ($user->hasRole('student')) {
                $studentIds = Student::query()
                    ->where('user_id', $user->id)
                    ->pluck('id');
                $query->whereIn('student_id', $studentIds);
            } elseif ($user->hasRole('parent')) {
                $guardian = Guardian::query()->where('user_id', $user->id)->first();
                $studentIds = $guardian ? $guardian->students()->pluck('students.id') : collect();
                $query->whereIn('student_id', $studentIds);
            }
        }

        if ($request->filled('invoice_id')) {
            $query->where('invoice_id', $request->string('invoice_id'));
        }

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->string('student_id'));
        }

        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        return $this->successResponse(
            PaymentResource::collection($query->latest()->paginate($perPage)),
            'Payments retrieved successfully.',
        );
    }

    /**
     * Record a manual payment against an invoice.
     */
    public function store(StorePaymentRequest $request, RecordFeePaymentAction $action): JsonResponse
    {
        $invoice = Invoice::query()->findOrFail($request->string('invoice_id'));
        Gate::authorize('collect', $invoice);
        Gate::authorize('create', [Payment::class, $invoice->branch_id]);

        $payment = $action->execute($request->validated(), $request->user());

        return $this->successResponse(
            new PaymentResource($payment),
            'Payment recorded successfully.',
            201,
        );
    }

    /**
     * Display the specified payment.
     */
    public function show(Payment $payment): JsonResponse
    {
        Gate::authorize('view', $payment);

        return $this->successResponse(
            new PaymentResource($payment->load(['invoice', 'student', 'paymentMethod', 'bankAccount'])),
            'Payment retrieved successfully.',
        );
    }
}
