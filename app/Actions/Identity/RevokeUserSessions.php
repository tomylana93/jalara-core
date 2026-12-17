<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class RevokeUserSessions
{
    public function handle(User $user, ?string $retainedSessionId = null, ?string $expectedStamp = null): bool
    {
        return DB::transaction(function () use ($user, $retainedSessionId, $expectedStamp): bool {
            $user->refreshForUpdate();
            $keepSession = $retainedSessionId !== null && $expectedStamp === $user->security_stamp;
            $user->security_stamp = Str::random(60);
            $user->setRememberToken(Str::random(60));
            $user->save();

            $sessions = DB::table(config()->string('session.table'))->where('user_id', $user->id);

            if ($keepSession) {
                $sessions->where('id', '!=', $retainedSessionId);
            }

            $sessions->delete();

            return $keepSession;
        });
    }
}
