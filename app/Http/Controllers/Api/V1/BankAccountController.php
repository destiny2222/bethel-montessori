<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\StoreBankAccountRequest;
use App\Http\Resources\BankAccountResource;
use App\Models\BankAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BankAccountController extends Controller
{
    /**
     * Display a paginated listing of bank accounts in the user's accessible branches.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', BankAccount::class);

        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        $bankAccounts = BankAccount::query()
            ->accessibleBy($request->user())
            ->latest()
            ->paginate($perPage);

        return $this->successResponse(
            BankAccountResource::collection($bankAccounts),
            'Bank accounts retrieved successfully.',
        );
    }

    /**
     * Store a newly created bank account.
     */
    public function store(StoreBankAccountRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);
        Gate::authorize('create', [BankAccount::class, $branchId]);

        $bankAccount = BankAccount::query()->create([
            ...$request->validated(),
            'branch_id' => $branchId,
        ]);

        return $this->successResponse(
            new BankAccountResource($bankAccount),
            'Bank account created successfully.',
            201,
        );
    }

    /**
     * Display the specified bank account.
     */
    public function show(BankAccount $bankAccount): JsonResponse
    {
        Gate::authorize('view', $bankAccount);

        return $this->successResponse(
            new BankAccountResource($bankAccount),
            'Bank account retrieved successfully.',
        );
    }

    /**
     * Update the specified bank account.
     */
    public function update(StoreBankAccountRequest $request, BankAccount $bankAccount): JsonResponse
    {
        Gate::authorize('update', $bankAccount);

        $bankAccount->update($request->validated());

        return $this->successResponse(
            new BankAccountResource($bankAccount->fresh()),
            'Bank account updated successfully.',
        );
    }

    /**
     * Remove the specified bank account.
     */
    public function destroy(BankAccount $bankAccount): JsonResponse
    {
        Gate::authorize('delete', $bankAccount);

        $bankAccount->delete();

        return $this->successResponse(null, 'Bank account deleted successfully.');
    }
}
