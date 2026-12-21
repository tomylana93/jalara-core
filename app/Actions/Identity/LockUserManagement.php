<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Enums\Identity\UserStatus;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

final readonly class LockUserManagement
{
    /** Call after locking the administrator role, within the mutation transaction. */
    public function handle(User $actor, string $ability, User|string $target): User
    {
        $ids = $target instanceof User ? [$actor->id, $target->id] : [$actor->id];
        $users = User::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $lockedActor = $users->get($actor->id);

        throw_unless($lockedActor?->status === UserStatus::Active && $lockedActor->hasVerifiedEmail(), AuthorizationException::class);

        $lockedTarget = $target instanceof User ? $users->firstOrFail('id', $target->id) : $target;
        Gate::forUser($lockedActor)->authorize($ability, $lockedTarget);

        return $lockedTarget instanceof User ? $lockedTarget : $lockedActor;
    }
}
