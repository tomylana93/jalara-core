<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Enums\Identity\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class SyncUserRoles
{
    public function __construct(
        private LockUserManagement $lock,
        private AssignRole $assignRole,
        private RemoveRole $removeRole,
    ) {}

    /** @param list<string> $roleIds */
    public function handle(User $actor, User $user, array $roleIds): void
    {
        DB::transaction(function () use ($actor, $user, $roleIds): void {
            Role::lockAdministrator();
            $target = $this->lock->handle($actor, 'syncRoles', $user);
            $current = Role::query()
                ->whereIn('id', $target->roles()->getQuery()->select('roles.id'))
                ->with('permissions:id,name')->get()->keyBy('id');
            $desired = Role::query()->whereKey($roleIds)->where('guard_name', 'web')->get()->keyBy('id');

            if ($desired->count() !== count(array_unique($roleIds))) {
                throw ValidationException::withMessages(['roles' => __('One or more roles are unavailable.')]);
            }

            foreach ($desired->diffKeys($current) as $role) {
                $this->assignRole->handle($actor, $target, $role);
            }

            // Keep the actor's delegation authority until the final removal when editing their own roles.
            $removals = $current->diffKeys($desired)
                ->sortBy(fn (Role $role): bool => $role->permissions->contains('name', Permission::RolesAssign->value));

            foreach ($removals as $role) {
                $this->removeRole->handle($actor, $target, $role);
            }
        });
    }
}
