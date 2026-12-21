<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Models\Role;
use App\Models\User;
use App\Notifications\Account\EmailChangeNotice;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class UpdateUser
{
    public function __construct(private LockUserManagement $lock) {}

    public function handle(User $actor, User $user, string $name, string $email): void
    {
        $email = Str::lower($email);

        try {
            DB::transaction(function () use ($actor, $user, $name, $email): void {
                $administrator = Role::lockAdministrator();
                $target = $this->lock->handle($actor, 'update', $user);
                $target->name = $name;

                if ($email !== $target->email) {
                    if ($administrator?->isLastUsableAdministrator($target)) {
                        throw ValidationException::withMessages(['email' => __('At least one usable administrator is required.')]);
                    }

                    $oldEmail = $target->email;
                    $target->email = $email;
                    $target->email_verified_at = null;
                    $target->pending_email = null;

                    DB::afterCommit(function () use ($target, $oldEmail): void {
                        $target->sendEmailVerificationNotification();
                        Notification::route('mail', $oldEmail)->notify(new EmailChangeNotice);
                    });
                }

                $target->save();
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw_unless($exception->index === 'users_email_lower_unique', $exception);

            throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => 'email'])]);
        }
    }
}
