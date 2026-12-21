<?php

declare(strict_types=1);

namespace App\Http\Requests\Identity;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncUserRolesRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'roles' => ['present', 'array', 'list'],
            'roles.*' => ['bail', 'required', 'uuid', 'distinct', Rule::exists(Role::class, 'id')->where('guard_name', 'web')],
        ];
    }

    /** @return list<string> */
    public function roleIds(): array
    {
        /** @var list<string> $ids */
        $ids = $this->safe()->array('roles');

        return $ids;
    }
}
