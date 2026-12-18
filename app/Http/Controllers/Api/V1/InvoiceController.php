<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Fee\GenerateStudentInvoiceAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Fee\StoreInvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InvoiceController extends Controller
{
    /**
     * Display a paginated listing of invoices visible to the user.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Invoice::class);

        $query = Invoice::query()
            ->accessibleBy($request->user())
            ->with(['student', 'feeMaster.feeType', 'feeDiscount', 'payments']);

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

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->string('student_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        return $this->successResponse(
            InvoiceResource::collection($query->latest()->paginate($perPage)),
            'Invoices retrieved successfully.',
        );
    }

    /**
     * Generate a new invoice for a student.
     */
    public function store(StoreInvoiceRequest $request, GenerateStudentInvoiceAction $action): JsonResponse
    {
        $branchId = (string) ($request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id));

        Gate::authorize('create', [Invoice::class, $branchId]);

        $invoice = $action->execute([
            ...$request->validated(),
            'branch_id' => $branchId,
        ], $request->user());

        return $this->successResponse(
            new InvoiceResource($invoice->load(['student', 'feeMaster.feeType', 'feeDiscount'])),
            'Invoice created successfully.',
            201,
        );
    }

    /**
     * Display the specified invoice.
     */
    public function show(Invoice $invoice): JsonResponse
    {
        Gate::authorize('view', $invoice);

        return $this->successResponse(
            new InvoiceResource($invoice->load(['student', 'feeMaster.feeType', 'feeDiscount', 'payments'])),
            'Invoice retrieved successfully.',
        );
    }

    /**
     * Remove the specified invoice.
     */
    public function destroy(Invoice $invoice): JsonResponse
    {
        Gate::authorize('delete', $invoice);

        $invoice->delete();

        return $this->successResponse(null, 'Invoice deleted successfully.');
    }
}
