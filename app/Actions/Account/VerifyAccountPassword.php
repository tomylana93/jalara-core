<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Enums\Identity\UserStatus;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

final readonly class VerifyAccountPassword
{
    /**
     * Call within the credential mutation's transaction.
     */
    public function handle(User $actor, #[SensitiveParameter] string $password, string $field): void
    {
        $stamp = $actor->security_stamp;
        $actor->refreshForUpdate();

        if (! Hash::check($password, $actor->getAuthPassword())) {
            throw ValidationException::withMessages([$field => __('validation.current_password')]);
        }

        throw_unless(
            $actor->status === UserStatus::Active && $actor->security_stamp === $stamp,
            AuthorizationException::class,
            __('Your account credentials or session have changed.'),
        );
    }
}
