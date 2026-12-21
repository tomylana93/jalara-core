<?php

declare(strict_types=1);

use App\Actions\Account\DeactivateAccount;
use App\Actions\Identity\AssignRole;
use App\Actions\Identity\RemoveRole;
use App\Enums\Identity\Permission as CatalogPermission;
use App\Enums\Identity\UserStatus;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\PermissionRegistrar;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseEmpty;

test('catalog sync is repeatable and only prunes obsolete permissions on request', function () {
    $this->mockArtisan('identity:sync-authorization')->assertSuccessful();
    $administrator = Role::query()->where(Role::ADMINISTRATOR)->sole();
    $ids = $administrator->permissions()->orderBy('name')->pluck('id')->all();
    $names = array_column(CatalogPermission::cases(), 'value');
    $obsolete = Permission::factory()->create(['name' => 'identity.users.legacy']);
    $role = Role::factory()->create(['name' => 'legacy']);
    $role->permissions()->attach($obsolete);
    $user = User::factory()->create()->assignRole($role);
    $administrator->update(['is_protected' => false]);
    $administrator->permissions()->detach($ids[0]);

    $this->mockArtisan('identity:sync-authorization')->expectsOutputToContain('identity.users.legacy (web)')->assertSuccessful();

    expect($administrator->refresh()->is_protected)->toBeTrue()
        ->and($administrator->permissions()->orderBy('name')->pluck('id')->all())->toBe($ids)
        ->and($administrator->permissions()->pluck('name')->all())->toEqualCanonicalizing($names)
        ->and(Str::isUuid($administrator->id, 7))->toBeTrue()
        ->and(Str::isUuid($obsolete->id, 7))->toBeTrue()
        ->and($user->checkPermissionTo($obsolete->name))->toBeTrue()
        ->and($user->can($obsolete->name))->toBeFalse()
        ->and($user->effectivePermissionNames())->toBeEmpty()
        ->and(Permission::query()->count())->toBe(count($names) + 1)
        ->and(Role::query()->where(Role::ADMINISTRATOR)->count())->toBe(1);

    $this->mockArtisan('identity:sync-authorization', ['--prune' => true])
        ->expectsOutputToContain('identity.users.legacy (web)')
        ->assertSuccessful();

    expect(Permission::query()->find($obsolete->id))->toBeNull()
        ->and($role->permissions()->exists())->toBeFalse()
        ->and(Permission::query()->count())->toBe(count($names));

    assertDatabaseEmpty('model_has_permissions');
});

test('roles grant the union of catalog gates and a user without roles receives none', function () {
    $this->mockArtisan('identity:sync-authorization')->assertSuccessful();
    $first = Role::factory()->create(['name' => 'reader']);
    $second = Role::factory()->create(['name' => 'writer']);
    $first->permissions()->attach(Permission::query()->whereIn('name', [
        CatalogPermission::UsersView,
        CatalogPermission::RolesView,
    ])->get());
    $second->permissions()->attach(Permission::query()->whereIn('name', [
        CatalogPermission::UsersView,
        CatalogPermission::UsersUpdate,
    ])->get());

    $user = User::factory()->create()->assignRole($first, $second);
    $noRoles = User::factory()->create();

    expect($user->effectivePermissionNames())->toEqualCanonicalizing([
        CatalogPermission::UsersView->value,
        CatalogPermission::UsersUpdate->value,
        CatalogPermission::RolesView->value,
    ]);

    foreach (CatalogPermission::cases() as $permission) {
        expect(Gate::has($permission->value))->toBeTrue()
            ->and($noRoles->can($permission->value))->toBeFalse()
            ->and($user->can($permission->value))->toBe(in_array($permission->value, $user->effectivePermissionNames(), true));
    }
});

test('direct requests are forbidden after a role is revoked and sync refreshes the catalog after commit', function () {
    $this->mockArtisan('identity:sync-authorization')->assertSuccessful();
    $administrator = Role::query()->where(Role::ADMINISTRATOR)->sole();
    $actor = User::factory()->create()->assignRole($administrator);
    $user = User::factory()->create();
    $role = Role::factory()->create(['name' => 'viewer']);
    $permission = Permission::query()->where('name', CatalogPermission::UsersView)->sole();
    $role->permissions()->attach($permission);

    Route::get('/test/authorized-users', fn (): string => 'Granted')
        ->middleware(['web', 'auth', 'can:'.CatalogPermission::UsersView->value]);

    resolve(AssignRole::class)->handle($actor, $user, $role);
    actingAs($user)->get('/test/authorized-users')->assertOk();

    resolve(RemoveRole::class)->handle($actor, $user->fresh(), $role);
    actingAs($user->fresh())->get('/test/authorized-users')->assertForbidden()->assertInertia(fn (Assert $page) => $page
        ->component('Error')
        ->where('status', 403),
    );

    $administrator->permissions()->detach($permission);
    resolve(PermissionRegistrar::class)->forgetCachedPermissions();
    actingAs($actor)->get('/test/authorized-users')->assertForbidden();

    $this->mockArtisan('identity:sync-authorization')->assertSuccessful();
    actingAs($actor->fresh())->get('/test/authorized-users')->assertOk();

    assertDatabaseEmpty('model_has_permissions');
});

test('delegation requires the assignment permission and the full role permission set for both mutations', function () {
    $this->mockArtisan('identity:sync-authorization')->assertSuccessful();
    $delegator = Role::factory()->create(['name' => 'delegator']);
    $delegator->permissions()->attach(Permission::query()->where('name', CatalogPermission::RolesAssign)->sole());
    $restricted = Role::factory()->create(['name' => 'restricted']);
    $restricted->permissions()->attach(Permission::query()->where('name', CatalogPermission::RolesManage)->sole());
    $empty = Role::factory()->create(['name' => 'empty']);

    $actor = User::factory()->create();
    $target = User::factory()->create()->assignRole($restricted);
    $assign = resolve(AssignRole::class);
    $remove = resolve(RemoveRole::class);

    expect(fn () => $assign->handle($actor, $target, $empty))->toThrow(AuthorizationException::class);
    $actor->assignRole($delegator);
    expect(fn () => $assign->handle($actor, $target, $restricted))->toThrow(AuthorizationException::class)
        ->and(fn () => $remove->handle($actor, $target, $restricted))->toThrow(AuthorizationException::class);

    $assign->handle($actor, $target, $empty);
    $assign->handle($actor, $target, $empty);

    expect($target->roles()->pluck('roles.id')->all())->toEqualCanonicalizing([$restricted->id, $empty->id]);

    $actor->load('roles.permissions');
    $actor->removeRole($delegator);
    expect(fn () => $remove->handle($actor, $target, $empty))->toThrow(AuthorizationException::class);
});

test('only an active verified administrator can stand in for the last usable administrator', function () {
    $this->mockArtisan('identity:sync-authorization')->assertSuccessful();
    $role = Role::query()->where(Role::ADMINISTRATOR)->sole();
    $administrator = User::factory()->create()->assignRole($role);
    $unverified = User::factory()->unverified()->create()->assignRole($role);
    User::factory()->suspended()->create()->assignRole($role);

    expect(fn () => resolve(RemoveRole::class)->handle($administrator, $administrator, $role))
        ->toThrow(function (ValidationException $exception): void {
            expect($exception->errors())->toHaveKey('role');
        })
        ->and(fn () => resolve(DeactivateAccount::class)->handle($administrator, 'password'))
        ->toThrow(function (ValidationException $exception): void {
            expect($exception->errors())->toHaveKey('password');
        })
        ->and($administrator->fresh()->status)->toBe(UserStatus::Active);

    $unverified->email_verified_at = now();
    $unverified->save();

    resolve(DeactivateAccount::class)->handle($administrator, 'password');

    expect($administrator->fresh()->status)->toBe(UserStatus::Deactivated)
        ->and($unverified->fresh()->can(CatalogPermission::RolesAssign->value))->toBeTrue();
});

test('direct user grants cannot authorize and user foreign keys cascade on both pivots', function () {
    $this->mockArtisan('identity:sync-authorization')->assertSuccessful();
    $administrator = Role::query()->where(Role::ADMINISTRATOR)->sole();
    $user = User::factory()->create();
    $permission = Permission::query()->where('name', CatalogPermission::UsersView)->sole();

    DB::table('model_has_permissions')->insert([
        'permission_id' => $permission->id,
        'model_id' => $user->id,
        'model_type' => $user->getMorphClass(),
    ]);
    expect($user->can(CatalogPermission::UsersView->value))->toBeFalse()
        ->and($user->effectivePermissionNames())->toBeEmpty();

    $user->assignRole($administrator);
    DB::table('users')->where('id', $user->id)->delete();

    assertDatabaseEmpty('model_has_roles');
    assertDatabaseEmpty('model_has_permissions');
});
