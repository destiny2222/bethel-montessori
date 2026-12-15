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
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Payment::class);

        $query = Payment::query()->with(['invoice', 'student', 'paymentMethod', 'bankAccount']);

        $user = $request->user();
        if ($user instanceof User && ! $user->hasAnyRole(['super_admin', 'school_admin', 'accountant'])) {
            if ($user->hasRole('student')) {
                $studentIds = Student::withoutGlobalScopes()
                    ->where('user_id', $user->id)
                    ->pluck('id');
                $query->whereIn('student_id', $studentIds);
            } elseif ($user->hasRole('parent')) {
                $guardian = Guardian::withoutGlobalScopes()->where('user_id', $user->id)->first();
                $studentIds = $guardian ? $guardian->students()->withoutGlobalScopes()->pluck('students.id') : collect();
                $query->whereIn('student_id', $studentIds);
            }
        }

        if ($request->filled('invoice_id')) {
            $query->where('invoice_id', $request->string('invoice_id'));
        }

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->string('student_id'));
        }

        return PaymentResource::collection($query->latest()->paginate(25));
    }

    public function store(StorePaymentRequest $request, RecordFeePaymentAction $action): JsonResponse
    {
        $invoice = Invoice::withoutGlobalScopes()->findOrFail($request->string('invoice_id'));
        Gate::authorize('collect', $invoice);
        Gate::authorize('create', [Payment::class, $invoice->branch_id]);

        $payment = $action->execute($request->validated(), $request->user());

        return (new PaymentResource($payment))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Payment $payment): PaymentResource
    {
        Gate::authorize('view', $payment);

        return new PaymentResource($payment->load(['invoice', 'student', 'paymentMethod', 'bankAccount']));
    }
}
