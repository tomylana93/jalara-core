<?php

declare(strict_types=1);

namespace App\Notifications\Account;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailChangeNotice extends Notification
{
    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Email change requested'))
            ->line(__('Someone requested a change to the email address on your account.'))
            ->line(__('If you did not request this change, contact your administrator.'));
    }
}
