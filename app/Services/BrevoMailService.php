<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class BrevoMailService
{
    public const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    /**
     * Kirim email transaksional melalui Brevo HTTP API v3.
     * Mengembalikan null jika berhasil, atau pesan error Bahasa Indonesia jika gagal.
     */
    public function sendHtml(
        string $recipientEmail,
        string $recipientName,
        string $subject,
        string $htmlContent,
        array $context = []
    ): ?string {
        $apiKey = trim((string) config('services.brevo.key', ''));
        $senderEmail = trim((string) config('mail.from.address', ''));
        $senderName = trim((string) config('mail.from.name', config('app.name', 'FoodieCampus')));

        if ($apiKey === '') {
            Log::error('Brevo API key belum dikonfigurasi (services.brevo.key kosong).', $context + [
                'recipient' => $recipientEmail,
            ]);

            return 'Layanan pengiriman email OTP belum dikonfigurasi. Pastikan BREVO_API_KEY sudah diisi pada environment aplikasi.';
        }

        if ($senderEmail === '') {
            Log::error('Alamat pengirim email belum dikonfigurasi (mail.from.address kosong).', $context + [
                'recipient' => $recipientEmail,
            ]);

            return 'Alamat pengirim email (MAIL_FROM_ADDRESS) belum dikonfigurasi.';
        }

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'api-key' => $apiKey,
                    'accept' => 'application/json',
                    'content-type' => 'application/json',
                ])
                ->post(self::ENDPOINT, [
                    'sender' => [
                        'name' => $senderName !== '' ? $senderName : 'FoodieCampus',
                        'email' => $senderEmail,
                    ],
                    'to' => [
                        [
                            'email' => $recipientEmail,
                            'name' => $recipientName !== '' ? $recipientName : $recipientEmail,
                        ],
                    ],
                    'subject' => $subject,
                    'htmlContent' => $htmlContent,
                ]);

            if ($response->successful()) {
                return null;
            }

            $apiMessage = (string) ($response->json('message') ?? $response->body());
            Log::error('Gagal mengirim email melalui Brevo API.', $context + [
                'recipient' => $recipientEmail,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            return 'Pengiriman email OTP ke '.$recipientEmail.' gagal (HTTP '.$response->status().'). '
                .($apiMessage !== '' ? $apiMessage : 'Silakan coba lagi beberapa saat.');
        } catch (Throwable $e) {
            Log::error('Exception saat menghubungi Brevo API: '.$e->getMessage(), $context + [
                'recipient' => $recipientEmail,
            ]);

            return 'Pengiriman email OTP ke '.$recipientEmail.' gagal karena kendala koneksi ke layanan email: '.$e->getMessage();
        }
    }

    /**
     * Render template emails.otp dan kirim melalui Brevo HTTP API.
     */
    public function sendOtp(
        string $recipientEmail,
        string $recipientName,
        string $otpCode,
        string $purpose = 'register',
        array $context = []
    ): ?string {
        $subject = $purpose === 'reset_password'
            ? "Kode Reset Password FoodieCampus: {$otpCode}"
            : "Kode OTP FoodieCampus: {$otpCode}";

        $htmlContent = view('emails.otp', [
            'otpCode' => $otpCode,
            'userName' => $recipientName,
            'userEmail' => $recipientEmail,
            'purpose' => $purpose,
        ])->render();

        return $this->sendHtml($recipientEmail, $recipientName, $subject, $htmlContent, $context + [
            'purpose' => $purpose,
        ]);
    }
}
