<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

final readonly class RemoveRole
{
    public function __construct(private RoleDelegation $delegation) {}

    public function handle(User $actor, User $user, Role $role): void
    {
        DB::transaction(function () use ($actor, $user, $role): void {
            $administrator = Role::lockAdministrator();
            $this->delegation->handle($actor, $user, $role);
            $user->refresh();

            if ($administrator !== null && $role->is($administrator) && $administrator->isLastUsableAdministrator($user)) {
                throw ValidationException::withMessages(['role' => __('At least one usable administrator is required.')]);
            }

            $user->removeRole($role);

            DB::afterCommit(resolve(PermissionRegistrar::class)->forgetCachedPermissions(...));
        });
    }
}
