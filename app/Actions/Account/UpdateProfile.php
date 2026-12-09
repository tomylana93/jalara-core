<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class UpdateProfile
{
    /**
     * Update the actor's own name and email, resetting verification when the canonical email changes.
     *
     * @throws ValidationException when the email is already taken
     */
    public function handle(User $actor, string $name, string $email): void
    {
        if (config('fortify.lowercase_usernames')) {
            $email = Str::lower($email);
        }

        $actor->fill(['name' => $name, 'email' => $email]);

        if ($actor->isDirty('email')) {
            $actor->email_verified_at = null;
        }

        try {
            // Nested transaction = savepoint, so a constraint failure does not abort an outer PostgreSQL transaction.
            DB::transaction(fn (): bool => $actor->save());
        } catch (UniqueConstraintViolationException $exception) {
            throw_unless(in_array('email', $exception->columns, true), $exception);

            throw ValidationException::withMessages([
                'email' => __('validation.unique', ['attribute' => 'email']),
            ]);
        }
    }
}
