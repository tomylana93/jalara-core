<?php

declare(strict_types=1);

namespace App\Http\Requests\Identity;

use App\Concerns\PasswordValidationRules;

final class StoreUserRequest extends SyncUserRolesRequest
{
    use PasswordValidationRules;

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => $this->passwordRules(),
        ];
    }
}
