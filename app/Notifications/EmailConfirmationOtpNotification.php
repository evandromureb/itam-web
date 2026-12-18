<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailConfirmationOtpNotification extends Notification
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
            ->subject(__('Your email confirmation code'))
            ->line(__('Use the code below to confirm your email address:'))
            ->line('**'.$this->code.'**')
            ->line(__('This code will expire in :count minutes.', ['count' => $this->expiresInMinutes]))
            ->line(__('If you did not create an account, no further action is required.'));
    }
}
