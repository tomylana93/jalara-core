<?php

declare(strict_types=1);

namespace App\Http\Resources\Identity;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
final class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'status' => $this->status->value,
            'email_verified' => $this->hasVerifiedEmail(),
            'two_factor_enabled' => (bool) ($this->getAttribute('two_factor_enabled') ?? $this->hasEnabledTwoFactorAuthentication()),
            'roles' => $this->roles->map(fn (Model $role): array => $role->only(['id', 'name']))->values()->all(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
