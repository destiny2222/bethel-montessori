<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Mark;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentAttendance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ReportController extends Controller
{
    protected function authorizeReports(Request $request): void
    {
        $user = $request->user();
        if (! $user || (! $user->hasRole('super_admin') && ! $user->can('reports.view'))) {
            throw new AccessDeniedHttpException('You do not have permission to view reports.');
        }
    }

    public function students(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        $totalStudents = Student::query()->count();
        $activeStudents = Student::query()->where('status', 'active')->count();
        $byProgram = Student::query()
            ->selectRaw('program, count(*) as total')
            ->groupBy('program')
            ->pluck('total', 'program');
        $byGender = Student::query()
            ->selectRaw('gender, count(*) as total')
            ->groupBy('gender')
            ->pluck('total', 'gender');

        return response()->json([
            'data' => [
                'total_students' => $totalStudents,
                'active_students' => $activeStudents,
                'by_program' => $byProgram,
                'by_gender' => $byGender,
            ],
        ]);
    }

    public function attendance(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        $query = StudentAttendance::query();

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

        return response()->json([
            'data' => [
                'total_records' => $summary->sum(),
                'by_status' => $summary,
            ],
        ]);
    }

    public function exams(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        $query = Mark::query();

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

        return response()->json([
            'data' => [
                'total_entries' => $totalMarks,
                'average_total_score' => $averageScore,
                'by_grade' => $byGrade,
            ],
        ]);
    }

    public function fees(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        $invoiceQuery = Invoice::query();
        $paymentQuery = Payment::query();

        if ($request->filled('academic_session_id')) {
            $invoiceQuery->where('academic_session_id', (string) $request->string('academic_session_id'));
        }

        $totalInvoiced = round((float) ((clone $invoiceQuery)->sum('total_amount') ?? 0), 2);
        $totalPaid = round((float) ((clone $invoiceQuery)->sum('paid_amount') ?? 0), 2);
        $totalOutstanding = round((float) ((clone $invoiceQuery)->sum('balance_amount') ?? 0), 2);
        $paymentsCount = $paymentQuery->count();

        $byStatus = (clone $invoiceQuery)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'data' => [
                'total_invoiced' => number_format($totalInvoiced, 2, '.', ''),
                'total_collected' => number_format($totalPaid, 2, '.', ''),
                'total_outstanding' => number_format($totalOutstanding, 2, '.', ''),
                'payments_count' => $paymentsCount,
                'invoices_by_status' => $byStatus,
            ],
        ]);
    }
}
