<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Enums\Identity\Permission;
use App\Enums\Identity\UserStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

final readonly class RoleDelegation
{
    /** Call after locking the administrator role, within the mutation transaction. */
    public function handle(User $actor, User $user, Role $role): void
    {
        $users = User::query()->whereKey([$actor->id, $user->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $lockedActor = $users->get($actor->id);
        $role->refresh();
        $permissions = $lockedActor?->effectivePermissionNames() ?? [];

        throw_unless(
            $lockedActor?->status === UserStatus::Active
                && $users->has($user->id)
                && in_array(Permission::RolesAssign->value, $permissions, true)
                && $role->guard_name === 'web'
                && $role->permissions()->whereNotIn('name', $permissions)->doesntExist(),
            AuthorizationException::class,
            __('You do not have permission to manage this role assignment.'),
        );
    }
}
