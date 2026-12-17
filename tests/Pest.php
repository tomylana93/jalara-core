<?php

declare(strict_types=1);

use App\Enums\Identity\UserStatus;
use App\Http\Middleware\EnforceSecurityStamp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\Features;
use Laravel\Passkeys\Passkey;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Browser');

dataset('non-active statuses', [
    'deactivated' => UserStatus::Deactivated,
    'suspended' => UserStatus::Suspended,
]);

function skipUnlessFortifyHas(string $feature, ?string $message = null): void
{
    if (! Features::enabled($feature)) {
        TestCase::markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
    }
}

function enableTwoFactor(): void
{
    Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]);
}

function createPasskeyFor(User $user, string $credentialId = 'cred-1'): Passkey
{
    return Passkey::unguarded(fn (): Passkey => $user->passkeys()->create([
        'name' => 'Key',
        'credential_id' => $credentialId,
        'credential' => [],
    ]));
}

function verificationUrl(string|int $id, string $email): string
{
    return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $id,
        'hash' => sha1($email),
    ]);
}

/**
 * Starts a session for the user the way the guard stores it, without going through actingAs().
 *
 * @return array<string, string>
 */
function sessionFor(User $user): array
{
    return [Auth::guard()->getName() => $user->id, EnforceSecurityStamp::KEY => $user->security_stamp];
}
