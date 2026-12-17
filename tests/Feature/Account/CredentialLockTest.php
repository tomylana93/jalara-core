<?php

declare(strict_types=1);

use App\Actions\Account\UpdatePassword;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

test('a concurrent password change waits for the user lock and rechecks the committed hash', function () {
    config(['database.connections.credential_contender' => config()->array('database.connections.pgsql')]);
    $other = DB::connection('credential_contender');
    $user = User::factory()->connection('credential_contender')->create();
    $actor = User::query()->findOrFail($user->id);

    try {
        $other->beginTransaction();
        $user->refreshForUpdate();

        expect(fn () => DB::transaction(function () use ($actor): void {
            DB::statement("SET LOCAL lock_timeout = '100ms'");
            resolve(UpdatePassword::class)->handle($actor, 'password', 'losing-password');
        }))->toThrow(function (QueryException $exception): void {
            expect($exception->getCode())->toBe('55P03')
                ->and(strtolower($exception->getSql()))->toContain('for update');
        });

        DB::setDefaultConnection('credential_contender');

        try {
            resolve(UpdatePassword::class)->handle($user, 'password', 'winning-password');
            $other->commit();
        } finally {
            DB::setDefaultConnection('pgsql');
        }

        expect(fn () => resolve(UpdatePassword::class)->handle($actor, 'password', 'losing-password'))
            ->toThrow(function (ValidationException $exception): void {
                expect($exception->errors())->toHaveKey('current_password');
            })
            ->and(Hash::check('winning-password', $user->fresh()->password))->toBeTrue();
    } finally {
        if ($other->transactionLevel() > 0) {
            $other->rollBack();
        }

        $user->delete();
        DB::purge('credential_contender');
    }
});
