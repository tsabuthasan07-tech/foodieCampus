<div class="verify-card-list">
  @foreach ($items as $item)
    <div class="verify-card">
      {{-- Bagian Atas: Grid 4 Kolom Proporsional --}}
      <div class="verify-card__grid">
        {{-- 1. Identitas --}}
        <div class="verify-card__col">
          <div class="verify-card__label">Identitas</div>
          <div class="row" style="gap:10px;align-items:flex-start">
            <div class="verify-avatar">{{ mb_strtoupper(mb_substr(trim($item['name'] ?? 'U'), 0, 1)) }}</div>
            <div style="min-width:0">
              <div class="cell-main" style="word-break:break-word">{{ $item['name'] }}</div>
              <div class="tiny muted" style="word-break:break-word">{{ '@'.($item['username'] ?? '—') }}</div>
              <div class="tiny muted" style="margin-top:2px">{{ $item['time'] ?? 'Baru saja' }}</div>
            </div>
          </div>
        </div>

        {{-- 2. Email --}}
        <div class="verify-card__col">
          <div class="verify-card__label">Email</div>
          <div class="small muted" style="word-break:break-all">{{ $item['email'] }}</div>
          <div style="margin-top:6px">
            <span class="badge badge--green" style="word-break:break-all;white-space:normal">{{ $item['campus_email'] ?? '—' }}</span>
          </div>
        </div>

        {{-- 3. Akademik --}}
        <div class="verify-card__col">
          <div class="verify-card__label">Akademik</div>
          <div class="small strong" style="word-break:break-word">{{ $item['fakultas'] ?? '—' }}</div>
          <div class="tiny muted" style="margin-top:2px;word-break:break-word">{{ $item['prodi'] ?? '—' }}</div>
          <div class="tiny muted" style="margin-top:2px">Angkatan {{ $item['angkatan'] ?? '—' }}</div>
        </div>

        {{-- 4. Toko & Kontak --}}
        <div class="verify-card__col">
          <div class="verify-card__label">Toko &amp; Kontak</div>
          <div class="row" style="gap:10px;align-items:center">
            @if (! empty($item['store_logo']))
              <img class="verify-card__logo" src="{{ \App\Services\CloudinaryService::resolveUrl($item['store_logo']) }}" alt="{{ $item['store_name'] ?? 'Logo Toko' }}">
            @else
              <div class="verify-card__logo-fallback">{{ mb_strtoupper(mb_substr(trim($item['store_name'] ?? 'T'), 0, 1)) }}</div>
            @endif
            <div style="min-width:0">
              <div class="cell-main" style="word-break:break-word">{{ $item['store_name'] ?? '—' }}</div>
              <div class="tiny muted" style="margin-top:2px">{{ $item['phone'] ?? '—' }}</div>
            </div>
          </div>
        </div>
      </div>

      {{-- Bagian Bawah: Baris Aksi (Setujui -> Tolak -> Alasan penolakan) --}}
      <div class="verify-card__actions">
        <form method="POST" action="{{ route('admin.users.approve-seller', $item['id']) }}">
          @csrf
          <button type="submit" class="fc-btn-success btn--sm" style="background:#16A34A;border-color:#16A34A">{{ icon('check', 14) }} Setujui</button>
        </form>

        <form method="POST" action="{{ route('admin.users.reject-seller', $item['id']) }}" class="verify-card__reject-form" novalidate data-val-tone="danger">
          @csrf
          <button type="submit" class="fc-btn-danger-soft btn--sm">Tolak</button>
          <div class="verify-card__reject-field">
            <input class="input verify-card__reject-input"
                   name="reason"
                   placeholder="Alasan penolakan..."
                   required
                   minlength="5"
                   data-val-tone="danger"
                   data-val-msg="Alasan penolakan wajib diisi sebelum menolak pengajuan."
                   data-val-min-msg="Alasan penolakan minimal 5 karakter."
                   style="padding:8px 12px;font-size:13px">
          </div>
        </form>
      </div>
    </div>
  @endforeach
</div>
