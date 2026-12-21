<?php

declare(strict_types=1);

namespace App\Enums\Identity;

enum Permission: string
{
    case UsersView = 'identity.users.view';
    case UsersCreate = 'identity.users.create';
    case UsersUpdate = 'identity.users.update';
    case UsersManageStatus = 'identity.users.manage-status';
    case RolesView = 'identity.roles.view';
    case RolesManage = 'identity.roles.manage';
    case RolesAssign = 'identity.roles.assign';
}
