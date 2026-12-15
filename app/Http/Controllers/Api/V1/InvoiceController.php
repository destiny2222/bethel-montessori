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
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class InvoiceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Invoice::class);

        $query = Invoice::query()->with(['student', 'feeMaster.feeType', 'feeDiscount', 'payments']);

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

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->string('student_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return InvoiceResource::collection($query->latest()->paginate(25));
    }

    public function store(StoreInvoiceRequest $request, GenerateStudentInvoiceAction $action): JsonResponse
    {
        $branchId = (string) ($request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id));

        Gate::authorize('create', [Invoice::class, $branchId]);

        $invoice = $action->execute([
            ...$request->validated(),
            'branch_id' => $branchId,
        ], $request->user());

        return (new InvoiceResource($invoice->load(['student', 'feeMaster.feeType', 'feeDiscount'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Invoice $invoice): InvoiceResource
    {
        Gate::authorize('view', $invoice);

        return new InvoiceResource($invoice->load(['student', 'feeMaster.feeType', 'feeDiscount', 'payments']));
    }

    public function destroy(Invoice $invoice): JsonResponse
    {
        Gate::authorize('delete', $invoice);

        $invoice->delete();

        return response()->json(['message' => 'Invoice deleted successfully.']);
    }
}
