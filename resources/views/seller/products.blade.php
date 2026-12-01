@extends('layouts.seller')
@section('title', 'Produk Saya — FoodieCampus')

@section('content')
  <div class="page-head">
    <div><div class="eyebrow">Katalog</div><h1 class="page-title">Produk saya</h1><p class="page-sub">Kelola menu, harga, ketersediaan Ready Stock, dan status Pre-Order</p></div>
    <a class="btn btn--sm" href="{{ route('seller.products.create') }}">{{ icon('plus', 16) }} Tambah produk</a>
  </div>

  {{-- Filter Pills: Semua, Ready Stock, Pre-Order --}}
  <div class="seller-filter-pills">
    <a href="{{ route('seller.products') }}" class="seller-filter-pill {{ ($filter ?? 'all') === 'all' ? 'is-active' : '' }}">
      Semua <span>({{ $counts['all'] ?? count($products) }})</span>
    </a>
    <a href="{{ route('seller.products', ['filter' => 'ready']) }}" class="seller-filter-pill {{ ($filter ?? 'all') === 'ready' ? 'is-active' : '' }}">
      Ready Stock <span>({{ $counts['ready'] ?? 0 }})</span>
    </a>
    <a href="{{ route('seller.products', ['filter' => 'preorder']) }}" class="seller-filter-pill {{ ($filter ?? 'all') === 'preorder' ? 'is-active' : '' }}">
      Pre-Order <span>({{ $counts['preorder'] ?? 0 }})</span>
    </a>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Produk</th><th>Kategori</th><th class="num">Harga</th><th class="num">Kuota</th><th>Status</th><th class="num">Aksi</th></tr></thead>
        <tbody>
          @forelse ($products as $p)
            @php
              $isActive = (bool) ($p['active'] ?? false);
              $isPo = (bool) ($p['is_preorder'] ?? false);
              $readyMode = $p['ready_stock_mode'] ?? 'unlimited';
              $readyQty = $p['ready_stock_qty'] ?? null;
              $readyMsg = $p['ready_low_stock_message'] ?? '';
            @endphp
            <tr>
              <td>
                <div class="row">
                  <div class="thumb {{ $p['grad'] }} thumb--xs">
                    @if (! empty($p['image_url']))
                      <img src="{{ $p['image_url'] }}" alt="{{ $p['name'] }}">
                    @else
                      <span class="fc-thumb-fallback-icon" aria-hidden="true">{{ icon('box', 16) }}</span>
                    @endif
                  </div>
                  <div>
                    <div class="cell-main">{{ $p['name'] }}</div>
                    <div class="cell-sub">
                      {{ $p['store'] }} ·
                      @if ($isPo)
                        <span style="color:#047857;font-weight:700">PO Aktif</span>
                      @elseif ($readyMode === 'limited')
                        <span style="color:#C2410C;font-weight:700">Sisa {{ $readyQty }} · Hampir Habis</span>
                      @elseif ($readyMode === 'out_of_stock')
                        <span style="color:#DC2626;font-weight:700">Stok Habis</span>
                      @else
                        <span style="color:#15803D;font-weight:700">Ready Stock</span>
                      @endif
                    </div>
                  </div>
                </div>
              </td>
              <td><span class="badge badge--gray">{{ $p['cat'] }}</span></td>
              <td class="num">
                <div class="strong">{{ rp($p['price']) }}</div>
                <div style="font-size:0.78rem;color:#059669;font-weight:500;margin-top:2px">
                  Terima bersih {{ rp(\App\Models\Order::sellerNetFor((int) $p['price'])) }}
                </div>
              </td>
              <td class="num">
                @if ($isPo)
                  {{ $p['quota'] }} / {{ $p['totalQuota'] }}
                @else
                  <span class="badge badge--gray">Non-PO</span>
                @endif
              </td>
              <td>
                <form method="POST" action="{{ route('seller.products.toggle', $p['id']) }}" class="fc-status-wrap">
                  @csrf
                  <button type="submit" class="fc-switch-btn {{ $isActive ? 'is-on' : '' }}" aria-label="Ubah status aktif {{ $p['name'] }}">
                    <span class="fc-switch-btn__knob"></span>
                  </button>
                  <span class="fc-status-label {{ $isActive ? 'is-on' : '' }}">{{ $isActive ? 'Aktif' : 'Nonaktif' }}</span>
                </form>
              </td>
              <td class="num">
                <div class="seller-actions-cell">
                  <a class="btn btn--outline btn--sm" href="{{ route('seller.products.edit', $p['id']) }}" title="Edit produk">{{ icon('edit', 13) }}</a>

                  @if ($isPo)
                    <a class="po-action-btn po-action-btn--active" href="{{ route('seller.preorder', $p['id']) }}">
                      {{ icon('clock', 13) }} PO Aktif
                    </a>
                  @else
                    <button type="button"
                            class="ready-toggle-btn {{ $readyMode === 'limited' ? 'ready-toggle-btn--limited' : ($readyMode === 'out_of_stock' ? 'ready-toggle-btn--out' : 'ready-toggle-btn--available') }}"
                            title="Klik tombol status untuk ubah Ready Stock, atur sisa stok (<10), atau tandai Stok Habis."
                            data-open-stock-modal
                            data-action="{{ route('seller.products.ready-stock', $p['id']) }}"
                            data-name="{{ $p['name'] }}"
                            data-mode="{{ $readyMode }}"
                            data-qty="{{ $readyQty ?? 5 }}"
                            data-msg="{{ $readyMsg }}">
                      @if ($readyMode === 'limited')
                        Sisa {{ $readyQty }} · Hampir Habis
                      @elseif ($readyMode === 'out_of_stock')
                        Stok Habis
                      @else
                        Ready Stock
                      @endif
                    </button>
                    <a class="po-action-btn po-action-btn--idle" href="{{ route('seller.preorder', $p['id']) }}">
                      {{ icon('clock', 13) }} Buka PO
                    </a>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="center muted" style="padding:28px">
                @if (($filter ?? 'all') === 'ready')
                  Belum ada produk Ready Stock.
                @elseif (($filter ?? 'all') === 'preorder')
                  Belum ada produk Pre-Order yang aktif.
                @else
                  Belum ada produk. Klik <b>Tambah produk</b> untuk mulai berjualan.
                @endif
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  <div class="tiny muted mt-8">Klik tombol status untuk ubah Ready Stock, atur sisa stok (&lt;10), atau tandai Stok Habis.</div>
  <div class="alert alert--info mt-12">{{ icon('clock', 15) }}<span>Produk Ready Stock dapat langsung diatur ketersediaannya melalui tombol status, atau klik <b>Buka PO</b> untuk mengaktifkan sistem kuota Pre-Order.</span></div>
@endsection

@push('modals')
  {{-- Modal Atur Status & Stok Produk (ditempatkan di root sebelum </body>) --}}
  <div id="ready-stock-modal" class="stock-modal-backdrop" aria-hidden="true">
    <div class="stock-modal-card" role="dialog" aria-modal="true" aria-labelledby="stock-modal-title">
      <div class="between" style="gap:10px">
        <div>
          <div class="eyebrow">Ketersediaan Ready Stock</div>
          <h3 id="stock-modal-title" style="font-size:18px;font-weight:800;margin-top:2px">Atur Status &amp; Stok Produk</h3>
          <div id="stock-modal-product-name" class="small muted mt-4"></div>
        </div>
        <button type="button" id="close-stock-modal-x" class="logo-file-card__remove" aria-label="Tutup modal">&times;</button>
      </div>

      <form id="ready-stock-form" method="POST" action="" class="stack mt-16" style="gap:10px">
        @csrf
        @method('PATCH')

        <label class="radio-card">
          <input type="radio" name="ready_stock_mode" value="unlimited">
          <div class="grow">
            <div class="radio-card__title">Ready Stock (Tersedia)</div>
            <div class="radio-card__sub">Produk tersedia tanpa batas kuota. Pembeli dapat memesan bebas kapan saja.</div>
          </div>
        </label>

        <div class="radio-card" style="flex-direction:column;gap:0">
          <label class="row" style="gap:11px;align-items:flex-start;width:100%;cursor:pointer">
            <input type="radio" name="ready_stock_mode" value="limited">
            <div class="grow">
              <div class="radio-card__title">Stok Hampir Habis (Di Bawah 10)</div>
              <div class="radio-card__sub">Masukkan jumlah sisa porsi (1–9) agar pembeli melihat peringatan stok menipis. Jika semua sisa porsi dibeli, status otomatis berubah menjadi Stok Habis.</div>
            </div>
          </label>
          <div id="stock-limited-fields" class="stock-limited-fields" style="width:100%">
            <div class="stock-limited-fields__inner">
              <div class="stock-limited-fields__content">
                <div class="field">
                  <label class="label" for="modal-ready-qty">Jumlah sisa porsi (1–9)</label>
                  <input class="input" id="modal-ready-qty" name="ready_stock_qty" type="number" min="1" max="9" value="5">
                </div>
                <div class="field">
                  <label class="label" for="modal-ready-msg">Pesan untuk pembeli (opsional)</label>
                  <input class="input" id="modal-ready-msg" name="ready_low_stock_message" type="text" maxlength="160" placeholder="Contoh: Stok tinggal sedikit, buruan checkout sebelum habis!">
                </div>
              </div>
            </div>
          </div>
        </div>

        <label class="radio-card">
          <input type="radio" name="ready_stock_mode" value="out_of_stock">
          <div class="grow">
            <div class="radio-card__title">Stok Habis</div>
            <div class="radio-card__sub">Produk ditandai habis sementara. Pembeli tidak dapat memesan sampai Anda mengubahnya kembali menjadi Ready Stock.</div>
          </div>
        </label>

        <div class="row" style="justify-content:flex-end;gap:10px;margin-top:10px">
          <button type="button" id="close-stock-modal-btn" class="fc-btn-secondary btn--sm">Batal</button>
          <button type="submit" class="fc-btn-primary btn--sm">{{ icon('check', 14) }} Simpan Status</button>
        </div>
      </form>
    </div>
  </div>
@endpush

@push('scripts')
<script>
  (function () {
    var modal = document.getElementById('ready-stock-modal');
    var form = document.getElementById('ready-stock-form');
    var nameEl = document.getElementById('stock-modal-product-name');
    var limitedFields = document.getElementById('stock-limited-fields');
    var qtyInput = document.getElementById('modal-ready-qty');
    var msgInput = document.getElementById('modal-ready-msg');
    var closeX = document.getElementById('close-stock-modal-x');
    var closeBtn = document.getElementById('close-stock-modal-btn');

    if (!modal || !form) return;

    function syncLimitedVisibility() {
      var checked = form.querySelector('input[name="ready_stock_mode"]:checked');
      var isLimited = checked && checked.value === 'limited';
      if (limitedFields) limitedFields.classList.toggle('is-visible', Boolean(isLimited));
      if (qtyInput) qtyInput.required = Boolean(isLimited);
    }

    function openModal(btn) {
      form.action = btn.getAttribute('data-action') || '';
      if (nameEl) nameEl.textContent = btn.getAttribute('data-name') || '';

      var mode = btn.getAttribute('data-mode') || 'unlimited';
      var radio = form.querySelector('input[name="ready_stock_mode"][value="' + mode + '"]');
      if (radio) radio.checked = true;

      if (qtyInput) qtyInput.value = btn.getAttribute('data-qty') || '5';
      if (msgInput) msgInput.value = btn.getAttribute('data-msg') || '';

      syncLimitedVisibility();
      modal.classList.add('is-open');
      modal.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = 'hidden';
    }

    function closeModal() {
      modal.classList.remove('is-open');
      modal.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-open-stock-modal]').forEach(function (btn) {
      btn.addEventListener('click', function () { openModal(btn); });
    });

    form.querySelectorAll('input[name="ready_stock_mode"]').forEach(function (r) {
      r.addEventListener('change', syncLimitedVisibility);
    });

    if (closeX) closeX.addEventListener('click', closeModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
      if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
    });
  })();
</script>
@endpush
