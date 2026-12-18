<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoginOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $code,
        public int $expiresInMinutes,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your access code'))
            ->line(__('Use the code below to complete your sign in:'))
            ->line('**'.$this->code.'**')
            ->line(__('This code will expire in :count minutes.', ['count' => $this->expiresInMinutes]))
            ->line(__('If you did not try to sign in, we recommend changing your password.'));
    }
}
