@extends('layouts.guest')
@section('title', 'Daftar — FoodieCampus')

@section('content')
  <div class="auth">
    <div class="auth__panel">
      <a class="brand" href="{{ route('landing') }}">@include('partials.logo')</a>
      <div class="auth__quote">
        <h2>Belanja mudah, buka toko kapan saja</h2>
        <p>Daftar cepat dengan email pribadimu untuk mulai memesan. Ingin berjualan? Ajukan verifikasi NIM &amp; email kampus (@student.walisongo.ac.id) setelah masuk.</p>
      </div>
      <div class="small" style="opacity:.45;position:relative;z-index:1">© 2026 FoodieCampus</div>
    </div>
    <div class="auth__form">
      <div class="auth__form-inner">
        <a class="back-btn" href="{{ route('landing') }}" style="margin-bottom:16px">{{ icon('arrowLeft', 16) }} Kembali ke beranda</a>
        <div class="eyebrow">Buat akun pembeli</div>
        <h1 style="margin-top:4px">Gabung FoodieCampus</h1>
        <p>Gunakan email aktif (pribadi atau kampus) untuk menerima kode verifikasi OTP.</p>

        <form method="POST" action="{{ route('register.submit') }}" autocomplete="off">
          @csrf
          @if ($errors->any())
            <div class="alert alert--red" style="margin-bottom:14px">
              {{ icon('alert', 16) }}
              <div>
                <b>Pendaftaran gagal, periksa kembali data berikut:</b>
                <ul style="margin:4px 0 0;padding-left:18px">
                  @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                  @endforeach
                </ul>
              </div>
            </div>
          @endif
          <div class="field">
            <label class="label" for="name">Nama lengkap</label>
            <input class="input" id="name" name="name" placeholder="Contoh: Dinda Ayu" value="{{ old('name') }}" autocomplete="name" required autofocus>
            @error('name')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
          </div>

          <div class="form-grid">
            <div class="field">
              <label class="label" for="username">Nama pengguna</label>
              <input class="input" id="username" name="username" placeholder="contoh: dinda_ayu" value="{{ old('username') }}" autocomplete="off" required>
              @error('username')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
            </div>
            <div class="field">
              <label class="label" for="email">Email</label>
              <input class="input" id="email" name="email" type="email" placeholder="nama@gmail.com" value="{{ old('email') }}" autocomplete="email" required>
              @error('email')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
            </div>
          </div>

          <div class="field">
            <label class="label" for="password">Kata sandi</label>
            <div class="password-wrap">
              <input class="input" id="password" name="password" type="password" placeholder="Minimal 8 karakter" autocomplete="new-password" required>
              <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Tampilkan atau sembunyikan kata sandi">
                <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-6.5 0-10-7-10-7a21.8 21.8 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a21.8 21.8 0 0 1-2.16 3.19"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
              </button>
            </div>
            @error('password')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
          </div>

          <div class="field">
            <label class="label" for="password_confirmation">Konfirmasi kata sandi</label>
            <div class="password-wrap">
              <input class="input" id="password_confirmation" name="password_confirmation" type="password" placeholder="Ulangi kata sandi" autocomplete="new-password" required>
              <button type="button" class="password-toggle" data-toggle-password="password_confirmation" aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi">
                <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-6.5 0-10-7-10-7a21.8 21.8 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a21.8 21.8 0 0 1-2.16 3.19"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
              </button>
            </div>
            <div id="confirm-password-hint" class="comic-bubble info" style="display:none" aria-live="polite"></div>
          </div>

          <label class="row small muted" style="align-items:flex-start"><input type="checkbox" checked required style="margin-top:3px"> Saya menyetujui ketentuan layanan dan kebijakan komunitas FoodieCampus.</label>
          <button class="btn btn--block btn--lg" type="submit">Daftar &amp; Kirim OTP</button>
        </form>

        <div class="auth__foot">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  (function () {
    var passInput = document.getElementById('password');
    var confirmInput = document.getElementById('password_confirmation');
    var hint = document.getElementById('confirm-password-hint');

    if (!passInput || !confirmInput || !hint) return;

    var lastVariant = '';

    var icons = {
      info: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
      error: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
      success: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>'
    };

    function syncInputBorder(variant) {
      confirmInput.classList.remove('input--error', 'input--success');
      if (variant === 'error') {
        confirmInput.classList.add('input--error');
      } else if (variant === 'success') {
        confirmInput.classList.add('input--success');
      }
    }

    function showBubble(variant, message) {
      var changed = lastVariant !== variant || hint.style.display === 'none';
      hint.className = 'comic-bubble ' + variant;
      hint.innerHTML = icons[variant] + '<span>' + message + '</span>';
      hint.style.display = 'inline-flex';
      syncInputBorder(variant);
      if (changed) {
        hint.style.animation = 'none';
        void hint.offsetWidth;
        hint.style.animation = '';
        lastVariant = variant;
      }
    }

    function updateMatchState(showEmptyHint) {
      var pass = passInput.value;
      var confirm = confirmInput.value;

      if (confirm === '') {
        if (showEmptyHint) {
          showBubble('info', 'Samakan dengan kata sandi di atas');
        } else {
          hint.style.display = 'none';
          syncInputBorder('');
          lastVariant = '';
        }
        confirmInput.setCustomValidity(pass !== '' ? 'Samakan dengan kata sandi di atas' : '');
        return;
      }

      if (confirm !== pass) {
        showBubble('error', 'Belum sama dengan kata sandi di atas');
        confirmInput.setCustomValidity('Samakan dengan kata sandi di atas');
      } else {
        showBubble('success', 'Kata sandi sudah cocok!');
        confirmInput.setCustomValidity('');
      }
    }

    confirmInput.addEventListener('focus', function () {
      updateMatchState(true);
    });

    confirmInput.addEventListener('input', function () {
      updateMatchState(true);
    });

    passInput.addEventListener('input', function () {
      if (confirmInput.value !== '' || document.activeElement === confirmInput) {
        updateMatchState(document.activeElement === confirmInput);
      } else {
        confirmInput.setCustomValidity(passInput.value !== '' ? 'Samakan dengan kata sandi di atas' : '');
      }
    });
  })();
</script>
@endpush
