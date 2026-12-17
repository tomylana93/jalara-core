<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Actions\Identity\RevokeUserSessions;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

final readonly class LogoutOtherSessions
{
    public function __construct(
        private VerifyAccountPassword $verifyPassword,
        private RevokeUserSessions $revokeSessions,
    ) {}

    public function handle(User $actor, #[SensitiveParameter] string $password, string $retainedSessionId): void
    {
        DB::transaction(function () use ($actor, $password, $retainedSessionId): void {
            $this->verifyPassword->handle($actor, $password, 'session_password');
            $this->revokeSessions->handle($actor, $retainedSessionId, $actor->security_stamp);
        });
    }
}
