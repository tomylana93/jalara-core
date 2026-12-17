<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Actions\Identity\RevokeUserSessions;
use App\Enums\Identity\UserStatus;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class ConfirmEmailChange
{
    public function __construct(private RevokeUserSessions $revokeSessions) {}

    public function handle(User $user, string $hash, ?string $retainedSessionId, ?string $expectedStamp): bool
    {
        $keptSession = DB::transaction(function () use ($user, $hash, $retainedSessionId, $expectedStamp): ?bool {
            $user->refreshForUpdate();

            if ($user->status !== UserStatus::Active || $user->pending_email === null ||
                ! hash_equals(hash('sha256', $user->pending_email), $hash)) {
                throw ValidationException::withMessages(['email' => __('This email change request is no longer valid.')]);
            }

            try {
                DB::transaction(function () use ($user): void {
                    $user->email = $user->pending_email;
                    $user->pending_email = null;
                    $user->email_verified_at = now();
                    $user->save();
                });
            } catch (UniqueConstraintViolationException $exception) {
                // The expression index is identified by name because PostgreSQL reports lower(email) as an expression.
                throw_unless($exception->index === 'users_email_lower_unique', $exception);

                $user->refreshForUpdate();
                $user->pending_email = null;
                $user->save();

                return null;
            }

            return $this->revokeSessions->handle($user, $retainedSessionId, $expectedStamp);
        });

        if ($keptSession === null) {
            throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => 'email'])]);
        }

        return $keptSession;
    }
}
