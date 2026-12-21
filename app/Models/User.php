<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Identity\Permission;
use App\Enums\Identity\UserStatus;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property string $id
 * @property string $name
 * @property string $email
 * @property string|null $pending_email
 * @property string $security_stamp
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property UserStatus $status
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'security_stamp'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, HasUuids, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Default attribute values; mirrors the database default so new instances are active before a refresh.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => UserStatus::Active->value,
    ];

    public function markEmailAsVerified(): bool
    {
        $verifiedAt = $this->freshTimestamp();

        // A verification request can outlive the email address it authorized.
        $verified = static::query()->whereKey($this->id)
            ->where('email', $this->email)
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => $verifiedAt]) === 1;

        if ($verified) {
            $this->forceFill(['email_verified_at' => $verifiedAt])->syncOriginalAttribute('email_verified_at');
        }

        return $verified;
    }

    public function hasDirectPermission(mixed $permission): bool
    {
        return false;
    }

    /** @return list<string> */
    public function effectivePermissionNames(): array
    {
        $granted = $this->getPermissionsViaRoles()->where('guard_name', 'web')->pluck('name')->all();

        return array_values(array_intersect(array_column(Permission::cases(), 'value'), $granted));
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $user->security_stamp ??= Str::random(60);
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
