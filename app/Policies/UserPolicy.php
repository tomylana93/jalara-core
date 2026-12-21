<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permission;
use App\Models\User;

final class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::UsersView->value);
    }

    public function view(User $actor, User $user): bool
    {
        return $this->viewAny($actor);
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor) && $actor->can(Permission::UsersCreate->value);
    }

    public function update(User $actor, User $user): bool
    {
        return $this->viewAny($actor) && $actor->can(Permission::UsersUpdate->value);
    }

    public function manageStatus(User $actor, User $user): bool
    {
        return $this->viewAny($actor) && $actor->can(Permission::UsersManageStatus->value) && $actor->isNot($user);
    }

    public function syncRoles(User $actor, User $user): bool
    {
        return $this->viewAny($actor) && $actor->can(Permission::RolesAssign->value);
    }
}
