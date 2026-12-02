@extends('layouts.buyer')
@section('title', 'Buka Toko / Jadi Penjual — FoodieCampus')

@section('content')
  @php
    $status = $user->seller_verification_status ?? 'none';
    $existingLogoUrl = \App\Services\CloudinaryService::resolveUrl($store?->logo);
  @endphp

  <a class="back-btn" href="{{ route('buyer.profile') }}">{{ icon('arrowLeft', 16) }} Kembali ke profil</a>
  <div class="eyebrow">Upgrade akun</div>
  <h1 class="page-title">Buka Toko / Jadi Penjual</h1>
  <p class="page-sub">Verifikasi identitas mahasiswa dengan email kampus (.ac.id) agar bisa membuka toko dan menerima pre-order.</p>

  <div style="max-width:720px" class="mt-16">
    @if ($user->isApprovedSeller())
      <div class="card card--pad">
        <div class="alert alert--green">{{ icon('check', 16) }}<span><b>Selamat! Akunmu sudah terverifikasi sebagai Penjual.</b> Toko <b>{{ $store?->name ?? 'Tokomu' }}</b> sudah aktif dan siap menerima pre-order.</span></div>
        <a class="btn btn--lg mt-16" href="{{ route('seller.dashboard') }}">Masuk ke Dashboard Penjual {{ icon('chevron', 16) }}</a>
      </div>
    @elseif ($status === 'pending')
      <div class="card card--pad">
        <div class="between wrap">
          <div class="row" style="gap:14px">
            @if ($existingLogoUrl)
              <img src="{{ $existingLogoUrl }}" alt="{{ $store?->name }}" style="width:64px;height:64px;border-radius:14px;object-fit:cover;border:1px solid var(--line)">
            @else
              <div class="store-head__logo" style="width:64px;height:64px;font-size:24px">{{ mb_strtoupper(mb_substr(trim($store?->name ?? 'T'), 0, 1)) }}</div>
            @endif
            <div>
              <div class="strong" style="font-size:17px">Menunggu Verifikasi Admin</div>
              <div class="small muted mt-4">Pengajuan tokomu sedang ditinjau oleh Admin Kampus. Kamu akan langsung mendapat akses Penjual setelah disetujui.</div>
            </div>
          </div>
          <span class="badge badge--wait">{{ icon('clock', 12) }} Menunggu Verifikasi</span>
        </div>

        <hr class="divider">

        <div class="stack" style="gap:10px">
          <div class="between"><span class="small muted">Nama Toko</span><b class="small">{{ $store?->name ?? '—' }}</b></div>
          <div class="between"><span class="small muted">NIM Mahasiswa</span><b class="small">{{ $user->nim ?? '—' }}</b></div>
          <div class="between"><span class="small muted">Email Kampus</span><b class="small">{{ $user->campus_email ?? '—' }}</b></div>
          <div class="between"><span class="small muted">Fakultas</span><b class="small">{{ $user->fakultas ?? '—' }}</b></div>
          <div class="between"><span class="small muted">Jurusan / Prodi</span><b class="small">{{ $user->prodi ?? '—' }}</b></div>
          <div class="between"><span class="small muted">Angkatan</span><b class="small">{{ $user->angkatan ?? '—' }}</b></div>
          <div class="between"><span class="small muted">Nomor HP / WhatsApp</span><b class="small">{{ $user->phone ?? $store?->phone ?? '—' }}</b></div>
        </div>
      </div>
    @else
      @if ($status === 'rejected')
        <div class="alert alert--red" style="margin-bottom:16px">
          {{ icon('alert', 16) }}
          <span>
            <b>Pengajuan sebelumnya ditolak oleh Admin.</b><br>
            Catatan: {{ $user->seller_rejection_note ?: 'Silakan periksa kembali data kampus dan toko kamu, lalu ajukan ulang.' }}
          </span>
        </div>
      @endif

      <form class="card card--pad" method="POST" action="{{ route('buyer.upgrade-seller.submit') }}" enctype="multipart/form-data" novalidate>
        @csrf
        <h3 style="font-size:16px;font-weight:800">Formulir Pengajuan Penjual</h3>
        <p class="small muted mt-4">Pastikan email kampus berakhiran <code>.ac.id</code> dan nomor WhatsApp aktif untuk koordinasi pesanan.</p>

        @if ($errors->any())
          <div class="alert alert--red mt-16">
            {{ icon('alert', 16) }}
            <div>
              <b>Pengajuan belum dapat dikirim, periksa kembali data berikut:</b>
              <ul style="margin:4px 0 0;padding-left:18px">
                @foreach ($errors->all() as $err)
                  <li>{{ $err }}</li>
                @endforeach
              </ul>
            </div>
          </div>
        @endif

        <div class="stack mt-16" style="gap:14px">
          {{-- Baris 1: Foto Logo Toko (Modern Drag-and-Drop Card) --}}
          <div class="field">
            <label class="label" for="store_logo">Foto Logo Toko</label>
            <input id="store_logo" name="store_logo" type="file" accept="image/png,image/jpeg,image/webp" hidden>

            {{-- Bagian A: Kotak Dropzone (dengan pratinjau langsung di dalam kotak besar) --}}
            <div id="logo-dropzone" class="logo-dropzone" role="button" tabindex="0" aria-label="Unggah foto logo toko">
              <div id="logo-dropzone-empty" @if ($existingLogoUrl) style="display:none" @endif>
                <div class="logo-dropzone__title">Seret &amp; lepas logo toko di sini</div>
                <div class="logo-dropzone__icon">
                  <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#F97316" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 16V4"/>
                    <path d="m7 9 5-5 5 5"/>
                    <path d="M4 17v1a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-1"/>
                  </svg>
                </div>
                <div class="logo-dropzone__hint">
                  Untuk hasil terbaik, gunakan logo minimal 500 x 500 piksel dalam format JPG, PNG, atau WEBP (maks. 2 MB).
                </div>
              </div>

              <div id="logo-dropzone-preview" class="logo-dropzone__preview" @if (! $existingLogoUrl) style="display:none" @endif>
                <img id="logo-dropzone-img" class="logo-dropzone__preview-img" src="{{ $existingLogoUrl ?: '' }}" alt="Pratinjau logo toko">
                <div id="logo-dropzone-name" class="logo-dropzone__preview-name">{{ $existingLogoUrl ? 'Logo toko tersimpan' : '' }}</div>
                <button type="button" id="logo-dropzone-change-btn" class="fc-btn-secondary btn--sm">Ganti Logo</button>
              </div>
            </div>

            {{-- Bagian B: Kartu Status & Pratinjau File --}}
            <div id="logo-file-card" class="logo-file-card" style="display:none">
              <div class="logo-file-card__top">
                <img id="logo-preview-img" class="logo-file-card__thumb" src="" alt="Pratinjau logo toko">
                <div class="logo-file-card__info">
                  <div id="logo-file-name" class="logo-file-card__name">logo-toko.png</div>
                  <div id="logo-file-meta" class="logo-file-card__meta">PNG · 0 KB · Siap diunggah</div>
                </div>
                <button type="button" id="logo-file-remove" class="logo-file-card__remove" aria-label="Hapus file logo">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                  </svg>
                </button>
              </div>
              <div class="logo-file-card__progress">
                <div id="logo-progress-fill" class="logo-file-card__progress-fill"></div>
              </div>
            </div>

            {{-- Tombol Cancel & Upload (sesuai desain kartu unggah) --}}
            <div class="logo-upload-actions">
              <button type="button" id="logo-btn-cancel" class="logo-btn-cancel">Cancel</button>
              <button type="button" id="logo-btn-upload" class="logo-btn-upload">Upload</button>
            </div>

            @error('store_logo')<div class="hint" style="color:var(--red);margin-top:6px">{{ $message }}</div>@enderror
          </div>

          {{-- Baris 2: NIM & Email Kampus Tetap (@student.walisongo.ac.id) --}}
          @php
            $prefillNim = old('nim', $user->nim);
            if (empty($prefillNim) && ! empty($user->campus_email) && str_contains($user->campus_email, '@')) {
                $prefillNim = preg_replace('/\D+/', '', strstr($user->campus_email, '@', true) ?: '');
            }
          @endphp
          <div class="field">
            <label class="label" for="seller-nim-input">NIM / Email Kampus Mahasiswa</label>
            <div class="fc-email-suffix-group {{ $errors->has('nim') ? 'is-error' : '' }}">
              <input class="fc-email-suffix-group__input"
                     id="seller-nim-input"
                     name="nim"
                     type="text"
                     inputmode="numeric"
                     autocomplete="off"
                     maxlength="15"
                     placeholder="Contoh: 25080960064"
                     value="{{ $prefillNim }}"
                     required>
              <span class="fc-email-suffix-group__addon" aria-hidden="true">@student.walisongo.ac.id</span>
            </div>
            <div id="fc-nim-email-preview" class="tiny mt-6" style="color:#047857;font-weight:600;{{ $prefillNim ? '' : 'display:none' }}">
              Email verifikasi: <span id="fc-nim-email-preview-val">{{ $prefillNim ? $prefillNim.'@student.walisongo.ac.id' : '' }}</span>
            </div>
            <div class="hint">Cukup ketik angka NIM kamu (8–15 digit). Jika menempel email lengkap, domain otomatis disesuaikan.</div>
            @error('nim')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
          </div>

          {{-- Baris 3: Fakultas (kiri) & Jurusan / Prodi (kanan) --}}
          <div class="form-grid">
            <div class="field">
              <label class="label" for="fakultas">Fakultas</label>
              <input class="input" id="fakultas" name="fakultas" placeholder="Contoh: Sains dan Teknologi" value="{{ old('fakultas', $user->fakultas) }}" required>
              @error('fakultas')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
            </div>
            <div class="field">
              <label class="label" for="prodi">Jurusan / Prodi</label>
              <input class="input" id="prodi" name="prodi" placeholder="Contoh: Sistem Informasi" value="{{ old('prodi', $user->prodi) }}" required>
              @error('prodi')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
            </div>
          </div>

          {{-- Baris 4: Angkatan (kiri) & Nomor HP / WhatsApp (kanan) --}}
          <div class="form-grid">
            <div class="field">
              <label class="label" for="angkatan">Angkatan</label>
              <input class="input" id="angkatan" name="angkatan" inputmode="numeric" maxlength="4" placeholder="Contoh: 2023" value="{{ old('angkatan', $user->angkatan) }}" required>
              @error('angkatan')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
            </div>
            <div class="field">
              <label class="label" for="phone">Nomor HP / WhatsApp</label>
              <input class="input" id="phone" name="phone" type="tel" placeholder="08xxxxxxxxxx" value="{{ old('phone', $user->phone ?? $store?->phone) }}" required>
              @error('phone')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
            </div>
          </div>

          {{-- Baris 5: Nama Toko (full width) --}}
          <div class="field">
            <label class="label" for="store_name">Nama Toko</label>
            <input class="input" id="store_name" name="store_name" placeholder="Contoh: Dapur Mahasiswa" value="{{ old('store_name', $store?->name) }}" required>
            @error('store_name')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
          </div>

          {{-- Kotak Transparansi Komisi & Pencairan Penjual --}}
          <div class="fc-commission-info-box">
            <div class="fc-commission-info-box__title">{{ icon('shield', 16) }} Transparansi Komisi &amp; Pencairan Penjual</div>
            <ul class="fc-commission-info-box__list">
              <li><b>Gratis biaya pendaftaran &amp; bulanan</b> — tidak ada biaya tetap untuk membuka toko di FoodieCampus.</li>
              <li><b>Komisi platform 5% per pesanan selesai</b> — berlaku sama untuk QRIS/Midtrans maupun Tunai (COD), sedangkan biaya layanan <b>{{ rp(\App\Models\Order::buyerServiceFee()) }}</b> ditanggung pembeli.</li>
              <li><b>Potongan &amp; pencairan otomatis</b> — hasil QRIS masuk ke <i>Saldo Tersedia</i> setelah pesanan selesai; untuk COD, komisi 5% + titipan biaya layanan {{ rp(\App\Models\Order::buyerServiceFee()) }} otomatis dipotong dari saldo atau masuk <i>Tagihan COD</i> (batas {{ rp(\App\Models\Order::codDebtCap()) }}). Pencairan saldo <b>gratis biaya transfer</b> (minimal {{ rp(\App\Services\SellerBalanceService::minAmount()) }}, maks. 1x per minggu).</li>
            </ul>
          </div>

          <button class="fc-btn-primary btn--block btn--lg" type="submit">{{ icon('check', 16) }} Kirim Pengajuan Buka Toko</button>
        </div>
      </form>
    @endif
  </div>
@endsection

@push('scripts')
<script>
  (function () {
    var input = document.getElementById('store_logo');
    var dropzone = document.getElementById('logo-dropzone');
    var card = document.getElementById('logo-file-card');
    var img = document.getElementById('logo-preview-img');
    var nameEl = document.getElementById('logo-file-name');
    var metaEl = document.getElementById('logo-file-meta');
    var removeBtn = document.getElementById('logo-file-remove');
    var progressFill = document.getElementById('logo-progress-fill');
    var cancelBtn = document.getElementById('logo-btn-cancel');
    var uploadBtn = document.getElementById('logo-btn-upload');

    if (!input || !dropzone || !card) return;

    var hasSelectedFile = false;

    function formatSize(bytes) {
      if (bytes >= 1024 * 1024) {
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
      }
      return Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    function getExt(file) {
      var parts = (file.name || '').split('.');
      if (parts.length > 1) {
        return parts.pop().toUpperCase();
      }
      if (file.type && file.type.indexOf('/') !== -1) {
        return file.type.split('/')[1].toUpperCase();
      }
      return 'IMG';
    }

    function handleFile(file) {
      if (!file) return;

      hasSelectedFile = true;
      nameEl.textContent = file.name;
      metaEl.textContent = getExt(file) + ' · ' + formatSize(file.size) + ' · Siap diunggah';
      card.style.display = 'block';

      if (uploadBtn) {
        uploadBtn.textContent = 'Upload';
        uploadBtn.classList.remove('is-ready');
      }

      progressFill.style.transition = 'none';
      progressFill.style.width = '0%';
      void progressFill.offsetWidth;
      progressFill.style.transition = 'width 0.6s cubic-bezier(0.22, 1, 0.36, 1)';
      requestAnimationFrame(function () {
        progressFill.style.width = '100%';
      });

      var dzEmpty = document.getElementById('logo-dropzone-empty');
      var dzPreview = document.getElementById('logo-dropzone-preview');
      var dzImg = document.getElementById('logo-dropzone-img');
      var dzName = document.getElementById('logo-dropzone-name');

      var reader = new FileReader();
      reader.onload = function (e) {
        img.src = e.target.result;
        if (dzImg) dzImg.src = e.target.result;
        if (dzName) dzName.textContent = file.name;
        if (dzEmpty) dzEmpty.style.display = 'none';
        if (dzPreview) dzPreview.style.display = 'flex';
      };
      reader.readAsDataURL(file);
    }

    function resetFile() {
      var dzEmpty = document.getElementById('logo-dropzone-empty');
      var dzPreview = document.getElementById('logo-dropzone-preview');
      var dzImg = document.getElementById('logo-dropzone-img');
      var dzName = document.getElementById('logo-dropzone-name');

      hasSelectedFile = false;
      input.value = '';
      img.src = '';
      if (dzImg) dzImg.src = '';
      if (dzName) dzName.textContent = '';
      if (dzPreview) dzPreview.style.display = 'none';
      if (dzEmpty) dzEmpty.style.display = '';
      card.style.display = 'none';
      progressFill.style.transition = 'none';
      progressFill.style.width = '0%';
      if (uploadBtn) {
        uploadBtn.textContent = 'Upload';
        uploadBtn.classList.remove('is-ready');
      }
    }

    dropzone.addEventListener('click', function () {
      input.click();
    });

    dropzone.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        input.click();
      }
    });

    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (file) {
        handleFile(file);
      } else {
        resetFile();
      }
    });

    ['dragenter', 'dragover'].forEach(function (ev) {
      dropzone.addEventListener(ev, function (e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.add('is-dragover');
      });
    });

    ['dragleave', 'drop'].forEach(function (ev) {
      dropzone.addEventListener(ev, function (e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.remove('is-dragover');
      });
    });

    dropzone.addEventListener('drop', function (e) {
      var files = e.dataTransfer && e.dataTransfer.files;
      if (!files || !files.length) return;
      var file = files[0];
      if (typeof DataTransfer !== 'undefined') {
        var dt = new DataTransfer();
        dt.items.add(file);
        input.files = dt.files;
      }
      handleFile(file);
    });

    if (removeBtn) {
      removeBtn.addEventListener('click', function () {
        resetFile();
      });
    }

    if (cancelBtn) {
      cancelBtn.addEventListener('click', function () {
        resetFile();
      });
    }

    if (uploadBtn) {
      uploadBtn.addEventListener('click', function () {
        if (!hasSelectedFile) {
          input.click();
          return;
        }
        metaEl.textContent = metaEl.textContent.replace(/·.*$/, '· Terpilih untuk diunggah');
        uploadBtn.textContent = 'Siap Dikirim ✓';
        uploadBtn.classList.add('is-ready');
      });
    }

    // Smart Paste & Numeric-Only UX untuk NIM + @student.walisongo.ac.id
    var nimInput = document.getElementById('seller-nim-input');
    var nimPreview = document.getElementById('fc-nim-email-preview');
    var nimPreviewVal = document.getElementById('fc-nim-email-preview-val');

    function sanitizeNimValue(raw) {
      var str = String(raw || '').trim();
      var atIdx = str.indexOf('@');
      if (atIdx !== -1) {
        str = str.slice(0, atIdx);
      }
      return str.replace(/\D+/g, '').slice(0, 15);
    }

    function syncNimPreview() {
      if (!nimInput || !nimPreview || !nimPreviewVal) return;
      var cleaned = sanitizeNimValue(nimInput.value);
      if (nimInput.value !== cleaned) {
        nimInput.value = cleaned;
      }
      if (cleaned.length > 0) {
        nimPreviewVal.textContent = cleaned + '@student.walisongo.ac.id';
        nimPreview.style.display = '';
      } else {
        nimPreviewVal.textContent = '';
        nimPreview.style.display = 'none';
      }
    }

    if (nimInput) {
      nimInput.addEventListener('paste', function (e) {
        var pasted = (e.clipboardData || window.clipboardData)?.getData('text') || '';
        if (pasted !== '') {
          e.preventDefault();
          nimInput.value = sanitizeNimValue(pasted);
          syncNimPreview();
        }
      });
      nimInput.addEventListener('input', syncNimPreview);
      nimInput.addEventListener('change', syncNimPreview);
      syncNimPreview();
    }
  })();
</script>
@endpush
