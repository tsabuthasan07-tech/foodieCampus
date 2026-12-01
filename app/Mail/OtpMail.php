<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $otpCode,
        public string $userName,
        public string $userEmail,
        public string $purpose = 'login'
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->purpose === 'reset_password'
            ? "Kode Reset Password FoodieCampus: {$this->otpCode}"
            : "Kode OTP FoodieCampus: {$this->otpCode}";

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp',
        );
    }
}
