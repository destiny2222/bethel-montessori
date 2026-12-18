<?php

use App\Http\Controllers\Api\V1\AcademicSessionController;
use App\Http\Controllers\Api\V1\AdmissionProgramController;
use App\Http\Controllers\Api\V1\AssignmentController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BankAccountController;
use App\Http\Controllers\Api\V1\BranchController;
use App\Http\Controllers\Api\V1\CertificateTemplateController;
use App\Http\Controllers\Api\V1\ClassModelController;
use App\Http\Controllers\Api\V1\ClassroomController;
use App\Http\Controllers\Api\V1\ClassRoutineController;
use App\Http\Controllers\Api\V1\EnrollmentApplicationController;
use App\Http\Controllers\Api\V1\ExamAttendanceController;
use App\Http\Controllers\Api\V1\ExamController;
use App\Http\Controllers\Api\V1\ExamScheduleController;
use App\Http\Controllers\Api\V1\ExamTypeController;
use App\Http\Controllers\Api\V1\FeeDiscountController;
use App\Http\Controllers\Api\V1\FeeGroupController;
use App\Http\Controllers\Api\V1\FeeMasterController;
use App\Http\Controllers\Api\V1\FeeTypeController;
use App\Http\Controllers\Api\V1\GradeScaleController;
use App\Http\Controllers\Api\V1\GuardianController;
use App\Http\Controllers\Api\V1\HolidayController;
use App\Http\Controllers\Api\V1\HomeworkController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\IssuedCertificateController;
use App\Http\Controllers\Api\V1\LessonController;
use App\Http\Controllers\Api\V1\LessonPlanController;
use App\Http\Controllers\Api\V1\MarkController;
use App\Http\Controllers\Api\V1\OnlineExamController;
use App\Http\Controllers\Api\V1\OnlinePaymentController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PaymentGatewayConfigController;
use App\Http\Controllers\Api\V1\PaymentMethodController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\QuestionController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SectionController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V1\StaffAttendanceController;
use App\Http\Controllers\Api\V1\StaffController;
use App\Http\Controllers\Api\V1\StudentAttendanceController;
use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Controllers\Api\V1\StudentIdCardController;
use App\Http\Controllers\Api\V1\StudyMaterialController;
use App\Http\Controllers\Api\V1\SubjectController;
use App\Http\Controllers\Api\V1\SyllabusController;
use App\Http\Controllers\Api\V1\TeacherSubjectController;
use App\Http\Controllers\Api\V1\TopicController;
use App\Http\Controllers\Api\V1\UserRoleController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Public Endpoints
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('auth.login');
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware('throttle:password-reset')
        ->name('auth.forgot-password');
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:password-reset')
        ->name('auth.reset-password');

    Route::get('/enrollments/config', [EnrollmentApplicationController::class, 'config'])
        ->name('enrollments.config');
    Route::get('/enrollments/programs', [EnrollmentApplicationController::class, 'programs'])
        ->name('enrollments.programs');

    Route::post('/enrollments', [EnrollmentApplicationController::class, 'store'])
        ->middleware('throttle:enrollment')
        ->name('enrollments.store');

    Route::get('/enrollments/status/{identifier}', [EnrollmentApplicationController::class, 'statusLookup'])
        ->where('identifier', '.*')
        ->name('enrollments.status-lookup');

    Route::post('/enrollments/{identifier}/pay', [EnrollmentApplicationController::class, 'initiatePayment'])
        ->where('identifier', '.*')
        ->name('enrollments.initiate-payment');

    Route::post('/enrollments/payments/{reference}/verify', [EnrollmentApplicationController::class, 'verifyPayment'])
        ->name('enrollments.verify-payment');

    Route::post('/webhooks/payments/{provider}', [OnlinePaymentController::class, 'webhook'])
        ->name('webhooks.payments');

    // Public Branches / Campuses
    Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
    Route::get('/branches/all', [BranchController::class, 'all'])->name('branches.all');
    Route::get('/branches/{branch}', [BranchController::class, 'show'])->name('branches.show');

    // Public Admission Programs
    Route::get('/programs', [AdmissionProgramController::class, 'index'])->name('programs.index');
    Route::get('/programs/{program}', [AdmissionProgramController::class, 'show'])->name('programs.show');

    // Temporary Signed Download Endpoints
    Route::get('/study-materials/{study_material}/download', [StudyMaterialController::class, 'download'])
        ->name('study-materials.download');

    // Protected Endpoints
    Route::middleware(['auth:sanctum', 'branch.context'])->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::post('/auth/switch-branch', [AuthController::class, 'switchBranch'])->name('auth.switch-branch');

        // Branches Management (Protected Mutation)
        Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
        Route::put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
        Route::patch('/branches/{branch}', [BranchController::class, 'update'])->name('branches.patch');
        Route::delete('/branches/{branch}', [BranchController::class, 'destroy'])->name('branches.destroy');

        // Admission Programs Management (Protected Mutation)
        Route::post('/programs', [AdmissionProgramController::class, 'store'])->name('programs.store');
        Route::put('/programs/{program}', [AdmissionProgramController::class, 'update'])->name('programs.update');
        Route::patch('/programs/{program}', [AdmissionProgramController::class, 'update'])->name('programs.patch');
        Route::delete('/programs/{program}', [AdmissionProgramController::class, 'destroy'])->name('programs.destroy');

        // Online Enrollments (Admin Review & Management)
        Route::put('/enrollments/config', [EnrollmentApplicationController::class, 'updateConfig'])->name('enrollments.config.update');
        Route::match(['put', 'post'], '/enrollments/programs', [EnrollmentApplicationController::class, 'updateConfig'])->name('enrollments.programs.update');
        Route::get('/enrollments', [EnrollmentApplicationController::class, 'index'])->name('enrollments.index');
        Route::get('/enrollments/{enrollment}', [EnrollmentApplicationController::class, 'show'])->name('enrollments.show');
        Route::post('/enrollments/{enrollment}/review', [EnrollmentApplicationController::class, 'review'])->name('enrollments.review');
        Route::delete('/enrollments/{enrollment}', [EnrollmentApplicationController::class, 'destroy'])->name('enrollments.destroy');

        // Students & Guardians
        Route::post('/students/{student}/classes', [StudentController::class, 'assignClass'])->name('students.assign-class');
        Route::post('/students/{student}/promote', [StudentController::class, 'promote'])->name('students.promote');
        Route::apiResource('students', StudentController::class);
        Route::apiResource('guardians', GuardianController::class);

        // Staff
        Route::apiResource('staff', StaffController::class);

        // Core Academic Structure
        Route::apiResource('academic-sessions', AcademicSessionController::class);
        Route::apiResource('school-classes', ClassModelController::class);
        Route::apiResource('sections', SectionController::class);
        Route::apiResource('subjects', SubjectController::class);
        Route::apiResource('classrooms', ClassroomController::class);
        Route::apiResource('class-routines', ClassRoutineController::class);
        Route::apiResource('teacher-subjects', TeacherSubjectController::class)->only(['index', 'store', 'destroy']);

        // Teaching & Learning
        Route::apiResource('lessons', LessonController::class);
        Route::apiResource('topics', TopicController::class);
        Route::apiResource('lesson-plans', LessonPlanController::class);
        Route::post('/homeworks/{homework}/submissions', [HomeworkController::class, 'submit'])->name('homeworks.submit');
        Route::post('/homeworks/{homework}/submissions/{submission}/evaluate', [HomeworkController::class, 'evaluate'])->name('homeworks.evaluate');
        Route::apiResource('homeworks', HomeworkController::class)->only(['index', 'store', 'show', 'destroy']);
        Route::apiResource('assignments', AssignmentController::class)->only(['index', 'store', 'show', 'destroy']);
        Route::apiResource('syllabi', SyllabusController::class)->only(['index', 'store', 'show', 'destroy']);
        Route::apiResource('study-materials', StudyMaterialController::class)->only(['index', 'store', 'show', 'destroy']);

        // Attendance (Daily & Subject-wise Student Attendance + Staff Attendance)
        Route::apiResource('student-attendances', StudentAttendanceController::class);
        Route::apiResource('staff-attendances', StaffAttendanceController::class);

        // Examinations & Online Exams
        Route::apiResource('grade-scales', GradeScaleController::class)->only(['index', 'store', 'destroy']);
        Route::apiResource('exam-types', ExamTypeController::class)->only(['index', 'store', 'destroy']);
        Route::apiResource('exams', ExamController::class);
        Route::apiResource('exam-schedules', ExamScheduleController::class)->only(['index', 'store', 'destroy']);
        Route::apiResource('exam-attendances', ExamAttendanceController::class)->only(['index', 'store', 'destroy']);
        Route::apiResource('marks', MarkController::class)->only(['index', 'store', 'update']);
        Route::apiResource('questions', QuestionController::class)->only(['index', 'store', 'show', 'destroy']);
        Route::post('/online-exams/{online_exam}/attempts', [OnlineExamController::class, 'submitAttempt'])->name('online-exams.submit-attempt');
        Route::apiResource('online-exams', OnlineExamController::class)->only(['index', 'store', 'show', 'destroy']);

        // Fees, Accounts & Online Payment Gateways (Paystack, Flutterwave, Korapay)
        Route::apiResource('fee-groups', FeeGroupController::class);
        Route::apiResource('fee-types', FeeTypeController::class);
        Route::apiResource('fee-masters', FeeMasterController::class);
        Route::apiResource('fee-discounts', FeeDiscountController::class);
        Route::apiResource('payment-methods', PaymentMethodController::class);
        Route::apiResource('bank-accounts', BankAccountController::class);
        Route::apiResource('invoices', InvoiceController::class)->only(['index', 'store', 'show', 'destroy']);
        Route::apiResource('payments', PaymentController::class)->only(['index', 'store', 'show']);

        Route::get('/payment-gateways', [PaymentGatewayConfigController::class, 'index'])->name('payment-gateways.index');
        Route::get('/payment-gateways/active', [PaymentGatewayConfigController::class, 'active'])->name('payment-gateways.active');
        Route::put('/payment-gateways', [PaymentGatewayConfigController::class, 'upsert'])->name('payment-gateways.upsert');

        Route::post('/online-payments/initialize', [OnlinePaymentController::class, 'initialize'])->name('online-payments.initialize');
        Route::post('/online-payments/{reference}/verify', [OnlinePaymentController::class, 'verify'])->name('online-payments.verify');

        // Certificates & Student ID Cards
        Route::apiResource('certificate-templates', CertificateTemplateController::class);
        Route::get('/issued-certificates/{issued_certificate}/pdf', [IssuedCertificateController::class, 'pdf'])->name('issued-certificates.pdf');
        Route::get('/student-id-cards/{student_id_card}/pdf', [StudentIdCardController::class, 'pdf'])->name('student-id-cards.pdf');
        Route::apiResource('issued-certificates', IssuedCertificateController::class)->only(['index', 'store', 'show', 'destroy']);
        Route::apiResource('student-id-cards', StudentIdCardController::class)->only(['index', 'store', 'show', 'destroy']);

        // Reports
        Route::get('/reports/students', [ReportController::class, 'students'])->name('reports.students');
        Route::get('/reports/attendance', [ReportController::class, 'attendance'])->name('reports.attendance');
        Route::get('/reports/exams', [ReportController::class, 'exams'])->name('reports.exams');
        Route::get('/reports/fees', [ReportController::class, 'fees'])->name('reports.fees');
        Route::get('/reports/logins', [ReportController::class, 'logins'])->name('reports.logins');

        // System Settings, Holidays & Audit Logs
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'upsert'])->name('settings.upsert');
        Route::apiResource('holidays', HolidayController::class);
        Route::apiResource('audit-logs', AuditLogController::class)->only(['index', 'show']);

        // Roles & Permissions
        Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
        Route::apiResource('roles', RoleController::class);
        Route::put('/users/{user}/roles', [UserRoleController::class, 'update'])->name('users.roles.update');
    });
});
