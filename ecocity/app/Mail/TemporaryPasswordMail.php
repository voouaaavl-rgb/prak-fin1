<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Временный пароль после одобрения заявки волонтёра.
 * Пароль передаётся только в письмо и нигде не сохраняется в открытом виде.
 */
class TemporaryPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public string $temporaryPassword) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EcoCity: ваша заявка волонтёра одобрена');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.temporary-password');
    }
}
