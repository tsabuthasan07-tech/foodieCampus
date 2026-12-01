@props([
    'name' => 'otp_code',
    'value' => '',
    'hasError' => false,
    'idPrefix' => 'otp',
])

@php
  $digits = preg_replace('/\D/', '', (string) $value);
  $digits = substr($digits, 0, 6);
@endphp

<div class="fc-otp-wrap" data-otp-component data-otp-name="{{ $name }}">
  <input type="hidden" name="{{ $name }}" value="{{ $digits }}" data-otp-hidden>

  <div class="fc-otp-grid" role="group" aria-label="Masukkan 6 digit kode OTP">
    @for ($i = 0; $i < 6; $i++)
      @php $ch = $digits[$i] ?? ''; @endphp
      <input
        type="text"
        id="{{ $idPrefix }}-box-{{ $i }}"
        class="fc-otp-box {{ $ch !== '' ? 'is-filled' : '' }} {{ $hasError ? 'is-error' : '' }}"
        inputmode="numeric"
        pattern="[0-9]*"
        maxlength="1"
        value="{{ $ch }}"
        data-otp-box="{{ $i }}"
        aria-label="Digit OTP {{ $i + 1 }}"
        @if ($i === 0) autocomplete="one-time-code" autofocus @else autocomplete="off" @endif
      >
    @endfor
  </div>

  <div class="fc-otp-helper">
    <span class="fc-otp-hint">Bisa langsung tekan <b>Ctrl + V</b> di kotak pertama</span>
    <button type="button" class="fc-otp-paste-subtle" data-otp-paste-btn>
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>
        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
      </svg>
      <span>Tempel</span>
    </button>
  </div>
</div>

@once
  @push('modals')
    <div id="fc-otp-toast" class="fc-floating-toast" role="status" aria-live="polite"></div>
  @endpush

  @push('scripts')
  <script>
    (function () {
      var toastEl = document.getElementById('fc-otp-toast');
      var toastTimer = null;

      function showOtpToast(msg, isAmber) {
        if (!toastEl) return;
        if (toastTimer) clearTimeout(toastTimer);
        toastEl.classList.remove('is-show', 'is-error', 'is-amber');
        void toastEl.offsetWidth;
        toastEl.textContent = msg;
        if (isAmber) toastEl.classList.add('is-amber');
        toastEl.classList.add('is-show');
        toastTimer = setTimeout(function () {
          toastEl.classList.remove('is-show');
        }, 3200);
      }

      document.querySelectorAll('[data-otp-component]').forEach(function (root) {
        var hidden = root.querySelector('[data-otp-hidden]');
        var boxes = Array.prototype.slice.call(root.querySelectorAll('[data-otp-box]'));
        var pasteBtn = root.querySelector('[data-otp-paste-btn]');
        if (!hidden || boxes.length !== 6) return;

        function syncHidden() {
          var code = boxes.map(function (b) { return (b.value || '').replace(/\D/g, '').slice(0, 1); }).join('');
          hidden.value = code;
          boxes.forEach(function (b) {
            b.classList.toggle('is-filled', b.value !== '');
            if (b.value !== '') b.classList.remove('is-error');
          });
          root.dispatchEvent(new CustomEvent('otp:change', { detail: { code: code } }));
        }

        function fillFromString(raw) {
          var digits = String(raw || '').replace(/\D/g, '').slice(0, 6);
          if (!digits) return 0;
          for (var i = 0; i < 6; i++) {
            boxes[i].value = digits[i] || '';
          }
          syncHidden();
          var focusIdx = Math.min(digits.length, 5);
          boxes[focusIdx].focus();
          boxes[focusIdx].select();
          return digits.length;
        }

        // Auto-fill jika dibuka lewat query ?code=XXXXXX
        var params = new URLSearchParams(window.location.search);
        var urlCode = (params.get('code') || '').replace(/\D/g, '');
        if (urlCode.length === 6 && !hidden.value) {
          fillFromString(urlCode);
        }

        boxes.forEach(function (box, idx) {
          box.addEventListener('focus', function () {
            box.select();
          });

          box.addEventListener('input', function (e) {
            var cleaned = (box.value || '').replace(/\D/g, '');
            if (cleaned.length > 1) {
              fillFromString(cleaned);
              return;
            }
            box.value = cleaned;
            syncHidden();
            if (cleaned && idx < 5) {
              boxes[idx + 1].focus();
              boxes[idx + 1].select();
            }
          });

          box.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace') {
              if (box.value !== '') {
                box.value = '';
                syncHidden();
              } else if (idx > 0) {
                e.preventDefault();
                boxes[idx - 1].value = '';
                syncHidden();
                boxes[idx - 1].focus();
              }
            } else if (e.key === 'ArrowLeft' && idx > 0) {
              e.preventDefault();
              boxes[idx - 1].focus();
              boxes[idx - 1].select();
            } else if (e.key === 'ArrowRight' && idx < 5) {
              e.preventDefault();
              boxes[idx + 1].focus();
              boxes[idx + 1].select();
            }
          });

          // Dedicated paste handler pada setiap kotak: bebas izin browser & bebas pemotongan spasi
          box.addEventListener('paste', function (e) {
            e.preventDefault();
            var raw = (e.clipboardData || window.clipboardData)?.getData('text') || '';
            var count = fillFromString(raw);
            if (count === 6) {
              showOtpToast('✓ Kode OTP 6 digit berhasil ditempel!', false);
            }
          });
        });

        // Tombol Tempel opsional
        if (pasteBtn) {
          pasteBtn.addEventListener('click', function () {
            if (!navigator.clipboard || typeof navigator.clipboard.readText !== 'function') {
              boxes[0].focus();
              showOtpToast('Tekan Ctrl + V untuk menempel kode OTP tanpa izin browser.', true);
              return;
            }
            navigator.clipboard.readText()
              .then(function (text) {
                var count = fillFromString(text);
                if (count > 0) {
                  showOtpToast('✓ Kode OTP (' + count + ' digit) berhasil ditempel!', false);
                } else {
                  boxes[0].focus();
                  showOtpToast('Clipboard tidak berisi angka kode OTP.', true);
                }
              })
              .catch(function () {
                boxes[0].focus();
                showOtpToast('Tekan Ctrl + V untuk menempel kode OTP tanpa izin browser.', true);
              });
          });
        }

        // Pastikan hidden input tersinkron sebelum submit form
        var parentForm = root.closest('form');
        if (parentForm) {
          parentForm.addEventListener('submit', function () {
            syncHidden();
          });
        }

        syncHidden();
      });

      // Countdown timer untuk tombol Kirim Ulang OTP
      document.querySelectorAll('[data-resend-countdown]').forEach(function (btn) {
        var secs = parseInt(btn.getAttribute('data-resend-countdown'), 10) || 60;
        var baseLabel = btn.getAttribute('data-resend-label') || 'Kirim Ulang Kode OTP';
        if (secs <= 0) return;

        function tick() {
          if (secs <= 0) {
            btn.disabled = false;
            btn.textContent = baseLabel;
            return;
          }
          btn.disabled = true;
          btn.textContent = baseLabel + ' (' + secs + ' detik)';
          secs--;
          setTimeout(tick, 1000);
        }

        tick();
      });
    })();
  </script>
  @endpush
@endonce
