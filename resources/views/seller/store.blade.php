@extends('layouts.seller')
@section('title', 'Profil Toko — FoodieCampus')

@section('content')
  @php
    $days = \App\Models\Store::DAYS;
    $initialHours = old('active_hours', $store['active_hours'] ?? []);
    if (! is_array($initialHours)) {
        $initialHours = [];
    }
  @endphp

  <div class="page-head">
    <div>
      <div class="eyebrow">Pengaturan</div>
      <h1 class="page-title">Profil toko</h1>
      <p class="page-sub">Informasi dan jam aktif sesuai jadwal kuliah yang dilihat pembeli.</p>
    </div>
  </div>

  @if ($errors->any())
    <div class="alert alert--red" style="margin-bottom:16px">
      {{ icon('alert', 16) }}
      <div>
        <b>Perubahan belum dapat disimpan:</b>
        <ul style="margin:4px 0 0;padding-left:18px">
          @foreach ($errors->all() as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
      </div>
    </div>
  @endif

  <form method="POST" action="{{ route('seller.store.update') }}" id="seller-store-form">
    @csrf
    @method('PUT')
    <div class="split">
      <div class="stack">
        <div class="card card--pad">
          <h3 style="font-size:15px;font-weight:800">Informasi toko</h3>
          <div class="stack mt-16">
            <div class="field">
              <label class="label" for="store-name">Nama toko</label>
              <input class="input" id="store-name" name="name" value="{{ old('name', $store['name']) }}" required>
            </div>
            <div class="field">
              <label class="label" for="store-desc">Deskripsi</label>
              <textarea class="textarea" id="store-desc" name="desc">{{ old('desc', $store['desc']) }}</textarea>
            </div>
            <div class="form-grid">
              <div class="field">
                <label class="label" for="store-hours">Jam operasional ringkas</label>
                <input class="input" id="store-hours" name="hours" value="{{ old('hours', $store['operating_hours']) }}">
              </div>
              <div class="field">
                <label class="label" for="store-area">Area kampus</label>
                <input class="input" id="store-area" name="area" value="{{ old('area', $store['campus_area']) }}">
              </div>
            </div>
          </div>
        </div>

        {{-- Jam Aktif & Jadwal Kosong Kuliah (Single-Open Day Dropdowns + Per-Day Save) --}}
        <div class="card card--pad" id="jam-aktif">
          <div class="between wrap" style="gap:10px">
            <div>
              <h3 style="font-size:15px;font-weight:800">Jam Aktif &amp; Jadwal Kosong Kuliah</h3>
              <p class="tiny muted mt-4">Klik salah satu hari di bawah untuk membuka pengaturan jam kosong kuliah dan menyimpannya langsung.</p>
            </div>
            <div class="fc-copy-hours-dd" id="fc-copy-hours-dd">
              <button type="button" class="fc-copy-hours-dd__trigger" id="fc-copy-hours-trigger" aria-expanded="false" aria-haspopup="true">
                <span>Samakan semua hari</span>
                <svg class="fc-copy-hours-dd__chev" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
              </button>
              <div class="fc-copy-hours-dd__panel" id="fc-copy-hours-panel" hidden>
                <div class="small strong" style="color:#0F172A">Salin jadwal dari hari:</div>
                <div class="fc-copy-hours-dd__list" id="fc-copy-hours-list">
                  @foreach ($days as $idxDay => $dOpt)
                    <label class="fc-copy-hours-dd__opt">
                      <span class="row" style="gap:0;align-items:center">
                        <input type="radio" name="fc_copy_source_day" value="{{ $dOpt }}" @checked($idxDay === 0)>
                        <span>{{ $dOpt }}</span>
                      </span>
                      <span class="tiny muted" data-copy-day-hint="{{ $dOpt }}"></span>
                    </label>
                  @endforeach
                </div>
                <button type="button" class="fc-btn-primary btn--block btn--sm mt-12" id="fc-apply-copy-hours-btn">
                  Terapkan ke Semua Hari
                </button>
              </div>
            </div>
          </div>

          {{-- Baris Horizontal Pill Hari --}}
          <div class="fc-day-bar mt-16" id="fc-day-bar">
            @foreach ($days as $day)
              @php $isDayActive = ! empty($initialHours[$day]); @endphp
              <button type="button" class="fc-day-pill-btn" data-day-pill="{{ $day }}" aria-expanded="false">
                <span class="fc-day-dot {{ $isDayActive ? 'is-active' : '' }}" data-day-dot="{{ $day }}"></span>
                <span>{{ $day }}</span>
                <span class="fc-dropdown-circle fc-day-pill-chevron" aria-hidden="true">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                </span>
              </button>
            @endforeach
          </div>

          {{-- Panel Dropdown Per Hari (Semua tertutup bawaan; 1 terbuka sekaligus) --}}
          <div class="fc-day-panels-wrap" id="fc-day-panels-wrap">
            @foreach ($days as $day)
              @php
                $daySlots = ! empty($initialHours[$day]) && is_array($initialHours[$day]) ? $initialHours[$day] : [];
                $isDayActive = ! empty($daySlots);
              @endphp
              <div class="day-dropdown-panel" data-day-panel="{{ $day }}">
                <div class="day-dropdown-panel__inner">
                  <div class="day-dropdown-panel__content">
                    {{-- Header Panel Hari --}}
                    <div class="fc-day-panel-head">
                      <div class="row wrap" style="gap:8px;align-items:center">
                        <strong class="fc-day-panel-title">Jadwal Hari {{ $day }}</strong>
                        <span class="fc-day-save-badge is-saved" data-day-badge="{{ $day }}">✓ Tersimpan</span>
                      </div>
                      <div class="row wrap" style="gap:10px;align-items:center">
                        <label class="fc-day-toggle-wrap">
                          <span class="fc-day-toggle-label">Aktifkan hari {{ $day }}</span>
                          <span class="fc-lock-switch">
                            <input type="checkbox" name="active_days[]" value="{{ $day }}" data-day-enable="{{ $day }}" @checked($isDayActive)>
                            <span class="fc-lock-switch__track"></span>
                          </span>
                        </label>
                        <button type="button" class="fc-add-slot-btn" data-add-slot="{{ $day }}" @if (! $isDayActive) style="display:none" @endif>
                          + Tambah jam kosong
                        </button>
                      </div>
                    </div>

                    {{-- Daftar Slot Jam Kosong --}}
                    <div class="fc-day-slots-area" data-slots-area="{{ $day }}" @if (! $isDayActive) style="display:none" @endif>
                      <div class="fc-day-slots-list" data-slots-for="{{ $day }}">
                        @foreach ($daySlots as $idx => $slot)
                          <div class="fc-slot-row" data-slot-row>
                            <input type="time" class="input fc-time-input" name="active_hours[{{ $day }}][{{ $idx }}][start]" value="{{ $slot['start'] ?? '09:30' }}">
                            <span class="fc-time-sep">–</span>
                            <input type="time" class="input fc-time-input" name="active_hours[{{ $day }}][{{ $idx }}][end]" value="{{ $slot['end'] ?? '11:00' }}">
                            <button type="button" class="fc-slot-del-btn" data-del-slot="{{ $day }}">Hapus</button>
                          </div>
                        @endforeach
                      </div>
                    </div>

                    {{-- Catatan Saat Hari Dimatikan --}}
                    <div class="fc-day-off-note" data-off-note="{{ $day }}" @if ($isDayActive) style="display:none" @endif>
                      Hari ini ditandai tidak aktif (tidak ada jam kosong / libur).
                    </div>

                    {{-- Footer Panel dengan Tombol Tutup & Simpan Per Hari --}}
                    <div class="fc-day-panel-foot">
                      <span class="fc-day-foot-status is-saved" data-day-foot-status="{{ $day }}">
                        {{ $isDayActive ? '✓ Jadwal hari '.$day.' sudah tersimpan' : 'Hari '.$day.' saat ini tidak aktif' }}
                      </span>
                      <div class="row wrap" style="gap:8px">
                        <button type="button" class="fc-day-close-btn" data-close-day="{{ $day }}">Tutup</button>
                        <button type="button" class="fc-day-save-btn" data-save-day="{{ $day }}">
                          ✓ Simpan Jadwal {{ $day }}
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            @endforeach
          </div>

          <div class="field mt-16">
            <label class="label" for="schedule-note">Catatan Jadwal (Opsional)</label>
            <input class="input" id="schedule-note" name="schedule_note" maxlength="160"
                   value="{{ old('schedule_note', $store['schedule_note']) }}"
                   placeholder="Contoh: Slow respon saat jam kuliah, serah terima di jam istirahat.">
            <div class="hint">Tampil di halaman produk, checkout, dan obrolan pembeli (maks. 160 karakter).</div>
          </div>
        </div>

        @php
          $bankNameVal = old('bank_name', $store['bank_name'] ?? '');
          $bankNumVal = old('bank_account_number', $store['bank_account_number'] ?? '');
          if ($bankNumVal === '—' || $bankNumVal === '-') {
              $bankNumVal = '';
          }
          $bankHolderVal = old('bank_account_holder', $store['bank_account_holder'] ?? '');
          $bankStatus = $store['bank_verification_status'] ?? 'unsubmitted';
          $isSelectedEwallet = \App\Models\Store::isEwallet($bankNameVal);
        @endphp
        <div class="card card--pad" id="rekening-pencairan" style="overflow:visible">
          <div class="between wrap" style="gap:8px">
            <div>
              <h3 style="font-size:15px;font-weight:800">Rekening pencairan</h3>
              <p class="tiny muted mt-4">Digunakan untuk pencairan dana penjualan ke rekening bank atau e-wallet milikmu.</p>
            </div>
            <span id="fc-bank-status-chip" class="fc-bank-chip fc-bank-chip--{{ $bankStatus }}">
              @if ($bankStatus === 'verified')
                ✓ Terverifikasi
              @elseif ($bankStatus === 'pending')
                ● Menunggu Verifikasi
              @elseif ($bankStatus === 'rejected')
                ✕ Ditolak
              @else
                Belum Diisi
              @endif
            </span>
          </div>

          <div class="form-grid mt-16" style="gap:16px">
            <div class="field">
              <label class="label" for="fc-bank-trigger">Bank / E-Wallet</label>
              <input type="hidden" id="bank-name" name="bank_name" value="{{ $bankNameVal }}">
              <div class="fc-custom-select" id="fc-bank-custom-select">
                <button type="button" class="fc-custom-select__trigger" id="fc-bank-trigger" aria-expanded="false" aria-haspopup="listbox">
                  <span class="fc-custom-select__left">
                    <span id="fc-bank-display" class="{{ $bankNameVal ? 'fc-custom-select__text' : 'fc-custom-select__placeholder' }}">
                      {{ $bankNameVal ?: 'Pilih Bank / E-Wallet' }}
                    </span>
                    <span id="fc-bank-cat-pill" class="fc-custom-select__cat {{ $isSelectedEwallet ? 'is-ewallet' : 'is-bank' }}" @if (! $bankNameVal) style="display:none" @endif>
                      {{ $isSelectedEwallet ? 'E-Wallet' : 'Bank' }}
                    </span>
                  </span>
                  <span class="fc-dropdown-circle fc-custom-select__chevron" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                  </span>
                </button>

                <div class="fc-custom-select__menu" role="listbox" aria-label="Pilih Bank atau E-Wallet">
                  <div class="fc-custom-select__menu-inner">
                    <div class="fc-custom-select__card">
                      <div class="fc-custom-select__group">BANK</div>
                      @foreach (\App\Models\Store::BANKS as $bank)
                        <button type="button"
                                class="fc-custom-select__opt {{ $bankNameVal === $bank ? 'is-selected' : '' }}"
                                data-bank-opt
                                data-value="{{ $bank }}"
                                data-cat="Bank"
                                role="option"
                                aria-selected="{{ $bankNameVal === $bank ? 'true' : 'false' }}">
                          <span>{{ $bank }}</span>
                          <span class="fc-custom-select__check" aria-hidden="true">✓</span>
                        </button>
                      @endforeach

                      <div class="fc-custom-select__group">E-WALLET</div>
                      @foreach (\App\Models\Store::EWALLETS as $ew)
                        <button type="button"
                                class="fc-custom-select__opt {{ $bankNameVal === $ew ? 'is-selected' : '' }}"
                                data-bank-opt
                                data-value="{{ $ew }}"
                                data-cat="E-Wallet"
                                role="option"
                                aria-selected="{{ $bankNameVal === $ew ? 'true' : 'false' }}">
                          <span>{{ $ew }}</span>
                          <span class="fc-custom-select__check" aria-hidden="true">✓</span>
                        </button>
                      @endforeach
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="field">
              <label class="label" for="bank-account-number" id="bank-number-label">
                {{ $isSelectedEwallet ? 'Nomor HP E-Wallet' : 'Nomor rekening' }}
              </label>
              <div class="fc-input-with-action">
                <input class="input fc-bank-input fc-bank-input--with-paste" id="bank-account-number" name="bank_account_number" type="text"
                       inputmode="numeric" pattern="[0-9]*" maxlength="20"
                       value="{{ $bankNumVal }}"
                       placeholder="{{ $isSelectedEwallet ? 'Contoh: 081234567890' : 'Contoh: 1234567890' }}">
                <button type="button" class="fc-paste-btn" id="fc-bank-paste-btn" aria-label="Tempel nomor dari clipboard">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>
                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                  </svg>
                  <span id="fc-bank-paste-label">Tempel</span>
                </button>
              </div>
              <div class="fc-bank-helper-row">
                <span id="fc-bank-rule-text" class="fc-bank-rule-text">Pilih Bank atau E-Wallet untuk melihat format nomor.</span>
                <span id="fc-bank-digit-counter" class="fc-bank-digit-counter">0 digit</span>
              </div>
            </div>
          </div>

          <div class="field mt-16">
            <label class="label" for="bank-account-holder">Nama pemilik rekening (Atas Nama)</label>
            <input class="input fc-bank-input" id="bank-account-holder" name="bank_account_holder" type="text" maxlength="120"
                   value="{{ $bankHolderVal }}"
                   placeholder="Sesuai buku tabungan / akun e-wallet">
          </div>

          {{-- 4-State Dynamic Verification Banner --}}
          <div id="fc-bank-status-banner" class="fc-bank-banner fc-bank-banner--{{ $bankStatus }} mt-16">
            {{ icon($bankStatus === 'rejected' ? 'alert' : ($bankStatus === 'pending' ? 'clock' : 'shield'), 16) }}
            <span id="fc-bank-status-text">
              @if ($bankStatus === 'verified')
                Rekening terverifikasi. Jika Anda mengubah data rekening, status akan kembali menunggu verifikasi ulang admin.
              @elseif ($bankStatus === 'pending')
                Menunggu verifikasi admin. Data rekening Anda sedang ditinjau.
              @elseif ($bankStatus === 'rejected')
                Verifikasi rekening ditolak: <b>{{ $store['bank_rejection_reason'] }}</b>. Silakan perbaiki data lalu ajukan ulang.
              @else
                Rekening pencairan belum diisi. Lengkapi data bank atau e-wallet untuk mengaktifkan pencairan dana.
              @endif
            </span>
          </div>

          <div class="row mt-16" style="justify-content:flex-end">
            <button type="button"
                    class="{{ $bankStatus === 'pending' ? 'fc-day-save-btn fc-bank-btn-locked' : 'fc-day-save-btn' }}"
                    id="fc-save-bank-btn"
                    data-initial-status="{{ $bankStatus }}"
                    @disabled($bankStatus === 'pending')>
              {{ $bankStatus === 'pending' ? 'Menunggu Verifikasi' : 'Simpan & Ajukan Verifikasi' }}
            </button>
          </div>
        </div>
      </div>

      <div class="stack">
        <div class="card card--pad center">
          <div class="store-head__logo" style="margin:0 auto;overflow:hidden">
            @if (! empty($store['logo_url']))
              <img src="{{ $store['logo_url'] }}" alt="{{ $store['name'] }}" style="width:100%;height:100%;object-fit:cover">
            @else
              {{ $store['initial'] ?? mb_strtoupper(mb_substr($store['name'], 0, 1)) }}
            @endif
          </div>
          <div class="strong mt-8">{{ $store['name'] }}</div>
          <div class="tiny muted">Bergabung {{ $store['since'] }} · {{ (int) ($store['sold'] ?? 0) }} pesanan selesai</div>
        </div>

        <div class="card card--pad">
          <div class="between">
            <div><div class="small strong">Toko buka</div><div class="tiny muted">Pembeli bisa melihat menu</div></div>
            <label class="switch">
              <input type="hidden" name="is_open" value="0">
              <input type="checkbox" name="is_open" value="1" @checked(old('is_open', $store['is_open']))>
              <span></span>
            </label>
          </div>
          <hr class="divider">
          <div class="small strong">Status Jam Aktif Saat Ini</div>
          <div class="mt-8">
            @include('partials.seller-active-hours', ['activeStatus' => $store['active_status'], 'showDropdown' => false])
          </div>
        </div>

        <button class="fc-btn-primary btn--block btn--lg" type="submit">{{ icon('check', 17) }} Simpan Profil Toko</button>
      </div>
    </div>
  </form>
@endsection

@push('modals')
  <div id="fc-schedule-toast" class="fc-floating-toast" role="status" aria-live="polite"></div>
@endpush

@push('scripts')
<script>
  (function () {
    var days = @json($days);
    var saveUrl = @json(route('seller.store.active-hours'));
    var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    var dayBar = document.getElementById('fc-day-bar');
    var panelsWrap = document.getElementById('fc-day-panels-wrap');
    var copyBtn = document.getElementById('fc-copy-hours-btn');
    var toastEl = document.getElementById('fc-schedule-toast');

    if (!dayBar || !panelsWrap) return;

    var openDay = null;
    var toastTimer = null;

    function showToast(message, isOk) {
      if (!toastEl) return;
      if (toastTimer) clearTimeout(toastTimer);
      toastEl.classList.remove('is-show', 'is-error');
      void toastEl.offsetWidth;
      toastEl.textContent = (isOk ? '✓ ' : '⚠ ') + message;
      if (!isOk) toastEl.classList.add('is-error');
      toastEl.classList.add('is-show');
      toastTimer = setTimeout(function () {
        toastEl.classList.remove('is-show');
      }, 3400);
    }

    function getPill(day) {
      return dayBar.querySelector('[data-day-pill="' + day + '"]');
    }

    function getPanel(day) {
      return panelsWrap.querySelector('[data-day-panel="' + day + '"]');
    }

    function getEnableCheckbox(day) {
      return panelsWrap.querySelector('[data-day-enable="' + day + '"]');
    }

    function getSlotsList(day) {
      return panelsWrap.querySelector('[data-slots-for="' + day + '"]');
    }

    function reindexSlots(day) {
      var listEl = getSlotsList(day);
      if (!listEl) return;
      listEl.querySelectorAll('[data-slot-row]').forEach(function (row, idx) {
        var inputs = row.querySelectorAll('input.fc-time-input');
        if (inputs[0]) inputs[0].name = 'active_hours[' + day + '][' + idx + '][start]';
        if (inputs[1]) inputs[1].name = 'active_hours[' + day + '][' + idx + '][end]';
      });
    }

    function appendSlotRow(day, start, end) {
      var listEl = getSlotsList(day);
      if (!listEl) return;
      var idx = listEl.querySelectorAll('[data-slot-row]').length;
      var row = document.createElement('div');
      row.className = 'fc-slot-row';
      row.setAttribute('data-slot-row', '');
      row.innerHTML =
        '<input type="time" class="input fc-time-input" name="active_hours[' + day + '][' + idx + '][start]" value="' + (start || '09:30') + '">' +
        '<span class="fc-time-sep">–</span>' +
        '<input type="time" class="input fc-time-input" name="active_hours[' + day + '][' + idx + '][end]" value="' + (end || '11:00') + '">' +
        '<button type="button" class="fc-slot-del-btn" data-del-slot="' + day + '">Hapus</button>';
      listEl.appendChild(row);
      if (window.fcInitDateTimePickers) window.fcInitDateTimePickers(row);
    }

    function readSlots(day) {
      var listEl = getSlotsList(day);
      if (!listEl) return [];
      var result = [];
      listEl.querySelectorAll('[data-slot-row]').forEach(function (row) {
        var inputs = row.querySelectorAll('input.fc-time-input');
        if (inputs.length === 2) {
          result.push({ start: (inputs[0].value || '').trim(), end: (inputs[1].value || '').trim() });
        }
      });
      return result;
    }

    function setDayBadge(day, saved, footMessage) {
      var badge = panelsWrap.querySelector('[data-day-badge="' + day + '"]');
      var foot = panelsWrap.querySelector('[data-day-foot-status="' + day + '"]');
      if (badge) {
        badge.classList.toggle('is-saved', saved);
        badge.classList.toggle('is-unsaved', !saved);
        badge.textContent = saved ? '✓ Tersimpan' : '● Belum disimpan';
      }
      if (foot) {
        foot.classList.toggle('is-saved', saved);
        foot.classList.toggle('is-unsaved', !saved);
        foot.textContent = footMessage || (saved ? '✓ Tersimpan' : 'Ada perubahan yang belum disimpan');
      }
    }

    function setDayDot(day, active) {
      var dot = dayBar.querySelector('[data-day-dot="' + day + '"]');
      if (dot) dot.classList.toggle('is-active', Boolean(active));
    }

    function syncDayVisibility(day) {
      var cb = getEnableCheckbox(day);
      var enabled = cb ? cb.checked : false;
      var slotsArea = panelsWrap.querySelector('[data-slots-area="' + day + '"]');
      var offNote = panelsWrap.querySelector('[data-off-note="' + day + '"]');
      var addBtn = panelsWrap.querySelector('[data-add-slot="' + day + '"]');

      if (slotsArea) slotsArea.style.display = enabled ? '' : 'none';
      if (offNote) offNote.style.display = enabled ? 'none' : '';
      if (addBtn) addBtn.style.display = enabled ? '' : 'none';

      if (enabled) {
        var listEl = getSlotsList(day);
        if (listEl && listEl.querySelectorAll('[data-slot-row]').length === 0) {
          appendSlotRow(day, '09:30', '11:00');
        }
      }
    }

    function setOpenDay(targetDay) {
      days.forEach(function (d) {
        var isTarget = d === targetDay;
        var pill = getPill(d);
        var panel = getPanel(d);
        if (pill) {
          pill.classList.toggle('is-open', isTarget);
          pill.setAttribute('aria-expanded', isTarget ? 'true' : 'false');
        }
        if (panel) {
          panel.classList.toggle('is-open', isTarget);
        }
      });
      openDay = targetDay;
    }

    // Klik pill hari: buka/tutup otomatis satu per satu
    dayBar.addEventListener('click', function (e) {
      var pill = e.target.closest('[data-day-pill]');
      if (!pill) return;
      var day = pill.getAttribute('data-day-pill');
      if (openDay === day) {
        setOpenDay(null);
      } else {
        setOpenDay(day);
      }
    });

    // Delegasi event di dalam panel hari
    panelsWrap.addEventListener('change', function (e) {
      var enableCb = e.target.closest('[data-day-enable]');
      if (enableCb) {
        var day = enableCb.getAttribute('data-day-enable');
        syncDayVisibility(day);
        setDayBadge(day, false, 'Ada perubahan yang belum disimpan');
        return;
      }

      var timeInput = e.target.closest('input.fc-time-input');
      if (timeInput) {
        var panel = timeInput.closest('[data-day-panel]');
        if (panel) setDayBadge(panel.getAttribute('data-day-panel'), false, 'Ada perubahan yang belum disimpan');
      }
    });

    panelsWrap.addEventListener('input', function (e) {
      var timeInput = e.target.closest('input.fc-time-input');
      if (timeInput) {
        var panel = timeInput.closest('[data-day-panel]');
        if (panel) setDayBadge(panel.getAttribute('data-day-panel'), false, 'Ada perubahan yang belum disimpan');
      }
    });

    panelsWrap.addEventListener('click', function (e) {
      // Tambah jam kosong
      var addBtn = e.target.closest('[data-add-slot]');
      if (addBtn) {
        var addDay = addBtn.getAttribute('data-add-slot');
        appendSlotRow(addDay, '13:00', '15:00');
        setDayBadge(addDay, false, 'Ada perubahan yang belum disimpan');
        return;
      }

      // Hapus slot jam kosong
      var delBtn = e.target.closest('[data-del-slot]');
      if (delBtn) {
        var delDay = delBtn.getAttribute('data-del-slot');
        var row = delBtn.closest('[data-slot-row]');
        if (row) row.remove();
        reindexSlots(delDay);
        var listEl = getSlotsList(delDay);
        if (listEl && listEl.querySelectorAll('[data-slot-row]').length === 0) {
          var cb = getEnableCheckbox(delDay);
          if (cb) {
            cb.checked = false;
            syncDayVisibility(delDay);
          }
        }
        setDayBadge(delDay, false, 'Ada perubahan yang belum disimpan');
        return;
      }

      // Tombol Tutup dropdown hari
      var closeBtn = e.target.closest('[data-close-day]');
      if (closeBtn) {
        setOpenDay(null);
        return;
      }

      // Tombol Simpan Jadwal [Hari] via AJAX
      var saveBtn = e.target.closest('[data-save-day]');
      if (saveBtn) {
        var saveDay = saveBtn.getAttribute('data-save-day');
        var enableCb = getEnableCheckbox(saveDay);
        var enabled = enableCb ? enableCb.checked : false;
        var slots = enabled ? readSlots(saveDay) : [];

        if (enabled) {
          if (!slots.length) {
            showToast('Tambahkan minimal satu jam kosong untuk hari ' + saveDay + '.', false);
            return;
          }
          for (var i = 0; i < slots.length; i++) {
            if (!slots[i].start || !slots[i].end) {
              showToast('Lengkapi jam mulai dan jam selesai pada hari ' + saveDay + '.', false);
              return;
            }
            if (slots[i].end <= slots[i].start) {
              showToast('Jam selesai harus lebih besar dari jam mulai (' + slots[i].start + ' – ' + slots[i].end + ').', false);
              return;
            }
          }
        }

        var originalLabel = saveBtn.textContent;
        saveBtn.disabled = true;
        saveBtn.textContent = 'Menyimpan…';

        fetch(saveUrl, {
          method: 'PATCH',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
          },
          body: JSON.stringify({
            day: saveDay,
            enabled: enabled,
            slots: slots
          })
        })
          .then(function (r) {
            return r.json().then(function (json) {
              return { status: r.status, body: json };
            });
          })
          .then(function (res) {
            if (res.status >= 200 && res.status < 300 && res.body && res.body.ok) {
              setDayDot(saveDay, res.body.enabled && res.body.slots && res.body.slots.length > 0);
              setDayBadge(
                saveDay,
                true,
                '✓ Tersimpan terakhir pukul ' + (res.body.saved_at || '')
              );
              showToast(res.body.message || ('Jadwal hari ' + saveDay + ' berhasil disimpan!'), true);
            } else {
              showToast((res.body && res.body.message) || 'Gagal menyimpan jadwal hari ' + saveDay + '.', false);
            }
          })
          .catch(function () {
            showToast('Terjadi kendala jaringan saat menyimpan jadwal.', false);
          })
          .finally(function () {
            saveBtn.disabled = false;
            saveBtn.textContent = originalLabel;
          });
      }
    });

    // Custom Dropdown "Samakan semua hari"
    var copyDd = document.getElementById('fc-copy-hours-dd');
    var copyTrigger = document.getElementById('fc-copy-hours-trigger');
    var copyPanel = document.getElementById('fc-copy-hours-panel');
    var applyCopyBtn = document.getElementById('fc-apply-copy-hours-btn');

    function syncCopyDayHints() {
      if (!copyDd) return;
      days.forEach(function (d) {
        var hint = copyDd.querySelector('[data-copy-day-hint="' + d + '"]');
        if (!hint) return;
        var cb = getEnableCheckbox(d);
        var slots = (cb && cb.checked) ? readSlots(d) : [];
        hint.textContent = slots.length ? (slots.length + ' slot') : 'Kosong';
      });
    }

    function setCopyDdOpen(open) {
      if (!copyDd || !copyTrigger || !copyPanel) return;
      if (open) syncCopyDayHints();
      copyDd.classList.toggle('is-open', open);
      copyTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
      copyPanel.hidden = !open;
    }

    if (copyTrigger && copyDd) {
      copyTrigger.addEventListener('click', function (e) {
        e.stopPropagation();
        setCopyDdOpen(!copyDd.classList.contains('is-open'));
      });
      document.addEventListener('click', function (e) {
        if (!copyDd.contains(e.target)) setCopyDdOpen(false);
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') setCopyDdOpen(false);
      });
    }

    if (applyCopyBtn && copyDd) {
      applyCopyBtn.addEventListener('click', function () {
        var chosenRadio = copyDd.querySelector('input[name="fc_copy_source_day"]:checked');
        var sourceDay = chosenRadio ? chosenRadio.value : days[0];
        var sourceCb = getEnableCheckbox(sourceDay);
        var sourceSlots = (sourceCb && sourceCb.checked) ? readSlots(sourceDay) : [];

        if (!sourceSlots.length) {
          showToast('Hari ' + sourceDay + ' belum memiliki rentang jam aktif. Atur dulu jadwal hari ' + sourceDay + '.', false);
          return;
        }

        var copiedCount = 0;
        days.forEach(function (d) {
          if (d === sourceDay) return;
          var cb = getEnableCheckbox(d);
          if (cb && !cb.checked) {
            cb.checked = true;
            syncDayVisibility(d);
          }
          var listEl = getSlotsList(d);
          if (!listEl) return;
          listEl.innerHTML = '';
          sourceSlots.forEach(function (s) {
            appendSlotRow(d, s.start, s.end);
          });
          setDayDot(d, true);
          setDayBadge(d, false, 'Disalin dari ' + sourceDay + ' — klik Simpan Profil Toko untuk menyimpan');
          copiedCount++;
        });

        setCopyDdOpen(false);
        showToast('Jadwal hari ' + sourceDay + ' berhasil disalin ke ' + copiedCount + ' hari lainnya. Klik "Simpan Profil Toko" untuk menyimpan.', true);
      });
    }

    // Rekening Pencairan: custom dropdown Bank/E-Wallet, aturan per-bank, tombol Tempel, live counter & submit AJAX
    var bankInput = document.getElementById('bank-name');
    var customSelect = document.getElementById('fc-bank-custom-select');
    var bankTrigger = document.getElementById('fc-bank-trigger');
    var bankDisplay = document.getElementById('fc-bank-display');
    var bankCatPill = document.getElementById('fc-bank-cat-pill');
    var bankNumInput = document.getElementById('bank-account-number');
    var bankNumLabel = document.getElementById('bank-number-label');
    var bankPasteBtn = document.getElementById('fc-bank-paste-btn');
    var bankPasteLabel = document.getElementById('fc-bank-paste-label');
    var bankRuleText = document.getElementById('fc-bank-rule-text');
    var bankDigitCounter = document.getElementById('fc-bank-digit-counter');
    var bankHolderInput = document.getElementById('bank-account-holder');
    var saveBankBtn = document.getElementById('fc-save-bank-btn');
    var bankBanner = document.getElementById('fc-bank-status-banner');
    var bankBannerText = document.getElementById('fc-bank-status-text');
    var bankChip = document.getElementById('fc-bank-status-chip');
    var payoutRules = @json(\App\Models\Store::payoutRules());
    var saveBankUrl = @json(route('seller.store.bank-account'));
    var pasteResetTimer = null;

    function getActiveRule() {
      var provider = bankInput ? (bankInput.value || '').trim() : '';
      return provider && payoutRules[provider] ? { provider: provider, rule: payoutRules[provider] } : null;
    }

    function sanitizePayoutDigits(raw, info) {
      var digits = String(raw || '').replace(/\D+/g, '');
      if (info && info.rule.type === 'ewallet' && digits.indexOf('62') === 0) {
        digits = '0' + digits.slice(2);
      }
      var maxLen = info ? info.rule.max : 20;
      if (digits.length > maxLen) {
        digits = digits.slice(0, maxLen);
      }
      return digits;
    }

    function validatePayoutNumber(digits, info) {
      if (!info) {
        return {
          valid: false,
          state: 'neutral',
          message: 'Pilih Bank atau E-Wallet terlebih dahulu.',
          counter: digits.length + ' digit'
        };
      }

      var p = info.provider;
      var r = info.rule;
      var len = digits.length;

      if (r.type === 'ewallet') {
        var ewCounter = len + ' digit (' + r.min + '–' + r.max + ')';
        if (len === 0) {
          return { valid: false, state: 'neutral', message: p + ' diawali 08 (' + r.min + '–' + r.max + ' digit)', counter: ewCounter };
        }
        if (len >= 2 && digits.indexOf('08') !== 0) {
          return { valid: false, state: 'invalid', message: 'Nomor E-Wallet harus diawali 08', counter: ewCounter };
        }
        if (len === 1 && digits !== '0') {
          return { valid: false, state: 'invalid', message: 'Nomor E-Wallet harus diawali 08', counter: ewCounter };
        }
        if (len < r.min) {
          return { valid: false, state: 'invalid', message: 'Kurang ' + (r.min - len) + ' digit lagi (minimal ' + r.min + ' digit)', counter: ewCounter };
        }
        if (len > r.max) {
          return { valid: false, state: 'invalid', message: 'Nomor HP ' + p + ' maksimal ' + r.max + ' digit', counter: ewCounter };
        }
        return { valid: true, state: 'valid', message: '✓ Format nomor ' + p + ' sesuai', counter: ewCounter };
      }

      var bankCounter = len + ' / ' + r.exact + ' digit';
      if (len === 0) {
        return { valid: false, state: 'neutral', message: p + ' membutuhkan ' + r.exact + ' digit', counter: bankCounter };
      }
      if (len < r.exact) {
        return { valid: false, state: 'invalid', message: 'Kurang ' + (r.exact - len) + ' digit lagi (wajib ' + r.exact + ' digit)', counter: bankCounter };
      }
      if (len > r.exact) {
        return { valid: false, state: 'invalid', message: 'Nomor rekening ' + p + ' harus tepat ' + r.exact + ' digit', counter: bankCounter };
      }
      return { valid: true, state: 'valid', message: '✓ Format nomor ' + p + ' sesuai', counter: bankCounter };
    }

    function syncBankValidationUI() {
      var info = getActiveRule();
      if (bankNumInput) {
        var cleaned = sanitizePayoutDigits(bankNumInput.value, info);
        if (bankNumInput.value !== cleaned) bankNumInput.value = cleaned;
        bankNumInput.maxLength = info ? info.rule.max : 20;
        if (info) {
          bankNumInput.placeholder = info.rule.placeholder;
        }
      }
      if (bankNumLabel) {
        bankNumLabel.textContent = (info && info.rule.type === 'ewallet') ? 'Nomor HP E-Wallet' : 'Nomor rekening';
      }

      var digits = bankNumInput ? bankNumInput.value : '';
      var check = validatePayoutNumber(digits, info);

      if (bankRuleText) {
        bankRuleText.textContent = check.message;
        bankRuleText.className = 'fc-bank-rule-text is-' + check.state;
      }
      if (bankDigitCounter) {
        bankDigitCounter.textContent = check.counter;
        bankDigitCounter.className = 'fc-bank-digit-counter is-' + check.state;
      }
      return check;
    }

    function setBankDropdownOpen(open) {
      if (!customSelect || !bankTrigger) return;
      customSelect.classList.toggle('is-open', open);
      bankTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (bankTrigger && customSelect) {
      bankTrigger.addEventListener('click', function () {
        setBankDropdownOpen(!customSelect.classList.contains('is-open'));
      });

      customSelect.addEventListener('click', function (e) {
        var opt = e.target.closest('[data-bank-opt]');
        if (!opt) return;

        var val = opt.getAttribute('data-value') || '';
        var cat = opt.getAttribute('data-cat') || 'Bank';

        if (bankInput) bankInput.value = val;
        if (bankDisplay) {
          bankDisplay.textContent = val;
          bankDisplay.className = 'fc-custom-select__text';
        }
        if (bankCatPill) {
          bankCatPill.textContent = cat;
          bankCatPill.className = 'fc-custom-select__cat ' + (cat === 'E-Wallet' ? 'is-ewallet' : 'is-bank');
          bankCatPill.style.display = '';
        }

        customSelect.querySelectorAll('[data-bank-opt]').forEach(function (btn) {
          var selected = btn === opt;
          btn.classList.toggle('is-selected', selected);
          btn.setAttribute('aria-selected', selected ? 'true' : 'false');
        });

        setBankDropdownOpen(false);
        syncBankValidationUI();
      });

      document.addEventListener('click', function (e) {
        if (customSelect.classList.contains('is-open') && !customSelect.contains(e.target)) {
          setBankDropdownOpen(false);
        }
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && customSelect.classList.contains('is-open')) {
          setBankDropdownOpen(false);
          bankTrigger.focus();
        }
      });
    }

    if (bankNumInput) {
      bankNumInput.addEventListener('input', syncBankValidationUI);
      bankNumInput.addEventListener('paste', function (e) {
        var clip = (e.clipboardData || window.clipboardData)?.getData('text') || '';
        if (!clip) return;
        e.preventDefault();
        var info = getActiveRule();
        bankNumInput.value = sanitizePayoutDigits(clip, info);
        syncBankValidationUI();
      });
    }

    if (bankPasteBtn && bankNumInput) {
      bankPasteBtn.addEventListener('click', function () {
        if (!navigator.clipboard || typeof navigator.clipboard.readText !== 'function') {
          bankNumInput.focus();
          showToast('Izin tempel otomatis tidak tersedia. Tekan Ctrl+V untuk menempel manual.', false);
          return;
        }

        navigator.clipboard.readText()
          .then(function (text) {
            var info = getActiveRule();
            var cleaned = sanitizePayoutDigits(text, info);
            if (!cleaned) {
              showToast('Clipboard tidak berisi angka nomor rekening atau HP.', false);
              bankNumInput.focus();
              return;
            }
            bankNumInput.value = cleaned;
            syncBankValidationUI();

            if (pasteResetTimer) clearTimeout(pasteResetTimer);
            bankPasteBtn.classList.add('is-pasted');
            if (bankPasteLabel) bankPasteLabel.textContent = '✓ Ditempel';
            pasteResetTimer = setTimeout(function () {
              bankPasteBtn.classList.remove('is-pasted');
              if (bankPasteLabel) bankPasteLabel.textContent = 'Tempel';
            }, 1500);
          })
          .catch(function () {
            bankNumInput.focus();
            showToast('Izin tempel otomatis tidak tersedia. Tekan Ctrl+V untuk menempel manual.', false);
          });
      });
    }

    syncBankValidationUI();

    var bankSavedSnapshot = {
      name: bankInput ? (bankInput.value || '') : '',
      num: bankNumInput ? (bankNumInput.value || '') : '',
      holder: bankHolderInput ? (bankHolderInput.value || '').trim() : ''
    };
    var currentBankStatus = saveBankBtn ? (saveBankBtn.getAttribute('data-initial-status') || 'unsubmitted') : 'unsubmitted';

    function lockBankBtnPending() {
      if (!saveBankBtn) return;
      saveBankBtn.disabled = true;
      saveBankBtn.classList.add('fc-bank-btn-locked');
      saveBankBtn.textContent = 'Menunggu Verifikasi';
    }

    function unlockBankBtnEditable() {
      if (!saveBankBtn) return;
      saveBankBtn.disabled = false;
      saveBankBtn.classList.remove('fc-bank-btn-locked');
      saveBankBtn.textContent = 'Simpan & Ajukan Verifikasi';
    }

    function handleBankFieldEdited() {
      if (currentBankStatus !== 'pending') return;
      var changed = (bankInput && (bankInput.value || '') !== bankSavedSnapshot.name)
        || (bankNumInput && (bankNumInput.value || '') !== bankSavedSnapshot.num)
        || (bankHolderInput && (bankHolderInput.value || '').trim() !== bankSavedSnapshot.holder);
      if (changed) {
        unlockBankBtnEditable();
      } else {
        lockBankBtnPending();
      }
    }

    [bankInput, bankNumInput, bankHolderInput].forEach(function (el) {
      if (!el) return;
      el.addEventListener('input', handleBankFieldEdited);
      el.addEventListener('change', handleBankFieldEdited);
    });
    if (customSelect) {
      customSelect.addEventListener('click', function (e) {
        if (e.target.closest('[data-bank-opt]')) {
          setTimeout(handleBankFieldEdited, 0);
        }
      });
    }

    if (saveBankBtn) {
      saveBankBtn.addEventListener('click', function () {
        var info = getActiveRule();
        var bName = info ? info.provider : '';
        var bNum = bankNumInput ? sanitizePayoutDigits(bankNumInput.value, info) : '';
        var bHolder = bankHolderInput ? (bankHolderInput.value || '').trim() : '';

        if (bankNumInput) bankNumInput.value = bNum;
        var check = syncBankValidationUI();

        if (!bName) {
          showToast('Pilih Bank atau E-Wallet terlebih dahulu.', false);
          if (bankTrigger) {
            bankTrigger.focus();
            setBankDropdownOpen(true);
          }
          return;
        }
        if (!check.valid) {
          var errMsg = info.rule.type === 'ewallet'
            ? ('Nomor HP ' + bName + ' harus diawali 08 dan terdiri dari ' + info.rule.min + '–' + info.rule.max + ' digit.')
            : ('Nomor rekening ' + bName + ' harus tepat ' + info.rule.exact + ' digit.');
          showToast(errMsg, false);
          if (bankNumInput) bankNumInput.focus();
          return;
        }
        if (bHolder.length < 3) {
          showToast('Nama pemilik rekening (Atas Nama) minimal 3 karakter.', false);
          if (bankHolderInput) bankHolderInput.focus();
          return;
        }

        var succeededPending = false;
        saveBankBtn.disabled = true;
        saveBankBtn.textContent = 'Menyimpan…';

        fetch(saveBankUrl, {
          method: 'PATCH',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
          },
          body: JSON.stringify({
            bank_name: bName,
            bank_account_number: bNum,
            bank_account_holder: bHolder
          })
        })
          .then(function (r) {
            return r.json().then(function (json) {
              return { status: r.status, body: json };
            });
          })
          .then(function (res) {
            if (res.status >= 200 && res.status < 300 && res.body && res.body.ok) {
              var st = res.body.status || 'pending';
              currentBankStatus = st;
              bankSavedSnapshot = { name: bName, num: bNum, holder: bHolder };
              if (bankBanner && bankBannerText) {
                bankBanner.className = 'fc-bank-banner fc-bank-banner--' + st + ' mt-16';
                if (st === 'pending') {
                  bankBannerText.textContent = 'Menunggu verifikasi admin. Data rekening Anda sedang ditinjau.';
                } else if (st === 'verified') {
                  bankBannerText.textContent = 'Rekening terverifikasi. Jika Anda mengubah data rekening, status akan kembali menunggu verifikasi ulang admin.';
                }
              }
              if (bankChip) {
                bankChip.className = 'fc-bank-chip fc-bank-chip--' + st;
                bankChip.textContent = st === 'verified' ? '✓ Terverifikasi' : '● Menunggu Verifikasi';
              }
              if (st === 'pending') {
                succeededPending = true;
                lockBankBtnPending();
              }
              showToast(res.body.message || 'Data rekening berhasil diajukan untuk verifikasi admin.', true);
            } else {
              showToast((res.body && res.body.message) || 'Gagal menyimpan data rekening.', false);
            }
          })
          .catch(function () {
            showToast('Terjadi kendala jaringan saat menyimpan rekening.', false);
          })
          .finally(function () {
            if (!succeededPending) {
              unlockBankBtnEditable();
            }
          });
      });
    }
  })();
</script>
@endpush
