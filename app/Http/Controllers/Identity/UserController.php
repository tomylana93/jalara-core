<?php

declare(strict_types=1);

namespace App\Http\Controllers\Identity;

use App\Actions\Identity\CreateUser;
use App\Actions\Identity\ReactivateUser;
use App\Actions\Identity\SuspendUser;
use App\Actions\Identity\SyncUserRoles;
use App\Actions\Identity\UpdateUser;
use App\Enums\Identity\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Identity\StoreUserRequest;
use App\Http\Requests\Identity\SyncUserRolesRequest;
use App\Http\Requests\Identity\UpdateUserRequest;
use App\Http\Resources\Identity\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Queries\Identity\ListRoleOptions;
use App\Tables\Identity\UserTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class UserController extends Controller
{
    public function index(Request $request, UserTable $table): Response
    {
        $actor = $request->user();

        return Inertia::render('identity/users/Index', [
            'users' => $table->paginateResource($request, UserResource::class),
            'roles' => Role::query()->where('guard_name', 'web')->orderBy('name')->get(['id', 'name']),
            'can' => [
                'create' => $actor->can('create', User::class),
                'update' => $actor->can(Permission::UsersUpdate->value),
                'manageStatus' => $actor->can(Permission::UsersManageStatus->value),
                'assignRoles' => $actor->can(Permission::RolesAssign->value),
            ],
        ]);
    }

    public function create(Request $request, ListRoleOptions $roles): Response
    {
        return Inertia::render('identity/users/Create', [
            'roles' => $roles->handle($request->user()),
        ]);
    }

    public function store(StoreUserRequest $request, CreateUser $createUser): RedirectResponse
    {
        $input = $request->safe();
        $user = $createUser->handle(
            $request->user(),
            $input->string('name')->toString(),
            $input->string('email')->toString(),
            $input->string('password')->toString(),
            $request->roleIds(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User created.')]);

        return to_route('identity.users.show', $user);
    }

    public function show(Request $request, User $user, ListRoleOptions $roles): Response
    {
        $actor = $request->user();

        return Inertia::render('identity/users/Show', [
            'user' => new UserResource($user->load('roles:id,name'))->resolve($request),
            'roles' => $roles->handle($actor),
            'can' => [
                'update' => $actor->can('update', $user),
                'manageStatus' => $actor->can('manageStatus', $user),
                'assignRoles' => $actor->can('syncRoles', $user),
            ],
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUser $updateUser): RedirectResponse
    {
        $input = $request->safe();
        $updateUser->handle($request->user(), $user, $input->string('name')->toString(), $input->string('email')->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User updated.')]);

        return to_route('identity.users.show', $user);
    }

    public function roles(SyncUserRolesRequest $request, User $user, SyncUserRoles $syncRoles): RedirectResponse
    {
        $syncRoles->handle($request->user(), $user, $request->roleIds());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User roles updated.')]);

        return to_route('identity.users.show', $user);
    }

    public function suspend(Request $request, User $user, SuspendUser $suspendUser): RedirectResponse
    {
        $suspendUser->handle($request->user(), $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User suspended.')]);

        return to_route('identity.users.show', $user);
    }

    public function reactivate(Request $request, User $user, ReactivateUser $reactivateUser): RedirectResponse
    {
        $reactivateUser->handle($request->user(), $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User reactivated.')]);

        return to_route('identity.users.show', $user);
    }
}
