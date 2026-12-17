<?php

declare(strict_types=1);

namespace App\Notifications\Account;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class ConfirmNewEmail extends Notification
{
    public function __construct(private readonly string $userId, private readonly string $emailHash) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Confirm your new email address'))
            ->line(__('Confirm this address to use it to sign in. This link expires in 60 minutes.'))
            ->action(__('Confirm email change'), URL::temporarySignedRoute('profile.email.confirm', now()->addHour(), [
                'user' => $this->userId,
                'hash' => $this->emailHash,
            ]));
    }
}
