<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    /**
     * Protected system roles that cannot be deleted or renamed.
     */
    public const PROTECTED_ROLES = [
        'Super Administrator',
        'super_admin',
        'Department HOD',
        'department_hod',
        'IT Support Technician',
        'it_technician',
        'Department Employee / Complainant',
        'employee',
    ];

    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('view_any_role');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->isSuperAdmin() || $user->can('view_role');
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('create_role');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->isSuperAdmin() || $user->can('edit_role');
    }

    public function delete(User $user, Role $role): bool
    {
        if (in_array($role->name, self::PROTECTED_ROLES, true)) {
            return false;
        }

        return $user->isSuperAdmin() || $user->can('delete_role');
    }
}
