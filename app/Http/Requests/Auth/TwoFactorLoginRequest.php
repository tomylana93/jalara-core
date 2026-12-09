<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Exceptions\HttpResponseException;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse;
use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest as FortifyTwoFactorLoginRequest;
use Override;

/**
 * Resolves the pending two-factor user through the guard's user provider instead of the bare model,
 * so an account that stops being active mid-challenge is rejected before any code or recovery code
 * is checked, events fire or a session is established.
 */
class TwoFactorLoginRequest extends FortifyTwoFactorLoginRequest
{
    /**
     * Determine if there is an active challenged user in the current session.
     */
    #[Override]
    public function hasChallengedUser(): bool
    {
        return $this->challengedUser !== null || $this->retrieveChallengedUser() instanceof Authenticatable;
    }

    /**
     * Get the active user that is attempting the two-factor challenge.
     */
    #[Override]
    public function challengedUser(): Authenticatable
    {
        return $this->challengedUser ??= $this->retrieveChallengedUser()
            ?? throw new HttpResponseException(resolve(FailedTwoFactorLoginResponse::class)->toResponse($this));
    }

    /**
     * Retrieve the pending user through the guard's (active-only) user provider.
     */
    private function retrieveChallengedUser(): ?Authenticatable
    {
        $id = $this->session()->get('login.id');

        /** @var SessionGuard $guard Fortify binds its stateful guard; the web guard is session based. */
        $guard = resolve(StatefulGuard::class);

        return $id === null ? null : $guard->getProvider()->retrieveById($id);
    }
}
