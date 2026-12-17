<?php

declare(strict_types=1);

namespace App\Auth;

use App\Enums\Identity\UserStatus;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Features;

final class AuthenticatePassword
{
    public function __invoke(Request $request): ?User
    {
        // Fortify checks the same password in the 2FA redirect and login stages.
        if (($authenticated = $request->attributes->get(self::class)) instanceof User) {
            return $authenticated;
        }

        return (new Timebox)->call(function (Timebox $timebox) use ($request): ?User {
            $user = User::query()->whereRaw('lower(email) = ?', [$request->string('email')->lower()->toString()])->first();
            $password = $request->string('password')->toString();

            if (! $user instanceof User || ! Hash::check($password, $user->getAuthPassword())) {
                return null;
            }

            $needsChallenge = Features::enabled(Features::twoFactorAuthentication()) && $user->hasEnabledTwoFactorAuthentication();

            if ($user->status !== UserStatus::Active && ! $needsChallenge) {
                throw ValidationException::withMessages(['email' => __(BlockedAccount::MESSAGE)]);
            }

            if ($user->status === UserStatus::Active && config('hashing.rehash_on_login', true) && Hash::needsRehash($user->password)) {
                // A delayed hash upgrade must never restore a password that was changed concurrently.
                $hash = Hash::make($password);
                $updated = User::query()->whereKey($user->id)->where('password', $user->password)->update(['password' => $hash]);

                if ($updated === 0) {
                    return null;
                }

                $user->password = $hash;
                $user->syncOriginalAttribute('password');
            }

            if ($needsChallenge) {
                $request->session()->put('login.security_stamp', $user->security_stamp);
            }

            $timebox->returnEarly();
            $request->attributes->set(self::class, $user);

            return $user;
        }, config()->integer('auth.timebox_duration', 200000));
    }
}
