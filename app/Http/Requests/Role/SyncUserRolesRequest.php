<?php

namespace App\Http\Requests\Role;

use App\Enums\SystemRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncUserRolesRequest extends FormRequest
{
    /**
     * Only role managers who can access the target user's branch may change their roles.
     * Only super admins may grant or revoke the super_admin role.
     */
    public function authorize(): bool
    {
        $actor = $this->user();
        /** @var User|null $target */
        $target = $this->route('user');

        if (! $actor || ! $target || ! $actor->can('roles.manage')) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        $touchesSuperAdmin = $target->isSuperAdmin()
            || in_array(SystemRole::SuperAdmin->value, (array) $this->input('roles', []), true);

        if ($touchesSuperAdmin) {
            return false;
        }

        return $target->branch_id !== null && $actor->canAccessBranch($target->branch_id);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'roles' => ['present', 'array'],
            'roles.*' => [
                'string',
                'distinct',
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
        ];
    }
}
