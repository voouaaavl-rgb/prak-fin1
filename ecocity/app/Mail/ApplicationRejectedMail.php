<?php

namespace App\Mail;

use App\Models\VolunteerApplication; // VolunteerApplication — модель заявки волонтёра с сайта, таблица volunteer_applications
use Illuminate\Bus\Queueable; // Queueable — позволяет отправить задачу в очередь
use Illuminate\Mail\Mailable; // Mailable — базовый класс письма
use Illuminate\Mail\Mailables\Content; // Content — содержимое письма (шаблон)
use Illuminate\Mail\Mailables\Envelope; // Envelope — конверт письма (тема, получатель)
use Illuminate\Queue\SerializesModels; // SerializesModels — правильно сохраняет модели при постановке в очередь

/** Письмо заявителю об отклонении заявки волонтёра. */
class ApplicationRejectedMail extends Mailable
{
    use Queueable, SerializesModels; // трейты: Queueable — постановка в очередь; SerializesModels — сохранение моделей в очереди

    /** Зависимости внедряются контейнером Laravel автоматически. */
    public function __construct(public VolunteerApplication $application) {}

    /** Тема письма. */
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EcoCity: решение по заявке волонтёра №'.$this->application->id);
    }

    /** Шаблон письма и данные для него. */
    public function content(): Content
    {
        return new Content(view: 'mail.application-rejected');
    }
}
