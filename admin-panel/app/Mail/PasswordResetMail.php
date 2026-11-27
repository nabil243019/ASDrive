<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PasswordResetMail extends Mailable
{
    public function __construct(public string $nama, public string $tautan, public int $menit) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[ASDrive] Atur ulang kata sandi');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.password_reset', text: 'emails.password_reset_text');
    }
}
