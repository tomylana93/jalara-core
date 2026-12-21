<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Identity\UserStatus;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property string $id
 * @property bool $is_protected
 */
class Role extends SpatieRole
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory, HasUuids;

    public const array ADMINISTRATOR = ['name' => 'administrator', 'guard_name' => 'web'];

    public static function lockAdministrator(): ?self
    {
        return static::query()->where(self::ADMINISTRATOR)->lockForUpdate()->first();
    }

    /** @return BelongsToMany<User, $this> */
    public function usableAdministrators(): BelongsToMany
    {
        /** @var BelongsToMany<User, $this> $users */
        $users = $this->users();

        return $users->where('status', UserStatus::Active)->whereNotNull('email_verified_at');
    }

    public function isLastUsableAdministrator(User $user): bool
    {
        return $user->status === UserStatus::Active
            && $user->email_verified_at !== null
            && $user->roles()->whereKey($this->id)->exists()
            && ! $this->usableAdministrators()->whereKeyNot($user->id)->exists();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_protected' => 'boolean'];
    }
}
