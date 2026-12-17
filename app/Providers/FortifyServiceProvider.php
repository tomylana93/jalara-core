<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Identity\RevokeUserSessions;
use App\Auth\AuthenticatePassword;
use App\Auth\BlockedAccount;
use App\Enums\Identity\UserStatus;
use App\Http\Middleware\EnforceSecurityStamp;
use App\Http\Requests\Auth\TwoFactorLoginRequest;
use App\Http\Responses\LogoutResponse;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest as FortifyTwoFactorLoginRequest;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Events\PasskeyDeleted;
use Laravel\Passkeys\Exceptions\InvalidPasskeyException;
use Laravel\Passkeys\Passkeys;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FortifyTwoFactorLoginRequest::class, TwoFactorLoginRequest::class);
        $this->app->bind(LogoutResponseContract::class, LogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureSessionRevocation();
        $this->configurePasskeys();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::authenticateUsing(new AuthenticatePassword);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Only active accounts may sign in with a passkey.
     */
    private function configurePasskeys(): void
    {
        Passkeys::authorizeLoginUsing(function (Request $request, PasskeyUser $user): bool {
            if (! $user instanceof User) {
                return false;
            }

            if ($user->status !== UserStatus::Active) {
                throw InvalidPasskeyException::make(__(BlockedAccount::MESSAGE));
            }

            return true;
        });
    }

    private function configureSessionRevocation(): void
    {
        Event::listen(function (Login $event): void {
            if ($event->user instanceof User && $event->guard === 'web' && request()->hasSession()) {
                request()->session()->put(EnforceSecurityStamp::KEY, $event->user->security_stamp);
            }
        });

        Event::listen(function (PasswordReset $event): void {
            if ($event->user instanceof User) {
                resolve(RevokeUserSessions::class)->handle($event->user);
            }
        });

        Event::listen(function (TwoFactorAuthenticationDisabled|RecoveryCodesGenerated|PasskeyDeleted $event): void {
            $user = $event->user;

            if ($user instanceof User) {
                $actor = request()->hasSession() ? request()->user() : null;
                $isCurrentUser = $actor instanceof User && $actor->id === $user->id;
                $keptSession = resolve(RevokeUserSessions::class)->handle(
                    $user,
                    $isCurrentUser ? request()->session()->getId() : null,
                    $isCurrentUser ? $actor->security_stamp : null,
                );

                if ($keptSession) {
                    request()->session()->put(EnforceSecurityStamp::KEY, $user->security_stamp);
                }
            }
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'canRegister' => Features::enabled(Features::registration()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn () => Inertia::render('auth/Register', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('password-reset', fn (Request $request): Limit => Limit::perMinute(5)->by(
            $request->route()?->getName().'|'.Str::lower($request->string(Fortify::email(), strict: true)->trim()->toString()).'|'.$request->ip(),
        ));

        RateLimiter::for('registration', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('account-write', fn (Request $request): Limit => Limit::perMinute(6)->by(
            $request->route()?->getName().'|'.($request->user()?->getAuthIdentifier() ?? $request->ip()),
        ));

        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by($request->session()->get('login.id')));

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', fn (Request $request) => Limit::perMinute(10)->by(
            ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
        ));
    }
}
