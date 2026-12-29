<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MensajeContactoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $datos) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nuevo contacto: ' . ($this->datos['asunto'] ?: 'Consulta general'),
            replyTo: [
                new Address($this->datos['email'], $this->datos['nombre']),
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contacto',
        );
    }
}