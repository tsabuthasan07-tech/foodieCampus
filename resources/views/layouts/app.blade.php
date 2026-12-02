<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <meta name="description" content="FoodieCampus — marketplace pre-order F&B mahasiswa" />
  <title>@yield('title', 'FoodieCampus')</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='24' fill='%23EA580C'/><path d='M26 52h48a24 24 0 0 1-48 0Z' fill='none' stroke='%23FFFFFF' stroke-width='7' stroke-linecap='round' stroke-linejoin='round'/><path d='M36 78h28M40 34v-8M50 32v-10M60 34v-8' fill='none' stroke='%23FFFFFF' stroke-width='6' stroke-linecap='round'/></svg>" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" />
  <link rel="stylesheet" href="{{ asset('styles.css') }}?v={{ filemtime(public_path('styles.css')) }}" />
  <link rel="stylesheet" href="{{ asset('footer.css') }}?v={{ filemtime(public_path('footer.css')) }}" />
  <style>
    .password-wrap{position:relative;display:flex;align-items:center}
    .password-wrap .input{width:100%;padding-right:42px}
    .password-toggle{position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:0;padding:4px;cursor:pointer;color:var(--muted,#6b7280);display:inline-flex;align-items:center;justify-content:center}
    .password-toggle:hover{color:var(--text,#111827)}
    .role-switch a{border:0;background:transparent;padding:6px 12px;border-radius:999px;font-size:12px;font-weight:700;color:var(--muted,#6b7280)}
    .role-switch a.active{background:#fff;color:var(--text,#111827);box-shadow:0 1px 3px rgba(0,0,0,.08)}
  </style>
</head>
<body>
  <div id="app">
    @yield('body')
  </div>
  <div id="toast-root"></div>
  <div id="modal-root"></div>
  @stack('modals')

  @if (session('toast'))
    <script>window.__flashToast = @json(session('toast'));</script>
  @endif
  <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js" defer></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js" defer></script>
  <script src="{{ asset('js/app.js') }}" defer></script>
  <script>
    window.fcInitDateTimePickers = function (root) {
      if (typeof window.flatpickr !== 'function') return;
      var scope = root || document;
      var localeId = (window.flatpickr.l10ns && window.flatpickr.l10ns.id) ? window.flatpickr.l10ns.id : 'default';

      scope.querySelectorAll('input[type="datetime-local"]:not([data-fc-fp-ready])').forEach(function (el) {
        var initialVal = el.value || '';
        el.setAttribute('data-fc-fp-ready', '1');
        el.setAttribute('data-fc-picker', 'datetime');
        el.type = 'text';
        el.value = initialVal;
        window.flatpickr(el, {
          locale: localeId,
          enableTime: true,
          time_24hr: true,
          dateFormat: 'Y-m-d\\TH:i',
          altInput: true,
          altFormat: 'd M Y, H:i',
          altInputClass: el.className + ' fc-fp-input',
          disableMobile: true,
          defaultDate: initialVal || null,
          onChange: function () {
            el.dispatchEvent(new Event('change', { bubbles: true }));
          }
        });
      });

      scope.querySelectorAll('input[type="date"]:not([data-fc-fp-ready])').forEach(function (el) {
        var initialVal = el.value || '';
        el.setAttribute('data-fc-fp-ready', '1');
        el.setAttribute('data-fc-picker', 'date');
        el.type = 'text';
        el.value = initialVal;
        window.flatpickr(el, {
          locale: localeId,
          dateFormat: 'Y-m-d',
          altInput: true,
          altFormat: 'd M Y',
          altInputClass: el.className + ' fc-fp-input',
          disableMobile: true,
          defaultDate: initialVal || null,
          onChange: function () {
            el.dispatchEvent(new Event('change', { bubbles: true }));
          }
        });
      });

      scope.querySelectorAll('input[type="time"]:not([data-fc-fp-ready])').forEach(function (el) {
        var initialVal = el.value || '';
        el.setAttribute('data-fc-fp-ready', '1');
        el.setAttribute('data-fc-picker', 'time');
        el.type = 'text';
        el.value = initialVal;
        window.flatpickr(el, {
          locale: localeId,
          enableTime: true,
          noCalendar: true,
          time_24hr: true,
          dateFormat: 'H:i',
          disableMobile: true,
          defaultDate: initialVal || null,
          onChange: function () {
            el.dispatchEvent(new Event('change', { bubbles: true }));
          }
        });
      });
    };

    document.addEventListener('DOMContentLoaded', function () {
      window.fcInitDateTimePickers(document);
    });

    document.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-toggle-password]');
      if (!btn) return;
      var input = document.getElementById(btn.getAttribute('data-toggle-password'));
      if (!input) return;
      var showing = input.type === 'text';
      input.type = showing ? 'password' : 'text';
      var openIcon = btn.querySelector('.eye-open');
      var closedIcon = btn.querySelector('.eye-closed');
      if (openIcon) openIcon.style.display = showing ? '' : 'none';
      if (closedIcon) closedIcon.style.display = showing ? 'none' : '';
    });
    document.addEventListener('click', function (e) {
      var toggle = e.target.closest('[data-hours-toggle]');
      if (!toggle) return;
      var acc = toggle.closest('[data-hours-acc]');
      if (acc) acc.classList.toggle('is-open');
    });

    // Lightweight hover/touch link prefetching untuk navigasi menu lebih instan
    (function () {
      if (navigator.connection && (navigator.connection.saveData || /2g/.test(navigator.connection.effectiveType || ''))) return;
      var prefetched = new Set();
      var timer = null;
      var skipPattern = /\/(logout|delete|remove|cancel|approve|reject|verify|mark-all-read|payment)/i;

      function canPrefetch(a) {
        if (!a || !a.href) return false;
        if (a.hasAttribute('download') || a.hasAttribute('data-no-prefetch')) return false;
        if (a.target && a.target !== '_self') return false;
        var href = a.getAttribute('href') || '';
        if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0 || href.indexOf('mailto:') === 0 || href.indexOf('tel:') === 0) return false;
        try {
          var url = new URL(a.href, window.location.origin);
          if (url.origin !== window.location.origin) return false;
          if (url.pathname === window.location.pathname && url.search === window.location.search) return false;
          if (skipPattern.test(url.pathname)) return false;
          return url.href;
        } catch (err) {
          return false;
        }
      }

      function doPrefetch(href) {
        if (!href || prefetched.has(href)) return;
        prefetched.add(href);
        var link = document.createElement('link');
        link.rel = 'prefetch';
        link.as = 'document';
        link.href = href;
        document.head.appendChild(link);
      }

      document.addEventListener('mouseover', function (e) {
        var a = e.target.closest('a[href]');
        var href = canPrefetch(a);
        if (!href) return;
        clearTimeout(timer);
        timer = setTimeout(function () { doPrefetch(href); }, 65);
      }, { passive: true });

      document.addEventListener('mouseout', function () {
        clearTimeout(timer);
      }, { passive: true });

      document.addEventListener('touchstart', function (e) {
        var a = e.target.closest('a[href]');
        var href = canPrefetch(a);
        if (href) doPrefetch(href);
      }, { passive: true });
    })();

    // Global Custom Validation Popover (menggantikan tooltip bawaan browser)
    (function () {
      var activePop = null;
      var activeField = null;

      function clearPopover() {
        if (activePop && activePop.parentNode) activePop.parentNode.removeChild(activePop);
        if (activeField) activeField.classList.remove('fc-field-invalid');
        activePop = null;
        activeField = null;
      }

      window.fcShowValidationPopover = function (field, message, tone) {
        clearPopover();
        if (!field) return;

        var isDanger = tone === 'danger';
        field.classList.add('fc-field-invalid');
        activeField = field;

        var pop = document.createElement('div');
        pop.className = 'fc-val-popover' + (isDanger ? ' fc-val-popover--danger' : '');
        pop.setAttribute('role', 'alert');
        pop.innerHTML =
          '<span class="fc-val-popover__ico" aria-hidden="true">' +
            '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>' +
          '</span>' +
          '<span class="fc-val-popover__msg"></span>';
        pop.querySelector('.fc-val-popover__msg').textContent = message;

        var anchor = field.closest('.fc-email-suffix-group, .fc-input-with-action, .fc-custom-select, .fc-cdd') || field;
        var parent = anchor.parentElement;
        if (parent) {
          if (getComputedStyle(parent).position === 'static') {
            parent.style.position = 'relative';
          }
          anchor.insertAdjacentElement('afterend', pop);
        } else {
          document.body.appendChild(pop);
        }
        activePop = pop;

        if (typeof field.focus === 'function' && field.type !== 'hidden') {
          field.focus({ preventScroll: false });
        }
        anchor.scrollIntoView({ behavior: 'smooth', block: 'center' });
      };

      document.addEventListener('input', function (e) {
        if (activeField && e.target === activeField) clearPopover();
      }, true);
      document.addEventListener('change', function (e) {
        if (activeField && e.target === activeField) clearPopover();
      }, true);
      document.addEventListener('click', function (e) {
        if (activePop && !activePop.contains(e.target) && e.target !== activeField) {
          clearPopover();
        }
      });

      document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.matches('form[novalidate]')) return;

        var fields = form.querySelectorAll('input, textarea, select');
        for (var i = 0; i < fields.length; i++) {
          var f = fields[i];
          if (f.disabled) continue;

          var val = (f.value || '').trim();
          var isRequired = f.hasAttribute('required');
          var minLen = parseInt(f.getAttribute('minlength') || '0', 10);
          var customMsg = f.getAttribute('data-val-msg') || '';
          var tone = f.getAttribute('data-val-tone') || form.getAttribute('data-val-tone') || 'orange';

          if (isRequired && val === '') {
            e.preventDefault();
            var labelText = f.getAttribute('data-val-label') || 'Kolom ini';
            var msg = customMsg || (labelText + ' wajib diisi.');
            var focusTarget = f.type === 'hidden' && f.getAttribute('data-focus-target')
              ? document.querySelector(f.getAttribute('data-focus-target'))
              : f;
            window.fcShowValidationPopover(focusTarget || f, msg, tone);
            return;
          }

          if (minLen > 0 && val !== '' && val.length < minLen) {
            e.preventDefault();
            var minLabel = f.getAttribute('data-val-label') || 'Kolom ini';
            var minMsg = f.getAttribute('data-val-min-msg') || (minLabel + ' wajib diisi minimal ' + minLen + ' karakter.');
            window.fcShowValidationPopover(f, minMsg, tone);
            return;
          }
        }
      }, true);
    })();
  </script>
  @stack('scripts')
</body>
</html>
