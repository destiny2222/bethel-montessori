<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnrollmentStatus;
use App\Enums\Program;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\EnrollmentApplication;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentGatewayConfig;
use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class HomeController extends Controller
{
    public function home()
    {
        $branchId = session('admin_selected_branch_id');

        $totalBranches = Branch::query()->count();
        $activeBranches = Branch::query()->where('is_active', true)->count();

        $studentQuery = Student::withoutGlobalScopes()->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        $totalStudents = (clone $studentQuery)->count();
        $nurseryStudents = (clone $studentQuery)->where('program', Program::Nursery)->count();
        $primaryStudents = (clone $studentQuery)->where('program', Program::Primary)->count();
        $secondaryStudents = (clone $studentQuery)->where('program', Program::Secondary)->count();

        $totalStaff = Staff::withoutGlobalScopes()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->count();

        $totalGuardians = Guardian::withoutGlobalScopes()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->count();

        $totalUsers = User::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->count();

        $enrollmentQuery = EnrollmentApplication::withoutGlobalScopes()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $pendingEnrollments = (clone $enrollmentQuery)->where('status', EnrollmentStatus::Pending)->count();
        $paidEnrollments = (clone $enrollmentQuery)->where('payment_status', 'paid')->count();
        $acceptedEnrollments = (clone $enrollmentQuery)->where('status', EnrollmentStatus::Accepted)->count();

        $invoiceQuery = Invoice::withoutGlobalScopes()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $totalInvoiced = (float) ((clone $invoiceQuery)->sum('total_amount') ?? 0);
        $totalCollected = (float) ((clone $invoiceQuery)->sum('paid_amount') ?? 0);
        $totalOutstanding = (float) ((clone $invoiceQuery)->sum('balance_amount') ?? 0);

        $recentEnrollments = EnrollmentApplication::withoutGlobalScopes()
            ->with('branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest()
            ->limit(6)
            ->get();

        $recentPayments = Payment::withoutGlobalScopes()
            ->with(['branch', 'student', 'invoice'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest()
            ->limit(6)
            ->get();

        $recentAuditLogs = AuditLog::withoutGlobalScopes()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest('created_at')
            ->limit(6)
            ->get();

        $branchesSummary = Branch::query()
            ->withCount(['students', 'staff', 'users'])
            ->orderByDesc('is_main')
            ->get();

        $activeGateways = PaymentGatewayConfig::withoutGlobalScopes()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('is_enabled', true)
            ->get();

        return view('admin.index', [
            'total_branches' => $totalBranches,
            'active_branches' => $activeBranches,
            'total_students' => $totalStudents,
            'nursery_students' => $nurseryStudents,
            'primary_students' => $primaryStudents,
            'secondary_students' => $secondaryStudents,
            'total_staff' => $totalStaff,
            'total_guardians' => $totalGuardians,
            'total_users' => $totalUsers,
            'pending_enrollments' => $pendingEnrollments,
            'paid_enrollments' => $paidEnrollments,
            'accepted_enrollments' => $acceptedEnrollments,
            'total_invoiced' => $totalInvoiced,
            'total_collected' => $totalCollected,
            'total_outstanding' => $totalOutstanding,
            'recent_enrollments' => $recentEnrollments,
            'recent_payments' => $recentPayments,
            'recent_audit_logs' => $recentAuditLogs,
            'branches_summary' => $branchesSummary,
            'active_gateways' => $activeGateways,
        ]);
    }

    public function userManagement(Request $request)
    {
        $branchId = session('admin_selected_branch_id');
        $search = $request->input('search');
        $perPage = (int) $request->input('per_page', 15);
        $sort = in_array($request->input('sort'), ['name', 'email', 'created_at'], true)
            ? $request->input('sort')
            : 'created_at';
        $direction = strtolower((string) $request->input('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        $users = User::query()
            ->with(['roles', 'currentBranch', 'branches'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        $branches = Branch::query()->orderBy('name')->get();
        $roles = Role::query()->orderBy('name')->get();

        return view('admin.user_management', compact('users', 'branches', 'roles', 'sort', 'direction', 'perPage'));
    }

    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'branch_id' => ['required', 'uuid', 'exists:branches,id'],
            'role' => ['required', 'string', 'exists:roles,name'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'branch_id' => $validated['branch_id'],
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make($validated['password']),
        ]);

        $user->syncRoles([$validated['role']]);
        $user->branches()->sync([$validated['branch_id']]);

        return back()->with('success', "User {$user->name} created with role '{$validated['role']}'.");
    }

    public function showUser(string $id)
    {
        $user = User::query()->with(['roles', 'currentBranch', 'branches'])->findOrFail($id);
        $branches = Branch::query()->orderBy('name')->get();
        $roles = Role::query()->orderBy('name')->get();

        return view('admin.show_user', compact('user', 'branches', 'roles'));
    }

    public function editUser(string $id)
    {
        $user = User::query()->with(['roles', 'currentBranch', 'branches'])->findOrFail($id);
        $branches = Branch::query()->orderBy('name')->get();
        $roles = Role::query()->orderBy('name')->get();

        return view('admin.edit_user', compact('user', 'branches', 'roles'));
    }

    public function updateUser(Request $request, string $id)
    {
        $user = User::query()->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'branch_id' => ['nullable', 'uuid', 'exists:branches,id'],
            'role' => ['nullable', 'string', 'exists:roles,name'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? $user->phone,
            'branch_id' => $validated['branch_id'] ?? $user->branch_id,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $user->is_active,
        ]);

        if (! empty($validated['role'])) {
            $user->syncRoles([$validated['role']]);
        }

        if ($request->filled('branch_ids') && is_array($request->input('branch_ids'))) {
            $user->branches()->sync($request->input('branch_ids'));
        } elseif (! empty($validated['branch_id'])) {
            $user->branches()->syncWithoutDetaching([$validated['branch_id']]);
        }

        return back()->with('success', 'User updated successfully.');
    }

    public function deleteUser(string $id)
    {
        $user = User::query()->findOrFail($id);
        $user->delete();

        return redirect()->route('admin.user-management')->with('success', 'User deleted successfully.');
    }

    public function profile()
    {
        $admin = Auth::guard('admin')->user() ?? Admin::query()->first();

        return view('admin.profile', compact('admin'));
    }

    public function update(Request $request, $id)
    {
        try {
            $admin = Admin::findOrFail($id);
            $admin->update([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
            ]);

            return back()->with('success', 'Profile Updated Successfully');
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());

            return back()->with('error', 'Error! Profile Update Failed');
        }
    }

    public function validatepassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string'],
        ]);

        /** @var Admin|null $adminpassword */
        $adminpassword = Auth::guard('admin')->user() ?? Admin::query()->first();
        if ($adminpassword && Hash::check($request->current_password, $adminpassword->password)) {
            if ($request->new_password == $request->Confirm_password) {
                $adminpassword->update([
                    'password' => Hash::make($request->new_password),
                ]);

                return redirect(route('admin.profile-page'))->with('success', 'Password Change Successful');
            } else {
                return back()->with('error', 'Error! Password Mismatch');
            }
        } else {
            return back()->with('error', 'Error! The password does not match the current password?');
        }
    }
}
