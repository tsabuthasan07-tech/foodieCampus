<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RoleMiddleware;
use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route(RoleMiddleware::homeRoute(Auth::user()->role));
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = User::where('email', mb_strtolower(trim($data['email'])))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi salah.']);
        }

        // Admin dan Penjual terverifikasi langsung masuk ke dashboard masing-masing tanpa OTP pembeli
        if ($user->role === 'admin' || $user->isApprovedSeller()) {
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->route(RoleMiddleware::homeRoute($user->role))
                ->with('toast', ['msg' => 'Selamat datang, '.$user->shortName().'!', 'ok' => true]);
        }

        // Pembeli (role === 'buyer'): wajib verifikasi OTP 6 digit ke email terlebih dahulu
        return $this->issueOtpAndRedirect($request, $user, $request->boolean('remember'));
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route(RoleMiddleware::homeRoute(Auth::user()->role));
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9._-]+$/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Nama pengguna wajib diisi.',
            'username.min' => 'Nama pengguna minimal 3 karakter.',
            'username.regex' => 'Nama pengguna hanya boleh berisi huruf, angka, titik, strip, atau underscore.',
            'username.unique' => 'Nama pengguna sudah digunakan.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = mb_strtolower(trim($data['email']));

        $user = User::create([
            'name' => trim($data['name']),
            'username' => mb_strtolower(trim($data['username'])),
            'email' => $email,
            'nim' => null,
            'password' => $data['password'],
            'role' => 'buyer',
            'is_verified' => false,
            'seller_verification_status' => 'none',
            'strike_count' => 0,
            'cod_allowed' => true,
        ]);

        return $this->issueOtpAndRedirect($request, $user, remember: false, isRegistration: true);
    }

    public function showVerifyOtp(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route(RoleMiddleware::homeRoute(Auth::user()->role));
        }

        $queryCode = preg_replace('/\D/', '', (string) $request->query('code', ''));
        $prefillCode = strlen($queryCode) === 6 ? $queryCode : null;

        $userId = $request->session()->get('otp_user_id');
        $user = $userId ? User::find($userId) : null;

        // Pulihkan sesi OTP otomatis saat pengguna membuka tautan "Salin kode" di tab baru dari email
        if (! $user && $prefillCode !== null) {
            $emailParam = mb_strtolower(trim((string) $request->query('email', '')));
            if ($emailParam !== '') {
                $candidate = User::where('email', $emailParam)->first();
                if (
                    $candidate
                    && $candidate->otp_code
                    && $candidate->otp_expires_at
                    && now()->lessThanOrEqualTo($candidate->otp_expires_at)
                    && hash_equals((string) $candidate->otp_code, $prefillCode)
                ) {
                    $request->session()->put('otp_user_id', $candidate->id);
                    $user = $candidate;
                }
            }
        }

        if (! $user) {
            return redirect()->route('login')
                ->with('toast', ['msg' => 'Sesi verifikasi OTP tidak ditemukan atau kode sudah kedaluwarsa. Silakan masuk kembali.', 'ok' => false]);
        }

        return view('auth.verify-otp', [
            'email' => $user->email,
            'name' => $user->name,
            'expiresAt' => $user->otp_expires_at?->format('H:i:s'),
            'prefillCode' => $prefillCode,
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $data = $request->validate([
            'otp_code' => ['required', 'digits:6'],
        ], [
            'otp_code.required' => 'Kode OTP 6 digit wajib diisi.',
            'otp_code.digits' => 'Kode OTP harus berupa 6 digit angka.',
        ]);

        $userId = $request->session()->get('otp_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user) {
            return redirect()->route('login')
                ->with('toast', ['msg' => 'Sesi OTP berakhir. Silakan masuk kembali.', 'ok' => false]);
        }

        if (! $user->otp_code || ! $user->otp_expires_at || now()->greaterThan($user->otp_expires_at)) {
            return back()->withErrors([
                'otp_code' => 'Kode OTP sudah kedaluwarsa. Klik "Kirim Ulang Kode OTP" untuk mendapatkan kode baru.',
            ]);
        }

        if (! hash_equals((string) $user->otp_code, (string) $data['otp_code'])) {
            return back()->withErrors([
                'otp_code' => 'Kode OTP tidak sesuai. Periksa kembali email kamu.',
            ]);
        }

        $user->update([
            'otp_code' => null,
            'otp_expires_at' => null,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);

        $remember = (bool) $request->session()->pull('otp_remember', false);
        $request->session()->forget('otp_user_id');

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->route('buyer.home')
            ->with('toast', ['msg' => 'Verifikasi berhasil! Selamat datang, '.$user->shortName().'!', 'ok' => true]);
    }

    public function resendOtp(Request $request)
    {
        $userId = $request->session()->get('otp_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user) {
            return redirect()->route('login')
                ->with('toast', ['msg' => 'Sesi OTP tidak ditemukan. Silakan masuk kembali.', 'ok' => false]);
        }

        $mailError = $this->generateAndSendOtp($user);

        if ($mailError !== null) {
            return back()->with('mail_error', $mailError)
                ->with('toast', ['msg' => 'Gagal mengirim email OTP. Periksa konfigurasi SMTP.', 'ok' => false]);
        }

        return back()->with('toast', [
            'msg' => 'Kode OTP baru telah dikirim ke '.$user->email.' (berlaku 5 menit).',
            'ok' => true,
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }

    protected function issueOtpAndRedirect(Request $request, User $user, bool $remember = false, bool $isRegistration = false)
    {
        $mailError = $this->generateAndSendOtp($user);

        $request->session()->put('otp_user_id', $user->id);
        $request->session()->put('otp_remember', $remember);

        if ($mailError !== null) {
            return redirect()->route('otp.show')
                ->with('mail_error', $mailError)
                ->with('toast', ['msg' => 'Gagal mengirim email OTP. Periksa konfigurasi SMTP.', 'ok' => false]);
        }

        $msg = $isRegistration
            ? 'Pendaftaran berhasil! Masukkan kode OTP 6 digit yang dikirim ke '.$user->email.'.'
            : 'Kode OTP 6 digit telah dikirim ke '.$user->email.' (berlaku 5 menit).';

        return redirect()->route('otp.show')->with('toast', ['msg' => $msg, 'ok' => true]);
    }

    /**
     * Membuat OTP 6 digit (berlaku 5 menit) dan mengirimkannya lewat Mailable OtpMail.
     * Mengembalikan pesan error string jika pengiriman SMTP gagal, atau null jika sukses.
     */
    protected function generateAndSendOtp(User $user): ?string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->update([
            'otp_code' => $code,
            'otp_expires_at' => now()->addMinutes(5),
        ]);

        try {
            Mail::to($user->email)->send(new OtpMail($code, $user->name, $user->email));

            return null;
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email OTP via SMTP: '.$e->getMessage(), [
                'user_id' => $user->id,
                'email' => $user->email,
            ]);

            return 'Pengiriman email OTP ke '.$user->email.' gagal dilakukan. Periksa pengaturan SMTP di file .env (MAIL_MAILER, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD): '.$e->getMessage();
        }
    }

    /* ----------------------------- Lupa Password (OTP Email) ----------------------------- */

    public function showForgotPassword()
    {
        if (Auth::check()) {
            return redirect()->route(RoleMiddleware::homeRoute(Auth::user()->role));
        }

        return view('auth.forgot-password');
    }

    public function sendResetOtp(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email', '')))]);

        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.exists' => 'Email tidak terdaftar di FoodieCampus.',
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();
        $mailError = $this->issueResetOtp($user);

        $request->session()->put('password_reset_email', $user->email);

        if ($mailError !== null) {
            return redirect()->route('password.reset')
                ->with('mail_error', $mailError)
                ->with('toast', ['msg' => 'Gagal mengirim email OTP reset password. Periksa konfigurasi SMTP.', 'ok' => false]);
        }

        return redirect()->route('password.reset')->with('toast', [
            'msg' => 'Kode OTP 6 digit telah dikirim ke '.$user->email.' (berlaku 5 menit).',
            'ok' => true,
        ]);
    }

    public function showResetPassword(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route(RoleMiddleware::homeRoute(Auth::user()->role));
        }

        $email = (string) $request->session()->get('password_reset_email', '');
        if ($email === '') {
            return redirect()->route('password.request')
                ->with('toast', ['msg' => 'Masukkan emailmu terlebih dahulu untuk meminta kode OTP reset password.', 'ok' => false]);
        }

        $record = DB::table('password_reset_otps')
            ->where('email', $email)
            ->orderByDesc('id')
            ->first();

        $expiresAt = $record && ! empty($record->expires_at)
            ? \Carbon\Carbon::parse($record->expires_at)->timezone('Asia/Jakarta')->format('H.i').' WIB'
            : null;

        return view('auth.reset-password', [
            'email' => $email,
            'expiresAt' => $expiresAt,
        ]);
    }

    public function resendResetOtp(Request $request)
    {
        $email = (string) $request->session()->get('password_reset_email', '');
        if ($email === '') {
            return redirect()->route('password.request');
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            $request->session()->forget('password_reset_email');

            return redirect()->route('password.request')
                ->withErrors(['email' => 'Email tidak terdaftar di FoodieCampus.']);
        }

        $mailError = $this->issueResetOtp($user);
        if ($mailError !== null) {
            return redirect()->route('password.reset')
                ->with('mail_error', $mailError)
                ->with('reset_otp_resent', true)
                ->with('toast', ['msg' => 'Gagal mengirim ulang OTP reset password.', 'ok' => false]);
        }

        return redirect()->route('password.reset')
            ->with('reset_otp_resent', true)
            ->with('toast', ['msg' => 'Kode OTP baru telah dikirim ke '.$user->email.'.', 'ok' => true]);
    }

    public function resetPassword(Request $request)
    {
        $email = (string) $request->session()->get('password_reset_email', '');
        if ($email === '') {
            return redirect()->route('password.request')
                ->with('toast', ['msg' => 'Sesi reset password habis. Silakan masukkan emailmu lagi.', 'ok' => false]);
        }

        $request->merge([
            'otp' => preg_replace('/\D/', '', (string) $request->input('otp', '')),
        ]);

        $data = $request->validate([
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'otp.required' => 'Kode OTP 6 digit wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari tepat 6 angka.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $record = DB::table('password_reset_otps')
            ->where('email', $email)
            ->orderByDesc('id')
            ->first();

        if (! $record) {
            return back()->withErrors(['otp' => 'Kode OTP tidak ditemukan. Silakan kirim ulang kode OTP.']);
        }

        if (now()->greaterThan(\Carbon\Carbon::parse($record->expires_at))) {
            return back()->withErrors(['otp' => 'Kode OTP sudah kedaluwarsa. Klik "Kirim Ulang Kode OTP" untuk meminta kode baru.']);
        }

        if ((int) $record->attempts >= 5) {
            return back()->withErrors(['otp' => 'Batas 5 kali percobaan OTP terlampaui. Silakan kirim ulang kode OTP baru.']);
        }

        if (! Hash::check($data['otp'], $record->otp_hash)) {
            DB::table('password_reset_otps')
                ->where('id', $record->id)
                ->increment('attempts');

            $remaining = max(0, 5 - ((int) $record->attempts + 1));

            return back()->withErrors([
                'otp' => $remaining > 0
                    ? "Kode OTP salah. Sisa {$remaining} percobaan lagi."
                    : 'Kode OTP salah dan batas percobaan habis. Silakan kirim ulang kode OTP baru.',
            ]);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            $request->session()->forget('password_reset_email');

            return redirect()->route('password.request')
                ->withErrors(['email' => 'Akun tidak ditemukan.']);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
        ])->save();

        DB::table('password_reset_otps')->where('email', $email)->delete();
        $request->session()->forget('password_reset_email');

        return redirect()->route('login')
            ->with('status', 'Password berhasil diubah! Silakan masuk dengan password baru Anda.')
            ->with('toast', ['msg' => 'Password berhasil diubah! Silakan masuk dengan password baru Anda.', 'ok' => true]);
    }

    protected function issueResetOtp(User $user): ?string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_otps')->where('email', $user->email)->delete();
        DB::table('password_reset_otps')->insert([
            'email' => $user->email,
            'otp_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
            'created_at' => now(),
        ]);

        try {
            Mail::to($user->email)->send(new OtpMail($code, $user->name, $user->email, 'reset_password'));

            return null;
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email OTP reset password via SMTP: '.$e->getMessage(), [
                'user_id' => $user->id,
                'email' => $user->email,
            ]);

            return 'Pengiriman email OTP ke '.$user->email.' gagal dilakukan. Periksa pengaturan SMTP di file .env: '.$e->getMessage();
        }
    }
}
