<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Actions\Identity\RevokeUserSessions;
use App\Enums\Identity\UserStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

final readonly class DeactivateAccount
{
    public function __construct(
        private VerifyAccountPassword $verifyPassword,
        private RevokeUserSessions $revokeSessions,
    ) {}

    public function handle(User $actor, #[SensitiveParameter] string $password): void
    {
        DB::transaction(function () use ($actor, $password): void {
            $administrator = Role::lockAdministrator();
            $this->verifyPassword->handle($actor, $password, 'password');

            if ($administrator?->isLastUsableAdministrator($actor)) {
                throw ValidationException::withMessages(['password' => __('At least one usable administrator is required.')]);
            }

            $actor->status = UserStatus::Deactivated;
            $actor->save();
            $this->revokeSessions->handle($actor);
        });
    }
}
