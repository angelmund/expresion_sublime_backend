<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\MensajeContactoMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ContactoController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate(
            [
                'nombre'   => 'required|string|max:255',
                'email'    => [
                    'nullable',
                    'required_without:telefono',
                    'email',
                    'regex:/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/',
                ],
                'telefono' => [
                    'nullable',
                    'required_without:email',
                    'regex:/^\d{10}$/',
                ],
                'asunto'   => 'nullable|string|max:255',
                'mensaje'  => 'required|string|max:2000',
            ],
            [
                'email.required_without'    => 'Debes ingresar un correo electrónico o un número de teléfono / WhatsApp.',
                'telefono.required_without' => 'Debes ingresar un correo electrónico o un número de teléfono / WhatsApp.',
                'email.email'               => 'El correo electrónico no tiene un formato válido.',
                'email.regex'               => 'El correo electrónico debe incluir un dominio válido (ej. usuario@gmail.com).',
                'telefono.regex'            => 'El teléfono / WhatsApp debe tener exactamente 10 dígitos.',
            ]
        );

        $destino = config('mail.contacto_to', env('MAIL_TO_CONTACTO'));

        if (!empty($destino) && filter_var($destino, FILTER_VALIDATE_EMAIL)) {
            try {
                Mail::to($destino)->send(new MensajeContactoMail($validated));
            } catch (\Throwable $e) {
                Log::warning('No se pudo enviar el correo de contacto al admin: ' . $e->getMessage());
            }
        }

        if ($request->filled('email') && filter_var($request->email, FILTER_VALIDATE_EMAIL)) {
            try {
                Mail::to($request->email)->send(new MensajeContactoMail($validated, true));
            } catch (\Throwable $e) {
                Log::warning('No se pudo enviar el correo de confirmación al cliente: ' . $e->getMessage());
            }
        }

        return response()->json([
            'status'  => true,
            'message' => 'Mensaje enviado correctamente. Te responderemos pronto.',
        ], 200);
    }
}