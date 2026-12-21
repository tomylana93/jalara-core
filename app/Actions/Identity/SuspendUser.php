<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Enums\Identity\UserStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class SuspendUser
{
    public function __construct(private LockUserManagement $lock, private RevokeUserSessions $revokeSessions) {}

    public function handle(User $actor, User $user): void
    {
        DB::transaction(function () use ($actor, $user): void {
            $administrator = Role::lockAdministrator();
            $target = $this->lock->handle($actor, 'manageStatus', $user);

            if ($target->status !== UserStatus::Active) {
                throw ValidationException::withMessages(['status' => __('Only active users can be suspended.')]);
            }

            if ($administrator?->isLastUsableAdministrator($target)) {
                throw ValidationException::withMessages(['status' => __('At least one usable administrator is required.')]);
            }

            $target->status = UserStatus::Suspended;
            $target->save();
            $this->revokeSessions->handle($target);
        });
    }
}
