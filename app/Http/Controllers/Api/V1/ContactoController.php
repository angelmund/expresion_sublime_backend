<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\MensajeContactoMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactoController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre'  => ['required', 'string', 'max:120'],
            'email'   => ['required', 'email', 'max:150'],
            'asunto'  => ['nullable', 'string', 'max:150'],
            'mensaje' => ['required', 'string', 'max:2000'],
        ], [
            'nombre.required'  => 'Tu nombre es obligatorio.',
            'email.required'   => 'Tu correo electrónico es obligatorio.',
            'email.email'      => 'Ingresa un correo electrónico válido.',
            'mensaje.required' => 'Por favor escribe tu mensaje.',
        ]);

        $destino = config('mail.contacto_to', env('MAIL_TO_CONTACTO'));

        Mail::to($destino)->send(new MensajeContactoMail($validated));

        return response()->json([
            'status'  => true,
            'message' => 'Mensaje enviado correctamente. Te responderemos pronto.',
        ], 200);
    }
}