<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\StorePaymentMethodRequest;
use App\Http\Resources\PaymentMethodResource;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PaymentMethodController extends Controller
{
    /**
     * Display a paginated listing of payment methods in the user's accessible branches.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', PaymentMethod::class);

        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        $paymentMethods = PaymentMethod::query()
            ->accessibleBy($request->user())
            ->latest()
            ->paginate($perPage);

        return $this->successResponse(
            PaymentMethodResource::collection($paymentMethods),
            'Payment methods retrieved successfully.',
        );
    }

    /**
     * Store a newly created payment method.
     */
    public function store(StorePaymentMethodRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);
        Gate::authorize('create', [PaymentMethod::class, $branchId]);

        $paymentMethod = PaymentMethod::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return $this->successResponse(
            new PaymentMethodResource($paymentMethod),
            'Payment method created successfully.',
            201,
        );
    }

    /**
     * Display the specified payment method.
     */
    public function show(PaymentMethod $paymentMethod): JsonResponse
    {
        Gate::authorize('view', $paymentMethod);

        return $this->successResponse(
            new PaymentMethodResource($paymentMethod),
            'Payment method retrieved successfully.',
        );
    }

    /**
     * Update the specified payment method.
     */
    public function update(StorePaymentMethodRequest $request, PaymentMethod $paymentMethod): JsonResponse
    {
        Gate::authorize('update', $paymentMethod);

        $paymentMethod->update($request->validated());

        return $this->successResponse(
            new PaymentMethodResource($paymentMethod->fresh()),
            'Payment method updated successfully.',
        );
    }

    /**
     * Remove the specified payment method.
     */
    public function destroy(PaymentMethod $paymentMethod): JsonResponse
    {
        Gate::authorize('delete', $paymentMethod);

        $paymentMethod->delete();

        return $this->successResponse(null, 'Payment method deleted successfully.');
    }
}
