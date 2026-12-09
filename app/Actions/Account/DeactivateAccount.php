<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Enums\Identity\UserStatus;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

final readonly class DeactivateAccount
{
    /**
     * Deactivate the actor's own account after verifying their password.
     *
     * The record, credentials, passkeys and related data are preserved. The transition is a single
     * conditional update, so a concurrently suspended account is never overwritten. Callers that hold
     * a session must end it afterwards.
     *
     * @throws ValidationException when the password is incorrect
     * @throws AuthorizationException when the account is no longer active
     */
    public function handle(User $actor, #[SensitiveParameter] string $password): void
    {
        if (! Hash::check($password, $actor->getAuthPassword())) {
            throw ValidationException::withMessages([
                'password' => __('validation.current_password'),
            ]);
        }

        $transitioned = User::query()
            ->whereKey($actor->getKey())
            ->where('status', UserStatus::Active)
            ->update(['status' => UserStatus::Deactivated]);

        throw_if($transitioned === 0, AuthorizationException::class, __('Only active accounts can be deactivated.'));

        $actor->refresh();
    }
}
