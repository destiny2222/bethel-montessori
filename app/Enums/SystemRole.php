<?php

namespace App\Enums;

/**
 * Roles seeded by the system. They cannot be renamed or deleted through the API.
 */
enum SystemRole: string
{
    case SuperAdmin = 'super_admin';
    case SchoolAdmin = 'school_admin';
    case Teacher = 'teacher';
    case Accountant = 'accountant';
    case Parent = 'parent';
    case Student = 'student';

    /**
     * Determine whether the given role name belongs to a system role.
     */
    public static function isSystemRole(string $roleName): bool
    {
        return self::tryFrom($roleName) !== null;
    }
}
