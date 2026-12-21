<?php

declare(strict_types=1);

use App\Actions\Identity\RemoveRole;
use App\Actions\Identity\SuspendUser;
use App\Enums\Identity\Permission as Ability;
use App\Enums\Identity\UserStatus;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

test('concurrent removals on different administrators serialize and only one can commit', function () {
    config(['database.connections.authorization_contender' => config()->array('database.connections.pgsql')]);
    $other = DB::connection('authorization_contender');
    $remove = resolve(RemoveRole::class);

    try {
        DB::setDefaultConnection('authorization_contender');
        Artisan::call('identity:sync-authorization');
        $role = Role::query()->where(Role::ADMINISTRATOR)->sole();
        [$first, $second] = User::factory()->count(2)->create()->all();
        $first->assignRole($role);
        $second->assignRole($role);

        $other->beginTransaction();
        $remove->handle($first, $first, $role);

        DB::setDefaultConnection('pgsql');
        $contender = User::query()->findOrFail($second->id);
        $contenderRole = Role::query()->findOrFail($role->id);

        expect(fn () => DB::transaction(function () use ($remove, $contender, $contenderRole): void {
            DB::statement("SET LOCAL lock_timeout = '100ms'");
            $remove->handle($contender, $contender, $contenderRole);
        }))->toThrow(function (QueryException $exception): void {
            expect($exception->getCode())->toBe('55P03')
                ->and($exception->getSql())->toContain('"roles"', 'for update');
        });

        $other->commit();

        expect(fn () => $remove->handle($contender, $contender, $contenderRole))
            ->toThrow(ValidationException::class)
            ->and($contenderRole->usableAdministrators()->pluck('users.id')->all())->toBe([$second->id]);
    } finally {
        DB::setDefaultConnection('authorization_contender');
        if ($other->transactionLevel() > 0) {
            $other->rollBack();
        }

        if (isset($first, $second)) {
            User::query()->whereKey([$first->id, $second->id])->delete();
        }

        Role::query()->where(Role::ADMINISTRATOR)->delete();
        Permission::query()->delete();
        resolve(PermissionRegistrar::class)->forgetCachedPermissions();
        DB::setDefaultConnection('pgsql');
        DB::purge('authorization_contender');
    }
});

test('concurrent suspensions of different administrators serialize and only one can commit', function (): void {
    config(['database.connections.suspension_contender' => config()->array('database.connections.pgsql')]);
    $other = DB::connection('suspension_contender');
    $suspend = resolve(SuspendUser::class);

    try {
        DB::setDefaultConnection('suspension_contender');
        Artisan::call('identity:sync-authorization');
        $role = Role::query()->where(Role::ADMINISTRATOR)->sole();
        $operatorRole = Role::factory()->create()->givePermissionTo([Ability::UsersView->value, Ability::UsersManageStatus->value]);
        [$operator, $first, $second] = User::factory()->count(3)->create()->all();
        $operator->assignRole($operatorRole);
        $first->assignRole($role);
        $second->assignRole($role);

        $other->beginTransaction();
        $suspend->handle($operator, $first);

        DB::setDefaultConnection('pgsql');
        expect(fn () => DB::transaction(function () use ($suspend, $operator, $second): void {
            DB::statement("SET LOCAL lock_timeout = '100ms'");
            $suspend->handle($operator, $second);
        }))->toThrow(function (QueryException $exception): void {
            expect($exception->getCode())->toBe('55P03')
                ->and($exception->getSql())->toContain('"roles"', 'for update');
        });

        $other->commit();

        expect(fn () => $suspend->handle($operator, $second))
            ->toThrow(ValidationException::class)
            ->and(User::query()->findOrFail($first->id)->status)->toBe(UserStatus::Suspended)
            ->and(User::query()->findOrFail($second->id)->status)->toBe(UserStatus::Active);
    } finally {
        DB::setDefaultConnection('suspension_contender');
        if ($other->transactionLevel() > 0) {
            $other->rollBack();
        }

        if (isset($operator, $first, $second)) {
            User::query()->whereKey([$operator->id, $first->id, $second->id])->delete();
        }

        if (isset($operatorRole)) {
            $operatorRole->delete();
        }

        Role::query()->where(Role::ADMINISTRATOR)->delete();
        Permission::query()->delete();
        resolve(PermissionRegistrar::class)->forgetCachedPermissions();
        DB::setDefaultConnection('pgsql');
        DB::purge('suspension_contender');
    }
});
