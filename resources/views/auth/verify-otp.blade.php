@extends('layouts.guest')
@section('title', 'Verifikasi OTP — FoodieCampus')

@section('content')
  <div class="auth">
    <div class="auth__panel">
      <a class="brand" href="{{ route('landing') }}">@include('partials.logo')</a>
      <div class="auth__quote">
        <h2>Keamanan akun adalah prioritas.</h2>
        <p>Periksa kotak masuk (atau folder spam) email kamu dan masukkan kode OTP 6 digit untuk mengaktifkan sesi login pembeli.</p>
      </div>
      <div class="small" style="opacity:.45;position:relative;z-index:1">© 2026 FoodieCampus</div>
    </div>
    <div class="auth__form">
      <div class="auth__form-inner">
        <a class="back-btn" href="{{ route('login') }}" style="margin-bottom:16px">{{ icon('arrowLeft', 16) }} Kembali ke login</a>
        <div class="eyebrow">Verifikasi email</div>
        <h1 style="margin-top:4px">Masukkan Kode OTP</h1>
        <p>Kami telah mengirim 6 digit kode ke <b>{{ $email }}</b>. Kode berlaku selama 5 menit{{ $expiresAt ? ' (hingga '.$expiresAt.')' : '' }}.</p>

        @if (session('mail_error'))
          <div class="alert alert--red" style="margin-bottom:16px">
            {{ icon('alert', 16) }}
            <span><b>Pengiriman Email Gagal:</b> {{ session('mail_error') }}</span>
          </div>
        @endif

        <form method="POST" action="{{ route('otp.verify') }}">
          @csrf
          <div class="field">
            <label class="label" for="otp-box-0" style="text-align:center">Kode OTP (6 digit)</label>
            <x-otp-input name="otp_code" :value="old('otp_code', $prefillCode ?? '')" :has-error="$errors->has('otp_code')" id-prefix="verify-otp" />
            @error('otp_code')<div class="hint center" style="color:var(--red);margin-top:6px">{{ $message }}</div>@enderror
          </div>
          <button class="btn btn--block btn--lg mt-16" type="submit">Verifikasi &amp; Masuk</button>
        </form>

        <form method="POST" action="{{ route('otp.resend') }}" class="mt-16">
          @csrf
          <button class="btn btn--outline btn--block" type="submit" data-resend-countdown="{{ session('otp_resent') ? 60 : 30 }}" data-resend-label="Kirim Ulang Kode OTP">
            Kirim Ulang Kode OTP
          </button>
        </form>
      </div>
    </div>
  </div>
@endsection
