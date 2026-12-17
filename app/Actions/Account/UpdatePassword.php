<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Actions\Identity\RevokeUserSessions;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

final readonly class UpdatePassword
{
    public function __construct(
        private VerifyAccountPassword $verifyPassword,
        private RevokeUserSessions $revokeSessions,
    ) {}

    public function handle(
        User $actor,
        #[SensitiveParameter] string $currentPassword,
        #[SensitiveParameter] string $newPassword,
    ): void {
        DB::transaction(function () use ($actor, $currentPassword, $newPassword): void {
            $this->verifyPassword->handle($actor, $currentPassword, 'current_password');
            $actor->update(['password' => $newPassword]);
            $this->revokeSessions->handle($actor);
        });
    }
}
