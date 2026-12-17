<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Actions\Account\LogoutOtherSessions;
use App\Actions\Account\UpdatePassword;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceSecurityStamp;
use App\Http\Requests\Account\LogoutOtherSessionsRequest;
use App\Http\Requests\Account\TwoFactorAuthenticationRequest;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Queries\Account\ListSessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;
use Laravel\Passkeys\Passkey;

class SecurityController extends Controller
{
    /**
     * Show the user's security page.
     */
    public function edit(TwoFactorAuthenticationRequest $request, ListSessions $sessions): Response
    {
        $props = [
            'sessions' => $sessions->handle($request->user(), $request->session()->getId()),
            'canManageTwoFactor' => Features::canManageTwoFactorAuthentication(),
            'canManagePasskeys' => Features::canManagePasskeys(),
            'passkeys' => Features::canManagePasskeys()
                ? $request->user()
                    ->passkeys()
                    ->select(['id', 'name', 'credential', 'created_at', 'last_used_at'])
                    ->latest()
                    ->get()
                    ->map(fn (Passkey $passkey): array => [
                        'id' => $passkey->id,
                        'name' => $passkey->name,
                        'authenticator' => $passkey->authenticator,
                        'created_at_diff' => $passkey->created_at->diffForHumans(),
                        'last_used_at_diff' => $passkey->last_used_at?->diffForHumans(),
                    ])
                    ->values()
                    ->all()
                : [],
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ];

        if (Features::canManageTwoFactorAuthentication()) {
            $request->ensureStateIsValid();

            $props['twoFactorEnabled'] = $request->user()->hasEnabledTwoFactorAuthentication();
            $props['requiresConfirmation'] = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

        return Inertia::render('account/Security', $props);
    }

    /**
     * Update the user's password.
     */
    public function update(UpdatePasswordRequest $request, UpdatePassword $updatePassword): RedirectResponse
    {
        $updatePassword->handle(
            $request->user(),
            $request->safe()->string('current_password')->toString(),
            $request->safe()->string('password')->toString(),
        );

        $request->session()->regenerate(true);
        $request->session()->put(EnforceSecurityStamp::KEY, $request->user()->security_stamp);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password updated.')]);

        return back();
    }

    public function logoutOtherSessions(LogoutOtherSessionsRequest $request, LogoutOtherSessions $logout): RedirectResponse
    {
        $logout->handle(
            $request->user(),
            $request->safe()->string('session_password')->toString(),
            $request->session()->getId(),
        );

        $request->session()->put(EnforceSecurityStamp::KEY, $request->user()->security_stamp);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Other sessions logged out.')]);

        return back();
    }
}
