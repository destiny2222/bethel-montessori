<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\StorePaymentMethodRequest;
use App\Http\Resources\PaymentMethodResource;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PaymentMethodController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PaymentMethod::class);

        $paymentMethods = PaymentMethod::query()->latest()->paginate(25);

        return PaymentMethodResource::collection($paymentMethods);
    }

    public function store(StorePaymentMethodRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);
        Gate::authorize('create', [PaymentMethod::class, $branchId]);

        $paymentMethod = PaymentMethod::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return (new PaymentMethodResource($paymentMethod))
            ->response()
            ->setStatusCode(201);
    }

    public function show(PaymentMethod $paymentMethod): PaymentMethodResource
    {
        Gate::authorize('view', $paymentMethod);

        return new PaymentMethodResource($paymentMethod);
    }

    public function update(StorePaymentMethodRequest $request, PaymentMethod $paymentMethod): PaymentMethodResource
    {
        Gate::authorize('update', $paymentMethod);

        $paymentMethod->update($request->validated());

        return new PaymentMethodResource($paymentMethod->fresh());
    }

    public function destroy(PaymentMethod $paymentMethod): JsonResponse
    {
        Gate::authorize('delete', $paymentMethod);

        $paymentMethod->delete();

        return response()->json(['message' => 'Payment method deleted successfully.']);
    }
}
