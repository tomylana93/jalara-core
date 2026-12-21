<?php

declare(strict_types=1);

namespace App\Queries\Identity;

use App\Models\Role;
use App\Models\User;

final readonly class ListRoleOptions
{
    /** @return array<int, array{id: string, name: string, assignable: bool}> */
    public function handle(User $actor): array
    {
        $permissions = $actor->effectivePermissionNames();

        return Role::query()->where('guard_name', 'web')->with('permissions:id,name')->orderBy('name')->get()
            ->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'assignable' => $role->isDelegableWith($permissions),
            ])->values()->all();
    }
}
