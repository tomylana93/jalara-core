<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Enums\Identity\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;
use Laravel\Fortify\Fortify;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        $user->refreshForUpdate();

        if ($user->status !== UserStatus::Active || $user->email !== $input[Fortify::email()] ||
            ! Password::broker(config()->string('fortify.passwords'))->tokenExists($user, $input['token'])) {
            throw ValidationException::withMessages([Fortify::email() => __(Password::INVALID_TOKEN)]);
        }

        $user->forceFill([
            'password' => $input['password'],
        ])->save();
    }
}
