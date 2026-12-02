@php
  $role = $role ?? 'buyer';
  $categories = \App\Models\Dispute::categoriesForRole($role);
  $latest = $o['latest_dispute'] ?? null;
  $canDispute = (bool) ($o['can_dispute'] ?? false);
  $hasOpenDispute = (bool) ($o['has_open_dispute'] ?? false);
  $oldCategory = old('category', '');
  $hasFormErrors = $errors->hasAny(['category', 'description', 'evidence_photo']);
  $pillClass = match ($latest['status_tone'] ?? 'amber') {
      'green' => 'fc-dsp-pill--green',
      'blue' => 'fc-dsp-pill--blue',
      'gray' => 'fc-dsp-pill--gray',
      default => 'fc-dsp-pill--amber',
  };
@endphp

<div class="card card--pad" id="butuh-bantuan">
  <div class="between wrap" style="gap:8px">
    <h3 style="font-size:15px;font-weight:800">Butuh bantuan?</h3>
    @if ($latest)
      <span class="fc-dsp-pill {{ $pillClass }}">{{ $latest['status_label'] }}</span>
    @endif
  </div>

  <p class="small muted mt-8">
    Mengalami kendala pada pesanan ini? Anda dapat melaporkan masalah selama pesanan berjalan hingga maksimal <b>24 jam</b> setelah pesanan selesai. Admin Kampus akan menengahi berdasarkan bukti foto, timeline sistem, dan riwayat obrolan.
  </p>

  @if ($latest)
    <div class="fc-dsp-summary mt-16">
      <div class="fc-dsp-summary__head">
        <div>
          <div class="tiny muted">Log Laporan · Kode Tiket</div>
          <div class="strong" style="font-size:14px">{{ $latest['ticket_code'] }}</div>
        </div>
        <span class="badge badge--gray">Pelapor: {{ $latest['reporter_role_label'] }}</span>
      </div>

      <div class="fc-dsp-meta mt-12">
        <div>
          <div class="tiny muted">Kategori Masalah</div>
          <div class="small strong">{{ $latest['category'] }}</div>
        </div>
        <div>
          <div class="tiny muted">Waktu Dilaporkan</div>
          <div class="small">{{ $latest['created_at'] }}</div>
        </div>
      </div>

      <div class="mt-12">
        <div class="tiny muted">Kronologi Singkat</div>
        <div class="small mt-4" style="white-space:pre-line;line-height:1.5">{{ $latest['description'] }}</div>
      </div>

      @if (! empty($latest['evidence_url']))
        <div class="mt-12">
          <button type="button" class="fc-btn-secondary btn--sm" data-fc-lightbox-src="{{ $latest['evidence_url'] }}" data-fc-lightbox-caption="Bukti Foto — {{ $latest['ticket_code'] }}">
            {{ icon('eye', 14) }} Lihat Bukti Foto
          </button>
        </div>
      @endif

      @if (! empty($latest['admin_notes']))
        <div class="fc-dsp-admin-note mt-12">
          <div class="tiny strong" style="color:#1e3a8a">Catatan Keputusan Admin @if (! empty($latest['resolved_at'])) · {{ $latest['resolved_at'] }} @endif</div>
          <div class="small mt-4" style="white-space:pre-line">{{ $latest['admin_notes'] }}</div>
        </div>
      @endif

      @if (! empty($latest['logs']))
        <div class="fc-dsp-logs mt-12">
          <div class="tiny strong muted" style="text-transform:uppercase;letter-spacing:.04em">Riwayat Log Laporan</div>
          <ul class="fc-dsp-logs__list mt-8">
            @foreach ($latest['logs'] as $log)
              <li class="fc-dsp-logs__item">
                <span class="fc-dsp-logs__dot"></span>
                <div class="fc-dsp-logs__body">
                  <div class="small" style="line-height:1.45">{{ $log['note'] }}</div>
                  <div class="tiny muted">{{ $log['time'] }}</div>
                </div>
              </li>
            @endforeach
          </ul>
        </div>
      @endif
    </div>
  @endif

  @if ($canDispute)
    @if ((int) $o['status'] === 3 && ! empty($o['dispute_deadline_label']))
      <div class="tiny muted mt-12">Batas akhir pengajuan laporan: <b>{{ $o['dispute_deadline_label'] }}</b></div>
    @endif
    <button type="button" class="fc-btn-warning btn--block mt-16" id="fc-open-dispute-modal">
      {{ icon('alert', 15) }} Laporkan Masalah
    </button>
  @elseif (! $hasOpenDispute && ! $latest)
    <div class="tiny muted mt-12">
      @if ((int) $o['status'] < 0)
        Pesanan ini sudah dibatalkan sehingga tidak dapat dilaporkan.
      @elseif ($o['payment_status'] === 'unpaid')
        Tombol <b>Laporkan Masalah</b> tersedia setelah pembayaran pesanan terkonfirmasi.
      @else
        Batas waktu pelaporan (24 jam setelah selesai{{ ! empty($o['completed_at']) ? ' pada '.$o['completed_at'] : '' }}) telah berakhir.
      @endif
    </div>
  @endif

  @if ($role === 'buyer')
    @if ($o['can_cancel'] ?? false)
      <button type="button" class="fc-btn-danger-soft btn--block mt-10" id="fc-open-cancel-order-modal">
        Batalkan pesanan
      </button>
    @elseif ((int) $o['status'] >= 1 && (int) $o['status'] < 3 && ! ($o['is_disputed'] ?? false) && ! $latest)
      <div class="tiny muted mt-12" style="line-height:1.5">
        Pembatalan mandiri tidak tersedia setelah pesanan dikonfirmasi penjual. Gunakan <b>Laporkan Masalah</b> jika ada kendala.
      </div>
    @endif
  @endif
</div>

@if ($role === 'buyer' && ($o['can_cancel'] ?? false))
  @push('modals')
    <div class="fc-dsp-modal" id="fc-cancel-order-modal" role="dialog" aria-modal="true" aria-labelledby="fc-cancel-order-title" aria-hidden="true">
      <div class="fc-dsp-modal__backdrop" data-fc-cancel-order-close></div>
      <div class="fc-dsp-modal__dialog" style="max-width:440px">
        <div class="fc-dsp-modal__head">
          <div>
            <div class="tiny muted">Pesanan {{ $o['id'] }}</div>
            <h3 id="fc-cancel-order-title" style="font-size:17px;font-weight:800;margin-top:2px">Batalkan Pesanan?</h3>
          </div>
          <button type="button" class="fc-dsp-modal__close" data-fc-cancel-order-close aria-label="Tutup">×</button>
        </div>
        <div class="fc-dsp-modal__body">
          <p class="small muted" style="margin:0;line-height:1.55">
            Apakah kamu yakin ingin membatalkan pesanan <b>{{ $o['id'] }}</b>? Tindakan ini tidak dapat dibatalkan setelah dikonfirmasi.
          </p>
          <form method="POST" action="{{ route('buyer.order.cancel', $o['id']) }}" class="fc-dsp-modal__foot mt-16">
            @csrf
            <button type="button" class="fc-btn-secondary" data-fc-cancel-order-close>Kembali</button>
            <button type="submit" class="fc-btn-danger">Ya, Batalkan Pesanan</button>
          </form>
        </div>
      </div>
    </div>
  @endpush
@endif

@if ($canDispute)
  @push('modals')
    <div class="fc-dsp-modal {{ $hasFormErrors ? 'is-open' : '' }}" id="fc-dispute-modal" role="dialog" aria-modal="true" aria-labelledby="fc-dispute-modal-title" aria-hidden="{{ $hasFormErrors ? 'false' : 'true' }}">
      <div class="fc-dsp-modal__backdrop" data-fc-dispute-close></div>
      <div class="fc-dsp-modal__dialog">
        <div class="fc-dsp-modal__head">
          <div>
            <div class="tiny muted">Pesanan {{ $o['id'] }}</div>
            <h3 id="fc-dispute-modal-title" style="font-size:17px;font-weight:800;margin-top:2px">Laporkan Masalah Pesanan</h3>
          </div>
          <button type="button" class="fc-dsp-modal__close" data-fc-dispute-close aria-label="Tutup">×</button>
        </div>

        <form method="POST" action="{{ route('orders.disputes.store', $o['id']) }}" enctype="multipart/form-data" class="fc-dsp-modal__body" novalidate>
          @csrf

          <div class="field">
            <label class="label">Kategori Masalah <span style="color:var(--red)">*</span></label>
            <input type="hidden" name="category" id="fc-dispute-category-input" value="{{ $oldCategory }}" required data-val-msg="Pilih kategori kendala terlebih dahulu." data-focus-target="#fc-dispute-category-trigger">
            <div class="fc-custom-select" id="fc-dispute-category-select">
              <button type="button" class="fc-custom-select__trigger" id="fc-dispute-category-trigger" aria-expanded="false" aria-haspopup="listbox">
                <span class="fc-custom-select__left">
                  <span id="fc-dispute-category-display" class="{{ $oldCategory ? 'fc-custom-select__text' : 'fc-custom-select__placeholder' }}">
                    {{ $oldCategory ?: 'Pilih kategori kendala...' }}
                  </span>
                </span>
                <span class="fc-dropdown-circle fc-custom-select__chevron" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                </span>
              </button>
              <div class="fc-custom-select__menu" role="listbox" aria-label="Pilih Kategori Masalah">
                <div class="fc-custom-select__menu-inner">
                  <div class="fc-custom-select__card">
                    <div class="fc-custom-select__group">{{ $role === 'seller' ? 'KENDALA PENJUAL' : 'KENDALA PEMBELI' }}</div>
                    @foreach ($categories as $cat)
                      <button type="button"
                              role="option"
                              class="fc-custom-select__opt {{ $oldCategory === $cat ? 'is-selected' : '' }}"
                              data-value="{{ $cat }}"
                              aria-selected="{{ $oldCategory === $cat ? 'true' : 'false' }}">
                        <span>{{ $cat }}</span>
                        <span class="fc-custom-select__check" aria-hidden="true">✓</span>
                      </button>
                    @endforeach
                  </div>
                </div>
              </div>
            </div>
            @error('category')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
          </div>

          <div class="field mt-12">
            <label class="label" for="fc-dispute-desc">Kronologi Singkat <span style="color:var(--red)">*</span></label>
            <textarea class="textarea" id="fc-dispute-desc" name="description" rows="4" required minlength="15" maxlength="1000" data-val-label="Kronologi singkat" data-val-msg="Kronologi singkat wajib diisi minimal 15 karakter." data-val-min-msg="Kronologi singkat wajib diisi minimal 15 karakter." placeholder="Jelaskan kronologi masalah secara singkat dan jelas (minimal 15 karakter)...">{{ old('description') }}</textarea>
            <div class="tiny muted mt-4">Minimal 15 karakter, maksimal 1000 karakter.</div>
            @error('description')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
          </div>

          <div class="field mt-12">
            <label class="label" for="fc-dispute-photo">Bukti Foto <span class="tiny muted">(Opsional, disarankan · JPG/PNG/WEBP, maks 2 MB)</span></label>
            <input type="file" id="fc-dispute-photo" name="evidence_photo" accept="image/jpeg,image/png,image/webp" style="display:none">
            <label for="fc-dispute-photo" class="fc-btn-upload btn--block" id="fc-dispute-photo-label">
              {{ icon('upload', 15) }} <span id="fc-dispute-photo-text">Pilih File Bukti Foto</span>
            </label>
            <div id="fc-dispute-photo-preview" class="mt-8" style="display:none">
              <img src="" alt="Pratinjau bukti foto" style="max-height:140px;border-radius:10px;border:1px solid var(--border);object-fit:cover">
            </div>
            @error('evidence_photo')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
          </div>

          <div class="alert alert--warn mt-16">
            {{ icon('shield', 16) }}
            <span>Mengirim laporan akan membekukan dana pesanan sementara (escrow) hingga Admin memeriksa bukti dan riwayat obrolan.</span>
          </div>

          <div class="fc-dsp-modal__foot mt-16">
            <button type="button" class="fc-btn-secondary" data-fc-dispute-close>Batal</button>
            <button type="submit" class="fc-btn-danger" id="fc-dispute-submit-btn">{{ icon('alert', 15) }} Kirim Laporan</button>
          </div>
        </form>
      </div>
    </div>
  @endpush
@endif

@push('modals')
  <div class="fc-dsp-lightbox" id="fc-evidence-lightbox" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="fc-dsp-lightbox__backdrop" data-fc-lightbox-close></div>
    <div class="fc-dsp-lightbox__box">
      <button type="button" class="fc-dsp-lightbox__close" data-fc-lightbox-close aria-label="Tutup">×</button>
      <img id="fc-evidence-lightbox-img" src="" alt="Bukti foto sengketa">
      <div id="fc-evidence-lightbox-cap" class="fc-dsp-lightbox__cap"></div>
    </div>
  </div>
@endpush

@push('scripts')
  <script>
    (function () {
      if (window.__fcDisputeUiBound) return;
      window.__fcDisputeUiBound = true;

      var modal = document.getElementById('fc-dispute-modal');
      var openBtn = document.getElementById('fc-open-dispute-modal');
      var cancelModal = document.getElementById('fc-cancel-order-modal');
      var openCancelBtn = document.getElementById('fc-open-cancel-order-modal');
      var selWrap = document.getElementById('fc-dispute-category-select');
      var selTrigger = document.getElementById('fc-dispute-category-trigger');
      var selInput = document.getElementById('fc-dispute-category-input');
      var selDisplay = document.getElementById('fc-dispute-category-display');
      var fileInput = document.getElementById('fc-dispute-photo');
      var previewWrap = document.getElementById('fc-dispute-photo-preview');

      function openModal() {
        if (!modal) return;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
      }
      function closeModal() {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        if (selWrap) selWrap.classList.remove('is-open');
        document.body.style.overflow = '';
      }
      function openCancelModal() {
        if (!cancelModal) return;
        cancelModal.classList.add('is-open');
        cancelModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
      }
      function closeCancelModal() {
        if (!cancelModal) return;
        cancelModal.classList.remove('is-open');
        cancelModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
      }

      if (openBtn) openBtn.addEventListener('click', openModal);
      if (openCancelBtn) openCancelBtn.addEventListener('click', openCancelModal);
      document.addEventListener('click', function (e) {
        if (e.target.closest('[data-fc-dispute-close]')) closeModal();
        if (e.target.closest('[data-fc-cancel-order-close]')) closeCancelModal();
      });

      if (selWrap && selTrigger && selInput && selDisplay) {
        selTrigger.addEventListener('click', function () {
          var isOpen = selWrap.classList.toggle('is-open');
          selTrigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
        selWrap.querySelectorAll('.fc-custom-select__opt').forEach(function (opt) {
          opt.addEventListener('click', function () {
            var val = opt.getAttribute('data-value') || '';
            selInput.value = val;
            selDisplay.textContent = val;
            selDisplay.className = 'fc-custom-select__text';
            selWrap.querySelectorAll('.fc-custom-select__opt').forEach(function (o) {
              var active = o === opt;
              o.classList.toggle('is-selected', active);
              o.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            selWrap.classList.remove('is-open');
            selTrigger.setAttribute('aria-expanded', 'false');
          });
        });
        document.addEventListener('click', function (e) {
          if (!selWrap.contains(e.target)) {
            selWrap.classList.remove('is-open');
            selTrigger.setAttribute('aria-expanded', 'false');
          }
        });
      }

      if (fileInput && previewWrap) {
        var photoText = document.getElementById('fc-dispute-photo-text');
        fileInput.addEventListener('change', function () {
          var f = fileInput.files && fileInput.files[0];
          if (!f) {
            previewWrap.style.display = 'none';
            if (photoText) photoText.textContent = 'Pilih File Bukti Foto';
            return;
          }
          if (photoText) photoText.textContent = f.name;
          var img = previewWrap.querySelector('img');
          if (img) img.src = URL.createObjectURL(f);
          previewWrap.style.display = 'block';
        });
      }

      // Lightbox bukti foto
      var lb = document.getElementById('fc-evidence-lightbox');
      var lbImg = document.getElementById('fc-evidence-lightbox-img');
      var lbCap = document.getElementById('fc-evidence-lightbox-cap');

      function closeLb() {
        if (!lb) return;
        lb.classList.remove('is-open');
        lb.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
      }

      document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-fc-lightbox-src]');
        if (btn && lb && lbImg) {
          lbImg.src = btn.getAttribute('data-fc-lightbox-src') || '';
          if (lbCap) lbCap.textContent = btn.getAttribute('data-fc-lightbox-caption') || '';
          lb.classList.add('is-open');
          lb.setAttribute('aria-hidden', 'false');
          document.body.style.overflow = 'hidden';
          return;
        }
        if (e.target.closest('[data-fc-lightbox-close]')) {
          closeLb();
        }
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
          closeLb();
          closeModal();
          closeCancelModal();
        }
      });
    })();
  </script>
@endpush
