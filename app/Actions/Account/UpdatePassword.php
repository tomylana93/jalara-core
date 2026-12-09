<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

final readonly class UpdatePassword
{
    /**
     * Change the actor's own password after verifying the current one.
     *
     * @throws ValidationException when the current password is incorrect
     */
    public function handle(
        User $actor,
        #[SensitiveParameter] string $currentPassword,
        #[SensitiveParameter] string $newPassword,
    ): void {
        if (! Hash::check($currentPassword, $actor->getAuthPassword())) {
            throw ValidationException::withMessages([
                'current_password' => __('validation.current_password'),
            ]);
        }

        $actor->update(['password' => $newPassword]);
    }
}
