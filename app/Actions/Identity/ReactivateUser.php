<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Enums\Identity\UserStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class ReactivateUser
{
    public function __construct(private LockUserManagement $lock) {}

    public function handle(User $actor, User $user): void
    {
        DB::transaction(function () use ($actor, $user): void {
            Role::lockAdministrator();
            $target = $this->lock->handle($actor, 'manageStatus', $user);

            if (! in_array($target->status, [UserStatus::Suspended, UserStatus::Deactivated], true)) {
                throw ValidationException::withMessages(['status' => __('Only suspended or deactivated users can be reactivated.')]);
            }

            $target->status = UserStatus::Active;
            $target->save();
        });
    }
}
