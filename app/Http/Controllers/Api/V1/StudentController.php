<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Enrollment\ReviewEnrollmentApplicationAction;
use App\Actions\Student\EnrollAndPromoteStudentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\AssignStudentClassRequest;
use App\Http\Requests\Student\PromoteStudentRequest;
use App\Http\Requests\Student\StoreStudentRequest;
use App\Http\Requests\Student\UpdateStudentRequest;
use App\Http\Resources\StudentClassResource;
use App\Http\Resources\StudentResource;
use App\Models\Admin;
use App\Models\Branch;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StudentController extends Controller
{
    /**
     * Display a paginated listing of students scoped to the user's branch.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Student::class);

        /** @var User|Admin $user */
        $user = $request->user();

        $query = Student::query()->with(['branch', 'guardians'])->forBranch();

        if (! $user->isSuperAdmin() && ! app()->bound('current_branch_id')) {
            $accessibleBranchIds = $user->accessibleBranches()->pluck('id');
            if ($user->branch_id) {
                $accessibleBranchIds = $accessibleBranchIds->push($user->branch_id)->unique();
            }
            $query->whereIn('branch_id', $accessibleBranchIds);
        }

        if ($user instanceof User && $user->hasRole('parent') && ! $user->hasAnyRole(['super_admin', 'school_admin', 'teacher', 'accountant'])) {
            $query->whereHas('guardians', fn ($q) => $q->where('guardians.user_id', $user->id));
        }

        if ($request->filled('program')) {
            $query->where('program', $request->string('program')->toString());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('surname', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('admission_number', 'like', "%{$search}%");
            });
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $students = $query->latest()->paginate($perPage);

        return $this->successResponse(
            StudentResource::collection($students),
            'Students retrieved successfully.',
        );
    }

    /**
     * Store a newly created student directly.
     */
    public function store(
        StoreStudentRequest $request,
        ReviewEnrollmentApplicationAction $enrollmentAction,
    ): JsonResponse {
        $validated = $request->validated();

        $branchId = $validated['branch_id']
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);

        $branch = Branch::query()->findOrFail($branchId);

        if (empty($validated['admission_number'])) {
            $validated['admission_number'] = $enrollmentAction->generateAdmissionNumber($branch);
        }

        if ($request->hasFile('profile_picture')) {
            $validated['profile_picture'] = $request->file('profile_picture')->store('student-passports', 'public');
        }

        $validated['branch_id'] = $branch->id;
        $validated['admitted_at'] ??= now()->toDateString();

        $student = Student::query()->create($validated);
        $student->load(['branch', 'guardians']);

        return $this->successResponse(
            new StudentResource($student),
            'Student created successfully.',
            201,
        );
    }

    /**
     * Display the specified student.
     */
    public function show(Student $student): JsonResponse
    {
        Gate::authorize('view', $student);

        $student->load(['branch', 'guardians', 'studentClasses.classModel', 'studentClasses.section', 'studentClasses.academicSession']);

        return $this->successResponse(
            new StudentResource($student),
            'Student retrieved successfully.',
        );
    }

    /**
     * Assign a student to a class (supports multi-class enrollment).
     */
    public function assignClass(
        AssignStudentClassRequest $request,
        Student $student,
        EnrollAndPromoteStudentAction $action,
    ): JsonResponse {
        $studentClass = $action->assignToClass(
            $student,
            $request->string('academic_session_id')->toString(),
            $request->string('class_model_id')->toString(),
            $request->input('section_id'),
            $request->input('roll_number'),
            $request->boolean('is_current', true),
        );

        return $this->successResponse(
            new StudentClassResource($studentClass),
            'Student assigned to class successfully.',
            201,
        );
    }

    /**
     * Promote a student to a target academic session, class, and section.
     */
    public function promote(
        PromoteStudentRequest $request,
        Student $student,
        EnrollAndPromoteStudentAction $action,
    ): JsonResponse {
        $studentClass = $action->promote(
            $student,
            $request->string('target_academic_session_id')->toString(),
            $request->string('target_class_model_id')->toString(),
            $request->input('target_section_id'),
            $request->input('roll_number'),
        );

        return $this->successResponse(
            new StudentClassResource($studentClass),
            'Student promoted successfully.',
        );
    }

    /**
     * Update the specified student.
     */
    public function update(UpdateStudentRequest $request, Student $student): JsonResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('profile_picture')) {
            $validated['profile_picture'] = $request->file('profile_picture')->store('student-passports', 'public');
        }

        $student->update($validated);

        return $this->successResponse(
            new StudentResource($student->refresh()->load(['branch', 'guardians'])),
            'Student updated successfully.',
        );
    }

    /**
     * Soft-delete the specified student.
     */
    public function destroy(Student $student): JsonResponse
    {
        Gate::authorize('delete', $student);

        $student->delete();

        return $this->successResponse(null, 'Student deleted successfully.');
    }
}
