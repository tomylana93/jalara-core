<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\PermissionRegistrar;

#[Signature('identity:create-admin {--force : Allow creation when a usable administrator already exists}')]
#[Description('Interactively create an active, verified administrator')]
class CreateAdmin extends Command
{
    private const string ADMIN_ALREADY_EXISTS = 'A usable administrator already exists. Use --force to create another.';

    public function handle(): int
    {
        $this->call('identity:sync-authorization');

        $force = (bool) $this->option('force');
        $administrator = Role::query()->where(Role::ADMINISTRATOR)->firstOrFail();

        if (! $force && $administrator->usableAdministrators()->exists()) {
            $this->error(self::ADMIN_ALREADY_EXISTS);

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Name'));
        $email = Str::lower(trim((string) $this->ask('Email')));
        $password = $this->secret('Password', false);
        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $this->secret('Confirm password', false),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        try {
            $created = DB::transaction(function () use ($name, $email, $password, $force): bool {
                $administrator = Role::query()->where(Role::ADMINISTRATOR)->lockForUpdate()->firstOrFail();
                if (! $force && $administrator->usableAdministrators()->exists()) {
                    return false;
                }

                $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
                $user->email_verified_at = now();
                $user->save();
                $user->assignRole($administrator);

                DB::afterCommit(resolve(PermissionRegistrar::class)->forgetCachedPermissions(...));

                return true;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw_unless($exception->index === 'users_email_lower_unique', $exception);

            $this->error('An account with this email already exists.');

            return self::FAILURE;
        }

        if (! $created) {
            $this->error(self::ADMIN_ALREADY_EXISTS);

            return self::FAILURE;
        }

        $this->info('Administrator created.');

        return self::SUCCESS;
    }
}
