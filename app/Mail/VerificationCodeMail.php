<?php

namespace App\Mail;

use App\Models\EmailVerificationCode;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerificationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $code,
        public readonly int $minutes,
        public readonly string $purpose = EmailVerificationCode::PURPOSE_REGISTER,
    ) {}

    public function isPasswordReset(): bool
    {
        return $this->purpose === EmailVerificationCode::PURPOSE_PASSWORD_RESET;
    }

    public function envelope(): Envelope
    {
        // El código en el asunto permite copiarlo desde la notificación del teléfono.
        return new Envelope(subject: $this->isPasswordReset()
            ? "{$this->code} es tu código para restablecer tu contraseña"
            : "{$this->code} es tu código de ".config('app.name'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.verification-code',
            text: 'mail.verification-code-text',
            with: ['isPasswordReset' => $this->isPasswordReset()],
        );
    }
}
