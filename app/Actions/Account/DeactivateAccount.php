<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Actions\Identity\RevokeUserSessions;
use App\Enums\Identity\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

final readonly class DeactivateAccount
{
    public function __construct(
        private VerifyAccountPassword $verifyPassword,
        private RevokeUserSessions $revokeSessions,
    ) {}

    public function handle(User $actor, #[SensitiveParameter] string $password): void
    {
        DB::transaction(function () use ($actor, $password): void {
            $this->verifyPassword->handle($actor, $password, 'password');
            $actor->status = UserStatus::Deactivated;
            $actor->save();
            $this->revokeSessions->handle($actor);
        });
    }
}
