<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

final readonly class DeleteAccount
{
    /**
     * Delete the actor's own account after verifying their password.
     *
     * Callers that hold a session must end it afterwards without re-saving the user
     * (e.g. `logoutCurrentDevice()`, never `logout()`, which cycles the remember token).
     *
     * @throws ValidationException when the password is incorrect
     */
    public function handle(User $actor, #[SensitiveParameter] string $password): void
    {
        if (! Hash::check($password, $actor->getAuthPassword())) {
            throw ValidationException::withMessages([
                'password' => __('validation.current_password'),
            ]);
        }

        $actor->delete();
    }
}
