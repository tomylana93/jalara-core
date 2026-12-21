<?php

declare(strict_types=1);

use App\Actions\Identity\RemoveRole;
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
