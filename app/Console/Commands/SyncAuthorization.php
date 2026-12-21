<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\Identity\Permission as CatalogPermission;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

#[Signature('identity:sync-authorization {--prune : Delete obsolete permissions and their grants}')]
#[Description('Synchronize the permission catalog and protected administrator role')]
class SyncAuthorization extends Command
{
    public function handle(): int
    {
        $obsolete = DB::transaction(function (): array {
            Role::query()->firstOrCreate(Role::ADMINISTRATOR, ['is_protected' => true]);
            $administrator = Role::query()->where(Role::ADMINISTRATOR)->lockForUpdate()->firstOrFail();
            $administrator->update(['is_protected' => true]);

            $names = array_column(CatalogPermission::cases(), 'value');
            $ids = [];
            foreach ($names as $name) {
                $ids[] = Permission::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web'])->id;
            }

            $administrator->permissions()->sync($ids);

            $obsolete = Permission::query()->whereNotIn('id', $ids)->orderBy('name')->orderBy('guard_name')->get();
            if ($this->option('prune')) {
                Permission::query()->whereKey($obsolete->modelKeys())->delete();
            }

            DB::afterCommit(resolve(PermissionRegistrar::class)->forgetCachedPermissions(...));

            return $obsolete->map(fn (Permission $permission): string => "{$permission->name} ({$permission->guard_name})")->all();
        });

        foreach ($obsolete as $permission) {
            $this->line("Obsolete permission: {$permission}");
        }

        $this->info('Authorization catalog synchronized.');

        return self::SUCCESS;
    }
}
