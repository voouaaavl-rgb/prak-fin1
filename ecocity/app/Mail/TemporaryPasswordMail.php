<?php

namespace App\Mail;

use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Bus\Queueable; // Queueable — позволяет отправить задачу в очередь
use Illuminate\Mail\Mailable; // Mailable — базовый класс письма
use Illuminate\Mail\Mailables\Content; // Content — содержимое письма (шаблон)
use Illuminate\Mail\Mailables\Envelope; // Envelope — конверт письма (тема, получатель)
use Illuminate\Queue\SerializesModels; // SerializesModels — правильно сохраняет модели при постановке в очередь

/**
 * Временный пароль после одобрения заявки волонтёра.
 * Пароль передаётся только в письмо и нигде не сохраняется в открытом виде.
 */
class TemporaryPasswordMail extends Mailable
{
    use Queueable, SerializesModels; // трейты: Queueable — постановка в очередь; SerializesModels — сохранение моделей в очереди

    /** Зависимости внедряются контейнером Laravel автоматически. */
    public function __construct(public User $user, public string $temporaryPassword) {}

    /** Тема письма. */
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EcoCity: ваша заявка волонтёра одобрена');
    }

    /** Шаблон письма и данные для него. */
    public function content(): Content
    {
        return new Content(view: 'mail.temporary-password');
    }
}
