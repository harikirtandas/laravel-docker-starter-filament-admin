<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email de invitación con el link para elegir la contraseña. Sale por la cola,
 * en el idioma del usuario (User::preferredLocale()).
 */
class UserInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $url,
        public readonly int $days,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $institution = (string) config('app.name');

        return (new MailMessage)
            ->subject(__('invitations.mail.subject', ['institution' => $institution]))
            ->greeting(__('invitations.mail.greeting'))
            ->line(__('invitations.mail.intro', ['institution' => $institution]))
            ->action(__('invitations.mail.action'), $this->url)
            ->line(__('invitations.mail.expires', ['days' => $this->days]))
            ->line(__('invitations.mail.ignore'));
    }
}
