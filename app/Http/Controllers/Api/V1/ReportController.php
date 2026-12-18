<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Mark;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ReportController extends Controller
{
    /**
     * Ensure the user may view reports.
     */
    protected function authorizeReports(Request $request): void
    {
        $user = $request->user();
        if (! $user || (! $user->hasRole('super_admin') && ! $user->can('reports.view'))) {
            throw new AccessDeniedHttpException('You do not have permission to view reports.');
        }
    }

    /**
     * Summarize students in the user's accessible branches.
     */
    public function students(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        $studentQuery = Student::query()->accessibleBy($request->user());

        $totalStudents = (clone $studentQuery)->count();
        $activeStudents = (clone $studentQuery)->where('status', 'active')->count();
        $byProgram = (clone $studentQuery)
            ->selectRaw('program, count(*) as total')
            ->groupBy('program')
            ->pluck('total', 'program');
        $byGender = (clone $studentQuery)
            ->selectRaw('gender, count(*) as total')
            ->groupBy('gender')
            ->pluck('total', 'gender');

        return $this->successResponse([
            'total_students' => $totalStudents,
            'active_students' => $activeStudents,
            'by_program' => $byProgram,
            'by_gender' => $byGender,
        ], 'Student report retrieved successfully.');
    }

    /**
     * Summarize student attendance in the user's accessible branches.
     */
    public function attendance(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        $query = StudentAttendance::query()->accessibleBy($request->user());

        if ($request->filled('start_date')) {
            $query->whereDate('attendance_date', '>=', (string) $request->string('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('attendance_date', '<=', (string) $request->string('end_date'));
        }

        if ($request->filled('class_model_id')) {
            $query->where('class_model_id', (string) $request->string('class_model_id'));
        }

        $summary = $query
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return $this->successResponse([
            'total_records' => $summary->sum(),
            'by_status' => $summary,
        ], 'Attendance report retrieved successfully.');
    }

    /**
     * Summarize exam marks in the user's accessible branches.
     */
    public function exams(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        $query = Mark::query()->accessibleBy($request->user());

        if ($request->filled('exam_id')) {
            $query->where('exam_id', (string) $request->string('exam_id'));
        }

        if ($request->filled('class_model_id')) {
            $query->where('class_model_id', (string) $request->string('class_model_id'));
        }

        $totalMarks = (clone $query)->count();
        $averageScore = round((float) ((clone $query)->avg('total_score') ?? 0), 2);
        $byGrade = (clone $query)
            ->selectRaw('grade, count(*) as total')
            ->groupBy('grade')
            ->pluck('total', 'grade');

        return $this->successResponse([
            'total_entries' => $totalMarks,
            'average_total_score' => $averageScore,
            'by_grade' => $byGrade,
        ], 'Exam report retrieved successfully.');
    }

    /**
     * Summarize invoices and payments in the user's accessible branches.
     */
    public function fees(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        $invoiceQuery = Invoice::query()->accessibleBy($request->user());
        $paymentQuery = Payment::query()->accessibleBy($request->user());

        if ($request->filled('academic_session_id')) {
            $academicSessionId = (string) $request->string('academic_session_id');

            $invoiceQuery->where('academic_session_id', $academicSessionId);
            $paymentQuery->whereHas('invoice', fn ($invoice) => $invoice->where('academic_session_id', $academicSessionId));
        }

        $totalInvoiced = round((float) ((clone $invoiceQuery)->sum('total_amount') ?? 0), 2);
        $totalPaid = round((float) ((clone $invoiceQuery)->sum('paid_amount') ?? 0), 2);
        $totalOutstanding = round((float) ((clone $invoiceQuery)->sum('balance_amount') ?? 0), 2);
        $paymentsCount = $paymentQuery->count();

        $byStatus = (clone $invoiceQuery)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return $this->successResponse([
            'total_invoiced' => number_format($totalInvoiced, 2, '.', ''),
            'total_collected' => number_format($totalPaid, 2, '.', ''),
            'total_outstanding' => number_format($totalOutstanding, 2, '.', ''),
            'payments_count' => $paymentsCount,
            'invoices_by_status' => $byStatus,
        ], 'Fee report retrieved successfully.');
    }

    /**
     * Summarize successful logins in the user's accessible branches over a date range
     * (defaults to the last 30 days).
     */
    public function logins(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $request->filled('from') ? Carbon::parse($request->string('from')->toString())->startOfDay() : now()->subDays(30)->startOfDay();
        $to = $request->filled('to') ? Carbon::parse($request->string('to')->toString())->endOfDay() : now()->endOfDay();

        $loginQuery = AuditLog::query()
            ->accessibleBy($request->user())
            ->where('action', 'auth.login')
            ->whereBetween('created_at', [$from, $to]);

        $byDay = (clone $loginQuery)
            ->selectRaw('DATE(created_at) as day, count(*) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day');

        $recentLogins = (clone $loginQuery)->latest('created_at')->limit(50)->get();
        $actorNames = $this->resolveActorNames($recentLogins);

        return $this->successResponse([
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'total_logins' => (clone $loginQuery)->count(),
            'unique_users' => (clone $loginQuery)->distinct()->count('actor_id'),
            'by_day' => $byDay,
            'recent_logins' => $recentLogins->map(fn (AuditLog $log): array => [
                'actor_id' => $log->actor_id,
                'actor_type' => $log->actor_type === Admin::class ? 'admin' : 'user',
                'actor_name' => $actorNames[$log->actor_type][$log->actor_id] ?? null,
                'branch_id' => $log->branch_id,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'logged_in_at' => $log->created_at?->toISOString(),
            ])->values(),
        ], 'Login report retrieved successfully.');
    }

    /**
     * Look up display names for the actors of the given audit logs.
     *
     * @param  iterable<int, AuditLog>  $logs
     * @return array<string, array<string, string>>
     */
    protected function resolveActorNames(iterable $logs): array
    {
        $idsByType = collect($logs)->groupBy('actor_type')->map(fn ($group) => $group->pluck('actor_id')->unique()->all());

        return [
            User::class => User::query()->whereKey($idsByType->get(User::class, []))->pluck('name', 'id')->all(),
            Admin::class => Admin::query()->whereKey($idsByType->get(Admin::class, []))->pluck('name', 'id')->all(),
        ];
    }
}
