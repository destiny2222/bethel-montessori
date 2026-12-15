<?php

use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\SuperAdminDashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {

    Route::controller(LoginController::class)->group(function () {
        Route::get('login-form', 'showLoginForm')->name('login-Form');
        Route::get('login', 'showLoginForm')->name('login');
        Route::post('login', 'login')->name('post-login');
        Route::match(['get', 'post'], 'logout', 'logout')->name('logout');
    });

    Route::middleware(['auth:admin'])->group(function () {
        // Dashboard & Branch Context Switcher
        Route::get('/dashboard', [HomeController::class, 'home'])->name('home');
        Route::get('/overview', [HomeController::class, 'home'])->name('dashboard');
        Route::post('/switch-branch', [SuperAdminDashboardController::class, 'switchBranch'])->name('switch-branch');

        // Admin Profile
        Route::get('/profile', [HomeController::class, 'profile'])->name('profile-page');
        Route::put('/profile_update/{id}', [HomeController::class, 'update'])->name('update-profile-page');
        Route::put('change-password', [HomeController::class, 'validatepassword'])->name('change-password-page');

        // User & Role Management
        Route::get('/users', [HomeController::class, 'userManagement'])->name('user-management');
        Route::post('/users', [HomeController::class, 'storeUser'])->name('users.store');
        Route::get('/users/{id}/show', [HomeController::class, 'showUser'])->name('users.show');
        Route::get('/users/{id}/edit', [HomeController::class, 'editUser'])->name('users.edit');
        Route::put('/users/{id}/update', [HomeController::class, 'updateUser'])->name('users.update');
        Route::delete('/users/{id}/delete', [HomeController::class, 'deleteUser'])->name('users.delete');

        // 1. Branches / Campuses
        Route::get('/branches', [SuperAdminDashboardController::class, 'branches'])->name('branches.index');
        Route::post('/branches', [SuperAdminDashboardController::class, 'storeBranch'])->name('branches.store');
        Route::put('/branches/{branch}', [SuperAdminDashboardController::class, 'updateBranch'])->name('branches.update');
        Route::delete('/branches/{branch}', [SuperAdminDashboardController::class, 'deleteBranch'])->name('branches.delete');

        // 2. Admission Programs (CRUD)
        Route::get('/programs', [SuperAdminDashboardController::class, 'programs'])->name('programs.index');
        Route::post('/programs', [SuperAdminDashboardController::class, 'storeProgram'])->name('programs.store');
        Route::put('/programs/{program}', [SuperAdminDashboardController::class, 'updateProgram'])->name('programs.update');
        Route::delete('/programs/{program}', [SuperAdminDashboardController::class, 'deleteProgram'])->name('programs.delete');

        // 3. Online Enrollments
        Route::get('/enrollments', [SuperAdminDashboardController::class, 'enrollments'])->name('enrollments.index');
        Route::post('/enrollments/{id}/review', [SuperAdminDashboardController::class, 'reviewEnrollment'])->name('enrollments.review');

        // 3. Students, Guardians & Staff
        Route::get('/students', [SuperAdminDashboardController::class, 'students'])->name('students.index');
        Route::post('/students', [SuperAdminDashboardController::class, 'storeStudent'])->name('students.store');
        Route::post('/students/{id}/assign-class', [SuperAdminDashboardController::class, 'assignStudentClass'])->name('students.assign-class');
        Route::get('/guardians', [SuperAdminDashboardController::class, 'guardians'])->name('guardians.index');
        Route::get('/staff', [SuperAdminDashboardController::class, 'staff'])->name('staff.index');
        Route::post('/staff', [SuperAdminDashboardController::class, 'storeStaff'])->name('staff.store');

        // 4. Academic Structure (Sessions, Classes, Sections, Subjects, Classrooms)
        Route::get('/academics', [SuperAdminDashboardController::class, 'academics'])->name('academics.index');
        Route::post('/academics/sessions', [SuperAdminDashboardController::class, 'storeAcademicSession'])->name('academics.sessions.store');
        Route::post('/academics/classes', [SuperAdminDashboardController::class, 'storeSchoolClass'])->name('academics.classes.store');
        Route::post('/academics/sections', [SuperAdminDashboardController::class, 'storeSection'])->name('academics.sections.store');
        Route::post('/academics/subjects', [SuperAdminDashboardController::class, 'storeSubject'])->name('academics.subjects.store');
        Route::post('/academics/classrooms', [SuperAdminDashboardController::class, 'storeClassroom'])->name('academics.classrooms.store');

        // 5. Attendance & Examinations
        Route::get('/attendance', [SuperAdminDashboardController::class, 'attendance'])->name('attendance.index');
        Route::get('/examinations', [SuperAdminDashboardController::class, 'examinations'])->name('examinations.index');
        Route::post('/examinations/exams', [SuperAdminDashboardController::class, 'storeExam'])->name('examinations.exams.store');

        // 6. Fees, Invoices, Manual Payments & Online Payment Gateways (Paystack, Flutterwave, Korapay)
        Route::get('/fees', [SuperAdminDashboardController::class, 'fees'])->name('fees.index');
        Route::post('/fees/invoices', [SuperAdminDashboardController::class, 'storeInvoice'])->name('fees.invoices.store');
        Route::post('/fees/payments', [SuperAdminDashboardController::class, 'storeManualPayment'])->name('fees.payments.store');
        Route::get('/payment-gateways', [SuperAdminDashboardController::class, 'paymentGateways'])->name('payment-gateways.index');
        Route::post('/payment-gateways', [SuperAdminDashboardController::class, 'updatePaymentGateway'])->name('payment-gateways.update');

        // 7. Certificates, ID Cards, System Settings, Holidays & Audit Logs
        Route::get('/certificates', [SuperAdminDashboardController::class, 'certificates'])->name('certificates.index');
        Route::post('/certificates/issue', [SuperAdminDashboardController::class, 'storeCertificate'])->name('certificates.store');
        Route::post('/certificates/id-cards', [SuperAdminDashboardController::class, 'storeIdCard'])->name('certificates.id-cards.store');

        Route::get('/settings', [SuperAdminDashboardController::class, 'settings'])->name('settings.index');
        Route::post('/settings', [SuperAdminDashboardController::class, 'updateSettings'])->name('settings.update');
        Route::post('/settings/holidays', [SuperAdminDashboardController::class, 'storeHoliday'])->name('settings.holidays.store');

        Route::get('/audit-logs', [SuperAdminDashboardController::class, 'auditLogs'])->name('audit-logs.index');
    });
});
