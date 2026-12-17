<?php

namespace App\Mail;

use App\Models\Event; // Event — модель мероприятия, таблица events
use Illuminate\Bus\Queueable; // Queueable — позволяет отправить задачу в очередь
use Illuminate\Contracts\Queue\ShouldQueue; // ShouldQueue — отправлять через очередь, а не сразу
use Illuminate\Mail\Mailable; // Mailable — базовый класс письма
use Illuminate\Mail\Mailables\Content; // Content — содержимое письма (шаблон)
use Illuminate\Mail\Mailables\Envelope; // Envelope — конверт письма (тема, получатель)
use Illuminate\Queue\SerializesModels; // SerializesModels — правильно сохраняет модели при постановке в очередь

/** Письмо об отмене мероприятия — отправляется через очередь (database) */
class EventCancelledMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels; // трейты: Queueable — постановка в очередь; SerializesModels — сохранение моделей в очереди

    /** Зависимости внедряются контейнером Laravel автоматически. */
    public function __construct(
        public Event $event,
        public string $recipientName,
    ) {}

    /** Тема письма. */
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Мероприятие «'.$this->event->title.'» отменено');
    }

    /** Шаблон письма и данные для него. */
    public function content(): Content
    {
        return new Content(view: 'mail.event-cancelled');
    }
}
