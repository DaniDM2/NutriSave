<?php

declare(strict_types=1);

namespace App\Infrastructure\Mail;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class RegistrationCapReachedNotification extends Notification
{
    public function __construct(
        public int $maxUsers,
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
        return (new MailMessage)
            ->subject('Cupo de usuarios alcanzado')
            ->line("NutriSave ha alcanzado el cupo máximo de {$this->maxUsers} usuarios.")
            ->line('El registro público queda cerrado hasta que se libere una plaza.');
    }
}
