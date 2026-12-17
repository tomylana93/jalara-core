<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Actions\Account\ConfirmEmailChange;
use App\Actions\Account\DeactivateAccount;
use App\Actions\Account\RequestEmailChange;
use App\Actions\Account\UpdateProfile;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceSecurityStamp;
use App\Http\Requests\Account\DeactivateAccountRequest;
use App\Http\Requests\Account\RequestEmailChangeRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('account/Profile', [
            'mustVerifyEmail' => ! $request->user()->hasVerifiedEmail(),
            'pendingEmail' => $request->user()->pending_email,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(UpdateProfileRequest $request, UpdateProfile $updateProfile): RedirectResponse
    {
        $updateProfile->handle(
            $request->user(),
            $request->safe()->string('name')->toString(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    public function requestEmailChange(RequestEmailChangeRequest $request, RequestEmailChange $changeEmail): RedirectResponse
    {
        $changeEmail->handle(
            $request->user(),
            $request->safe()->string('email')->toString(),
            $request->safe()->string('current_password')->toString(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Check your new email address for a confirmation link.')]);

        return to_route('profile.edit');
    }

    public function confirmEmailChange(Request $request, User $user, string $hash, ConfirmEmailChange $confirmEmail): RedirectResponse
    {
        $actor = $request->user();
        $isCurrentUser = $actor instanceof User && $actor->id === $user->id;
        $destination = $actor === null ? 'login' : 'profile.edit';

        try {
            $keptSession = $confirmEmail->handle(
                $user,
                $hash,
                $isCurrentUser ? $request->session()->getId() : null,
                $isCurrentUser ? $actor->security_stamp : null,
            );
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route($destination));
        }

        if ($keptSession) {
            $request->session()->put(EnforceSecurityStamp::KEY, $user->security_stamp);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Email address updated.')]);

        return to_route($destination);
    }

    /**
     * Deactivate the user's own account and end their session.
     */
    public function deactivate(DeactivateAccountRequest $request, DeactivateAccount $deactivateAccount): RedirectResponse
    {
        $deactivateAccount->handle($request->user(), $request->safe()->string('password')->toString());

        Auth::guard('web')->logoutCurrentDevice();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();

        return to_route('login')->with('status', __('Your account has been deactivated.'));
    }
}
