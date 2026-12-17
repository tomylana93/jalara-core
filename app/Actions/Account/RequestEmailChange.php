<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Models\User;
use App\Notifications\Account\ConfirmNewEmail;
use App\Notifications\Account\EmailChangeNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

final readonly class RequestEmailChange
{
    public function __construct(private VerifyAccountPassword $verifyPassword) {}

    public function handle(User $actor, string $email, #[SensitiveParameter] string $password): void
    {
        $email = Str::lower($email);

        DB::transaction(function () use ($actor, $email, $password): void {
            $this->verifyPassword->handle($actor, $password, 'current_password');

            if (User::query()->whereRaw('lower(email) = ?', [$email])->exists()) {
                throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => 'email'])]);
            }

            $actor->pending_email = $email;
            $actor->save();
        });

        Notification::route('mail', $email)->notify(new ConfirmNewEmail($actor->id, hash('sha256', $email)));
        Notification::route('mail', $actor->email)->notify(new EmailChangeNotice);
    }
}
