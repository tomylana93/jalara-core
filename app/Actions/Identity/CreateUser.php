<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

final readonly class CreateUser
{
    public function __construct(private LockUserManagement $lock, private SyncUserRoles $syncRoles) {}

    /** @param list<string> $roleIds */
    public function handle(User $actor, string $name, string $email, #[SensitiveParameter] string $password, array $roleIds): User
    {
        try {
            return DB::transaction(function () use ($actor, $name, $email, $password, $roleIds): User {
                Role::lockAdministrator();
                $this->lock->handle($actor, 'create', User::class);

                $user = User::query()->create([
                    'name' => $name,
                    'email' => Str::lower($email),
                    'password' => $password,
                ]);

                if ($roleIds !== []) {
                    $this->syncRoles->handle($actor, $user, $roleIds);
                }

                DB::afterCommit($user->sendEmailVerificationNotification(...));

                return $user;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw_unless($exception->index === 'users_email_lower_unique', $exception);

            throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => 'email'])]);
        }
    }
}
