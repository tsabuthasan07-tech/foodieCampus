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
  <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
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
  </script>
  @stack('scripts')
</body>
</html>
