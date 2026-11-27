<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NotificationMail extends Mailable
{
    use Queueable;

    /** @param  array<string, mixed>  $payload */
    public function __construct(
        public string $judul,
        public string $isi,
        public array $payload = [],
        public ?string $namaPenerima = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[ASDrive] '.$this->judul);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notification', text: 'emails.notification_text');
    }
}
