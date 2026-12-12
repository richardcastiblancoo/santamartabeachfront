<?php

namespace App\Support;

use Illuminate\Support\Facades\Mail;

/**
 * Correo HTML con la misma forma de uso que tenía PHPMailer en el sitio anterior
 * (addAddress, addReplyTo, addAttachment, Subject, Body, send), enviado con el Mail de Laravel.
 * Así los correos de reservas se mantienen exactamente iguales.
 */
class CorreoSimple
{
    public string $Subject = '';

    public string $Body = '';

    public string $AltBody = '';

    private array $para = [];

    private array $responderA = [];

    private array $adjuntos = [];

    public function addAddress(string $correo, string $nombre = ''): void
    {
        $this->para[] = [$correo, $nombre];
    }

    public function addReplyTo(string $correo, string $nombre = ''): void
    {
        $this->responderA[] = [$correo, $nombre];
    }

    public function addAttachment(string $ruta): void
    {
        $this->adjuntos[] = $ruta;
    }

    /** Envía el correo. Lanza una excepción si falla (igual que PHPMailer con excepciones activadas). */
    public function send(): bool
    {
        $texto = $this->AltBody !== '' ? $this->AltBody : trim(strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $this->Body)));
        Mail::send([], [], function ($m) use ($texto) {
            foreach ($this->para as [$correo, $nombre]) {
                $m->to($correo, $nombre ?: null);
            }
            foreach ($this->responderA as [$correo, $nombre]) {
                if (filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                    $m->replyTo($correo, $nombre ?: null);
                }
            }
            foreach ($this->adjuntos as $ruta) {
                $m->attach($ruta);
            }
            $m->subject($this->Subject)->html($this->Body)->text($texto);
        });

        return true;
    }
}
