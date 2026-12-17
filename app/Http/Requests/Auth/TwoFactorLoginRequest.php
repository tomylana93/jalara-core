<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Auth\BlockedAccount;
use App\Enums\Identity\UserStatus;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse;
use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest as FortifyTwoFactorLoginRequest;
use Override;

class TwoFactorLoginRequest extends FortifyTwoFactorLoginRequest
{
    #[Override]
    public function hasChallengedUser(): bool
    {
        return $this->retrieveChallengedUser() instanceof User;
    }

    #[Override]
    public function challengedUser(): User
    {
        return $this->challengedUser ??= $this->retrieveChallengedUser()
            ?? throw new HttpResponseException(resolve(FailedTwoFactorLoginResponse::class)->toResponse($this));
    }

    #[Override]
    public function hasValidCode(): bool
    {
        if (! parent::hasValidCode()) {
            return false;
        }

        $this->ensureAccountIsActive();

        return true;
    }

    #[Override]
    public function validRecoveryCode(): ?string
    {
        $code = parent::validRecoveryCode();

        if ($code !== null) {
            $this->ensureAccountIsActive();
        }

        return $code;
    }

    private function retrieveChallengedUser(): ?User
    {
        $stamp = $this->session()->get('login.security_stamp');

        if (! is_string($stamp) || ! $this->session()->has('login.id')) {
            return null;
        }

        $query = User::query()->whereKey($this->session()->get('login.id'));

        // The POST transaction holds this lock through Fortify's recovery-code replacement and login.
        $user = ($this->isMethod('POST') ? $query->lockForUpdate() : $query)->first();

        if ($user === null || ! $user->hasEnabledTwoFactorAuthentication() ||
            ($user->status === UserStatus::Active && $stamp !== $user->security_stamp)) {
            return null;
        }

        return $user;
    }

    private function ensureAccountIsActive(): void
    {
        $this->session()->forget('login.security_stamp');

        if ($this->challengedUser()->status !== UserStatus::Active) {
            $this->session()->forget('login.remember');

            throw ValidationException::withMessages(['email' => __(BlockedAccount::MESSAGE)])
                ->redirectTo(route('login'));
        }
    }
}
