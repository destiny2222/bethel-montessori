<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\StoreBankAccountRequest;
use App\Http\Resources\BankAccountResource;
use App\Models\BankAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class BankAccountController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', BankAccount::class);

        $bankAccounts = BankAccount::query()->latest()->paginate(25);

        return BankAccountResource::collection($bankAccounts);
    }

    public function store(StoreBankAccountRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);
        Gate::authorize('create', [BankAccount::class, $branchId]);

        $bankAccount = BankAccount::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return (new BankAccountResource($bankAccount))
            ->response()
            ->setStatusCode(201);
    }

    public function show(BankAccount $bankAccount): BankAccountResource
    {
        Gate::authorize('view', $bankAccount);

        return new BankAccountResource($bankAccount);
    }

    public function update(StoreBankAccountRequest $request, BankAccount $bankAccount): BankAccountResource
    {
        Gate::authorize('update', $bankAccount);

        $bankAccount->update($request->validated());

        return new BankAccountResource($bankAccount->fresh());
    }

    public function destroy(BankAccount $bankAccount): JsonResponse
    {
        Gate::authorize('delete', $bankAccount);

        $bankAccount->delete();

        return response()->json(['message' => 'Bank account deleted successfully.']);
    }
}
