<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Venta;

class EstatusPedidoActualizado extends Mailable
{
    use Queueable, SerializesModels;
    public function __construct(public Venta $venta) {}

    public function envelope(): Envelope
    {
        $estatus = $this->venta->estatusVenta?->nombre ?? 'Actualizado';

        return new Envelope(
            subject: "Actualización de tu pedido {$this->venta->folio}: {$estatus}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.estatus-pedido',
        );
    }
}
