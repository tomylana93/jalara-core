<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use App\Concerns\PasswordValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class RequestEmailChangeRequest extends FormRequest
{
    use PasswordValidationRules;

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'current_password' => $this->currentPasswordRules(),
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($email = $this->input('email'))) {
            $this->merge(['email' => Str::lower($email)]);
        }
    }
}
