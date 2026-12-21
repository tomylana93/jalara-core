<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

final readonly class AssignRole
{
    public function __construct(private RoleDelegation $delegation) {}

    public function handle(User $actor, User $user, Role $role): void
    {
        DB::transaction(function () use ($actor, $user, $role): void {
            Role::lockAdministrator();
            $this->delegation->handle($actor, $user, $role);
            $user->unsetRelation('roles')->assignRole($role);

            DB::afterCommit(resolve(PermissionRegistrar::class)->forgetCachedPermissions(...));
        });
    }
}
