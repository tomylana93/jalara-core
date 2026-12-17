<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Models\User;

final readonly class UpdateProfile
{
    public function handle(User $actor, string $name): void
    {
        $actor->update(['name' => $name]);
    }
}
