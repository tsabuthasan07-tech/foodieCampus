/* ============================================================
   FoodieCampus — interaksi UI ringan (toast, modal konfirmasi,
   qty stepper, kartu yang bisa diklik). Tanpa build step.
   ============================================================ */
(function () {
  'use strict';

  var ICON_OK = '<svg class="ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>';
  var ICON_ALERT = '<svg class="ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 21h20L12 3Z"/><path d="M12 9v5M12 17.5v.5"/></svg>';

  function rp(n) {
    return 'Rp' + Number(n || 0).toLocaleString('id-ID');
  }

  function toast(msg, ok) {
    var root = document.getElementById('toast-root');
    if (!root) return;
    var el = document.createElement('div');
    el.className = 'toast';
    el.innerHTML = ok === false ? ICON_ALERT : ICON_OK;
    var span = document.createElement('span');
    span.textContent = msg;
    el.appendChild(span);
    root.appendChild(el);
    setTimeout(function () {
      el.style.transition = 'opacity .25s ease';
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 260);
    }, 2600);
  }
  window.fcToast = toast;

  function closeModal() {
    var root = document.getElementById('modal-root');
    if (root) root.innerHTML = '';
  }

  function openModal(opts) {
    var root = document.getElementById('modal-root');
    if (!root) return;
    root.innerHTML =
      '<div class="modal" data-modal-backdrop>' +
      '<div class="modal__card" role="dialog" aria-modal="true">' +
      '<div class="modal__icon">' + (opts.danger ? ICON_ALERT : ICON_OK) + '</div>' +
      '<h3></h3><p></p>' +
      '<div class="modal__actions">' +
      '<button type="button" class="btn btn--outline" data-modal-cancel>Batal</button>' +
      '<button type="button" class="btn' + (opts.danger ? ' btn--danger' : '') + '" data-modal-confirm></button>' +
      '</div></div></div>';
    root.querySelector('h3').textContent = opts.title;
    root.querySelector('p').textContent = opts.text;
    root.querySelector('[data-modal-confirm]').textContent = opts.confirm || 'Ya, lanjutkan';
    root.querySelector('[data-modal-confirm]').onclick = function () {
      closeModal();
      if (opts.onConfirm) opts.onConfirm();
    };
  }

  function runToast(el) {
    var msg = el.getAttribute('data-toast');
    if (msg) toast(msg, el.getAttribute('data-toast-ok') !== '0');
  }

  document.addEventListener('click', function (e) {
    var t = e.target;

    // Modal
    if (t.closest('[data-modal-cancel]')) return closeModal();
    if (t.matches('[data-modal-backdrop]')) return closeModal();

    // Toast / konfirmasi (hanya tombol/link, bukan input checkbox)
    var act = t.closest('[data-toast]');
    if (act && !act.matches('input, select, textarea, form')) {
      e.preventDefault();
      if (act.hasAttribute('data-confirm-title')) {
        openModal({
          title: act.getAttribute('data-confirm-title'),
          text: act.getAttribute('data-confirm-text') || '',
          confirm: act.getAttribute('data-confirm-label'),
          danger: act.hasAttribute('data-confirm-danger'),
          onConfirm: function () { runToast(act); },
        });
      } else {
        runToast(act);
      }
      return;
    }

    // Qty stepper (halaman produk)
    var step = t.closest('[data-qty-step]');
    if (step) {
      var input = document.querySelector('input[data-qty-input]');
      if (!input) return;
      var qty = Math.max(1, Math.min(20, (parseInt(input.value, 10) || 1) + parseInt(step.getAttribute('data-qty-step'), 10)));
      input.value = qty;
      document.querySelectorAll('[data-qty-display]').forEach(function (n) { n.textContent = qty; });
      var price = parseInt(input.getAttribute('data-price'), 10) || 0;
      document.querySelectorAll('[data-qty-total]').forEach(function (n) { n.textContent = rp(price * qty); });
      return;
    }

    // Kartu yang bisa diklik
    var card = t.closest('[data-href]');
    if (card && !t.closest('a, button, input, label, select, textarea, form')) {
      window.location.href = card.getAttribute('data-href');
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeModal();
    if (e.key === 'Enter') {
      var card = e.target.closest && e.target.closest('[data-href]');
      if (card && card === e.target) window.location.href = card.getAttribute('data-href');
    }
  });

  document.addEventListener('DOMContentLoaded', function () {
    if (window.__flashToast) toast(window.__flashToast.msg, window.__flashToast.ok);
  });
})();
