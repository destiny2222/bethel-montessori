<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Branches
            'branches.view',
            'branches.create',
            'branches.update',
            'branches.delete',

            // Enrollment
            'enrollment.view',
            'enrollment.review',
            'enrollment.delete',

            // Academic Structure
            'academics.view',
            'academics.create',
            'academics.update',
            'academics.delete',
            'academics.manage',

            // Students
            'students.view',
            'students.create',
            'students.update',
            'students.delete',
            'students.promote',

            // Staff & Guardians
            'staff.view',
            'staff.create',
            'staff.update',
            'staff.delete',
            'staff.manage',
            'guardians.view',
            'guardians.create',
            'guardians.update',
            'guardians.delete',
            'guardians.manage',

            // Teaching & Learning
            'teaching.view',
            'teaching.create',
            'teaching.update',
            'teaching.delete',
            'teaching.manage',

            // Attendance
            'attendance.view',
            'attendance.create',
            'attendance.update',
            'attendance.delete',
            'attendance.mark',

            // Examinations
            'exams.view',
            'exams.create',
            'exams.update',
            'exams.delete',
            'exams.manage',
            'marks.view',
            'marks.enter',
            'marks.update',
            'online_exams.take',

            // Fees & Accounts
            'fees.view',
            'fees.create',
            'fees.update',
            'fees.delete',
            'fees.manage',
            'fees.collect',

            // Certificates & ID Cards
            'certificates.view',
            'certificates.generate',

            // Reports & Settings
            'reports.view',
            'settings.manage',
            'roles.manage',
        ];

        foreach ($permissions as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $rolePermissions = [
            'super_admin' => $permissions,
            'school_admin' => [
                'branches.view',
                'branches.update',
                'enrollment.view',
                'enrollment.review',
                'enrollment.delete',
                'academics.view',
                'academics.create',
                'academics.update',
                'academics.delete',
                'academics.manage',
                'students.view',
                'students.create',
                'students.update',
                'students.delete',
                'students.promote',
                'staff.view',
                'staff.create',
                'staff.update',
                'staff.delete',
                'staff.manage',
                'guardians.view',
                'guardians.create',
                'guardians.update',
                'guardians.delete',
                'guardians.manage',
                'teaching.view',
                'teaching.create',
                'teaching.update',
                'teaching.delete',
                'teaching.manage',
                'attendance.view',
                'attendance.create',
                'attendance.update',
                'attendance.delete',
                'attendance.mark',
                'exams.view',
                'exams.create',
                'exams.update',
                'exams.delete',
                'exams.manage',
                'marks.view',
                'marks.enter',
                'marks.update',
                'fees.view',
                'fees.create',
                'fees.update',
                'fees.delete',
                'fees.manage',
                'fees.collect',
                'certificates.view',
                'certificates.generate',
                'reports.view',
                'settings.manage',
            ],
            'teacher' => [
                'branches.view',
                'academics.view',
                'students.view',
                'teaching.view',
                'teaching.create',
                'teaching.update',
                'teaching.delete',
                'teaching.manage',
                'attendance.view',
                'attendance.create',
                'attendance.update',
                'attendance.mark',
                'exams.view',
                'marks.view',
                'marks.enter',
                'marks.update',
                'reports.view',
            ],
            'accountant' => [
                'branches.view',
                'students.view',
                'fees.view',
                'fees.create',
                'fees.update',
                'fees.manage',
                'fees.collect',
                'reports.view',
            ],
            'parent' => [
                'branches.view',
                'academics.view',
                'students.view',
                'teaching.view',
                'attendance.view',
                'exams.view',
                'marks.view',
                'fees.view',
            ],
            'student' => [
                'branches.view',
                'academics.view',
                'teaching.view',
                'attendance.view',
                'exams.view',
                'marks.view',
                'online_exams.take',
                'fees.view',
            ],
        ];

        foreach ($rolePermissions as $roleName => $assignedPermissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($assignedPermissions);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
