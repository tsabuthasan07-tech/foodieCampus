@extends('layouts.seller')
@section('title', ($p ? 'Edit' : 'Tambah').' Produk — FoodieCampus')

@section('content')
  @php
    $existingImageUrl = $p['image_url'] ?? null;
    $existingFileName = ! empty($p['image']) ? basename($p['image']) : 'foto-produk.jpg';
  @endphp

  <a class="back-btn" href="{{ route('seller.products') }}">{{ icon('arrowLeft', 16) }} Kembali ke produk</a>
  <div class="page-head">
    <div>
      <div class="eyebrow">Katalog</div>
      <h1 class="page-title">{{ $p ? 'Edit produk' : 'Tambah produk' }}</h1>
      <p class="page-sub">Informasi ini akan tampil di halaman pembeli.</p>
    </div>
  </div>

  <form id="seller-product-form"
        method="POST"
        action="{{ $p ? route('seller.products.update', $p['id']) : route('seller.products.store') }}"
        enctype="multipart/form-data">
    @csrf
    @if ($p)
      @method('PUT')
    @endif

    @if ($errors->any())
      <div class="alert alert--red" style="margin-bottom:16px">
        {{ icon('alert', 16) }}
        <div>
          <b>Produk belum dapat disimpan, periksa kembali data berikut:</b>
          <ul style="margin:4px 0 0;padding-left:18px">
            @foreach ($errors->all() as $err)
              <li>{{ $err }}</li>
            @endforeach
          </ul>
        </div>
      </div>
    @endif

    <div class="split">
      <div class="stack">
        <div class="card card--pad">
          <h3 style="font-size:15px;font-weight:800">Informasi produk</h3>
          <div class="stack mt-16">
            <div class="field">
              <label class="label" for="name">Nama produk</label>
              <input class="input" id="name" name="name" value="{{ old('name', $p['name'] ?? '') }}" placeholder="Contoh: Nasi Ayam Geprek Sambal Matah" required>
              @error('name')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
            </div>
            <div class="form-grid">
              <div class="field">
                <label class="label" for="cat">Kategori</label>
                <div class="fc-select-wrap">
                  <select class="select" id="cat" name="cat" required>
                    @foreach ($categories as $c)
                      <option value="{{ $c }}" @selected(old('cat', $p['cat'] ?? null) === $c)>{{ $c }}</option>
                    @endforeach
                  </select>
                  <span class="fc-dropdown-circle fc-dropdown-circle--sm" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                  </span>
                </div>
                @error('cat')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
              </div>
              @php
                $minProductPrice = (int) config('foodiecampus.min_product_price', 5000);
              @endphp
              <div class="field">
                <label class="label" for="price">Harga (Rp)</label>
                <input class="input" id="price" name="price" type="number" min="{{ $minProductPrice }}" value="{{ old('price', $p['price'] ?? '') }}" placeholder="18000" required>
                <div class="hint">Minimal harga produk {{ rp($minProductPrice) }}</div>
                @error('price')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
              </div>
            </div>

            <div class="field">
              <label class="label" for="discount_price">Harga Diskon (Opsional)</label>
              <input class="input" id="discount_price" name="discount_price" type="number" min="1" value="{{ old('discount_price', $p['discount_price'] ?? '') }}" placeholder="Kosongkan jika tidak diskon">
              <div class="hint">Jika diisi, harus lebih kecil dari harga normal. Pembeli akan melihat harga diskon dan harga normal dicoret.</div>
              @error('discount_price')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
            </div>

            {{-- Simulasi Estimasi Terima Bersih (Real-Time) --}}
            @php
              $initPrice = max(0, (int) old('price', $p['price'] ?? 0));
              $initComm = \App\Models\Order::sellerCommissionFor($initPrice);
              $initNet = \App\Models\Order::sellerNetFor($initPrice);
            @endphp
            <div class="fc-price-sim-card" id="fc-price-sim-card" data-rate="{{ \App\Models\Order::sellerCommissionRate() }}" data-min-price="{{ $minProductPrice }}">
              <div id="fc-sim-min-warn" style="display:none;margin-bottom:10px;padding:8px 10px;border-radius:10px;background:#FEF2F2;border:1px solid #FECACA;color:#B91C1C;font-size:12px;font-weight:700">
                ⚠ Harga dasar produk minimal {{ rp($minProductPrice) }}
              </div>
              <div class="fc-price-sim-row">
                <span class="muted">Harga tayang ke pembeli</span>
                <span id="fc-sim-gross" style="color:#334155;font-weight:600">{{ rp($initPrice) }}</span>
              </div>
              <div class="fc-price-sim-row mt-4">
                <span class="muted">Komisi platform (5%)</span>
                <span id="fc-sim-comm" style="color:#DC2626;font-weight:600">−{{ rp($initComm) }}</span>
              </div>
              <div class="fc-price-sim-div"></div>
              <div class="fc-price-sim-row">
                <strong style="color:#0F172A">Estimasi diterima bersih</strong>
                <strong id="fc-sim-net" style="color:#047857;font-weight:700;font-size:0.92rem">{{ rp($initNet) }}</strong>
              </div>
              <div class="fc-price-sim-note">
                Komisi 5% berlaku seragam untuk Midtrans/QRIS &amp; COD. Biaya layanan {{ rp(\App\Models\Order::buyerServiceFee()) }} ditanggung pembeli (pada pesanan COD, uang layanan {{ rp(\App\Models\Order::buyerServiceFee()) }} dari pembeli ikut disetorkan otomatis bersama komisi).
              </div>
            </div>
            <div class="field">
              <label class="label" for="desc">Deskripsi</label>
              <textarea class="textarea" id="desc" name="desc" placeholder="Jelaskan porsi, bahan, dan level pedas...">{{ old('desc', $p['desc'] ?? '') }}</textarea>
              @error('desc')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
            </div>
          </div>
        </div>

        {{-- Varian & Opsi Dropdown Pembeli --}}
        <div class="card card--pad">
          <div class="between wrap" style="gap:10px">
            <div>
              <h3 style="font-size:15px;font-weight:800">Varian &amp; Opsi Dropdown Pembeli</h3>
              <p class="tiny muted mt-4">Tambahkan pilihan seperti tingkat kepedasan, ukuran porsi, atau topping berbayar.</p>
            </div>
            <button type="button" id="add-option-group-btn" class="btn btn--sm" style="background:#F97316;border-color:#F97316">
              {{ icon('plus', 14) }} Tambah Kategori Opsi
            </button>
          </div>

          <div class="quick-tpl-row">
            <button type="button" class="quick-tpl-btn" data-quick-tpl="spicy">+ Tingkat Kepedasan</button>
            <button type="button" class="quick-tpl-btn" data-quick-tpl="portion">+ Ukuran Porsi</button>
            <button type="button" class="quick-tpl-btn" data-quick-tpl="topping">+ Tambahan Topping</button>
          </div>

          <div id="option-groups-container" class="stack mt-16" style="gap:14px"></div>
          <div id="option-groups-empty" class="tiny muted mt-16">Belum ada kategori opsi. Klik tombol di atas jika menu ini memiliki pilihan varian.</div>
          <div id="option-groups-saved-msg" class="alert alert--green mt-16" style="display:none">
            {{ icon('check', 15) }}<span id="option-groups-saved-text">Kategori opsi siap disimpan bersama produk.</span>
          </div>

          <div class="product-form-actions">
            <button type="button" id="cancel-options-btn" class="product-form-btn-cancel">Batal</button>
            <button type="button" id="save-options-btn" class="product-form-btn-save">
              {{ icon('check', 16) }} Simpan Kategori
            </button>
          </div>
        </div>

        {{-- Galeri Foto Produk (3 Slot + Modal Cropper Pan & Zoom) --}}
        @php
          $galleryItems = $p['gallery_items'] ?? [];
          $filledCount = count($galleryItems);
        @endphp
        <div class="card card--pad">
          <div class="between wrap" style="gap:8px">
            <div>
              <h3 style="font-size:15px;font-weight:800">Foto produk</h3>
              <p class="tiny muted mt-4">Unggah hingga 3 foto (JPG/PNG/WEBP, maks. 2MB/foto). Foto pertama tampil di katalog.</p>
            </div>
            <span class="badge badge--ready" id="fc-gallery-counter">{{ $filledCount }} / 3 foto</span>
          </div>

          <div class="fc-seller-gallery-grid mt-16" id="fc-seller-gallery-grid">
            @for ($slotIdx = 0; $slotIdx < 3; $slotIdx++)
              @php
                $item = $galleryItems[$slotIdx] ?? null;
                $slotUrl = $item['url'] ?? '';
                $slotPath = $item['path'] ?? '';
                $slotLabel = $slotIdx === 0 ? 'Foto Utama' : 'Foto '.($slotIdx + 1);
                $slotReq = $slotIdx === 0 ? 'Wajib' : 'Opsional';
              @endphp
              <div class="fc-gallery-slot {{ $slotUrl ? 'has-photo' : '' }}" data-slot-idx="{{ $slotIdx }}">
                <input type="file" name="gallery_files[{{ $slotIdx }}]" id="gallery-file-{{ $slotIdx }}" accept="image/png,image/jpeg,image/webp" hidden>
                <input type="hidden" name="gallery_existing[{{ $slotIdx }}]" id="gallery-existing-{{ $slotIdx }}" value="{{ $slotPath }}">

                <div class="fc-gallery-slot__drop" data-slot-trigger="{{ $slotIdx }}" role="button" tabindex="0" aria-label="Unggah {{ $slotLabel }}">
                  <div class="fc-gallery-slot__empty" data-slot-empty="{{ $slotIdx }}" @if ($slotUrl) style="display:none" @endif>
                    <div class="fc-gallery-slot__icon">
                      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#F97316" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M4 17v1a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-1"/>
                      </svg>
                    </div>
                    <strong class="small">{{ $slotLabel }}</strong>
                    <span class="tiny muted">{{ $slotReq }} · Klik / Seret</span>
                  </div>

                  <div class="fc-gallery-slot__preview" data-slot-preview="{{ $slotIdx }}" @if (! $slotUrl) style="display:none" @endif>
                    <img src="{{ $slotUrl }}" alt="{{ $slotLabel }}" data-slot-img="{{ $slotIdx }}">
                    @if ($slotIdx === 0)
                      <span class="fc-slot-primary-badge">Utama</span>
                    @endif
                  </div>
                </div>

                <div class="fc-gallery-slot__actions" data-slot-actions="{{ $slotIdx }}" @if (! $slotUrl) style="display:none" @endif>
                  @if ($slotIdx > 0)
                    <button type="button" class="fc-slot-btn-primary" data-make-primary="{{ $slotIdx }}">Jadikan Utama</button>
                  @else
                    <button type="button" class="fc-slot-btn-replace" data-slot-trigger="{{ $slotIdx }}">Ganti Foto</button>
                  @endif
                  <button type="button" class="fc-slot-btn-del" data-delete-slot="{{ $slotIdx }}" aria-label="Hapus {{ $slotLabel }}">✕</button>
                </div>
              </div>
            @endfor
          </div>

          @error('image')<div class="hint" style="color:var(--red);margin-top:8px">{{ $message }}</div>@enderror
          @error('gallery_files.*')<div class="hint" style="color:var(--red);margin-top:8px">{{ $message }}</div>@enderror
        </div>
      </div>

      <div class="stack">
        <div class="card card--pad">
          <h3 style="font-size:15px;font-weight:800">Status</h3>
          <div class="between mt-16">
            <div><div class="small strong">Tampilkan produk</div><div class="tiny muted">Produk aktif bisa dilihat pembeli</div></div>
            <label class="switch">
              <input type="hidden" name="is_active" value="0">
              <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $p['active'] ?? true))>
              <span></span>
            </label>
          </div>
          <hr class="divider">
          <div class="between">
            <div><div class="small strong">Buka pre-order</div><div class="tiny muted">Aktifkan hanya jika produk sistem PO (default: Ready Stock)</div></div>
            <label class="switch">
              <input type="hidden" name="is_preorder" value="0">
              <input type="checkbox" name="is_preorder" value="1" @checked(old('is_preorder', $p['is_preorder'] ?? false))>
              <span></span>
            </label>
          </div>
        </div>
        <div class="card card--pad">
          <div class="alert alert--info">{{ icon('shield', 15) }}<span>Produk baru akan ditinjau admin sebelum tampil di beranda. Biasanya kurang dari 1 jam.</span></div>
          <button class="fc-btn-primary btn--block btn--lg mt-16" type="submit">{{ icon('check', 17) }} Simpan produk</button>
          <a class="fc-btn-secondary btn--block mt-8" href="{{ route('seller.products') }}">Batal</a>
        </div>
      </div>
    </div>
  </form>
  <div id="fc-top-toast" class="fc-top-toast" role="status" aria-live="polite"></div>
@endsection

@push('modals')
  <div id="fc-cropper-modal" class="fc-reject-modal-backdrop" hidden>
    <div class="fc-cropper-card" role="dialog" aria-modal="true" aria-labelledby="fc-cropper-title">
      <div class="between" style="margin-bottom:12px">
        <div>
          <h3 id="fc-cropper-title" style="margin:0;font-size:16px;font-weight:800;color:#0F172A">Atur Posisi &amp; Potong Foto</h3>
          <p class="tiny muted mt-4" style="margin-bottom:0">Geser dan perbesar foto agar makanan tepat di tengah bingkai 4:3.</p>
        </div>
        <button type="button" class="fc-meetup-close-btn" id="fc-cropper-x" aria-label="Tutup">&times;</button>
      </div>

      <input type="file" id="fc-cropper-picker" accept="image/png,image/jpeg,image/webp" hidden>

      {{-- Header Nama File di ATAS bingkai 4:3 (tidak menutupi foto) --}}
      <div id="product-upload-badge" class="fc-crop-meta-bar" style="display:none"></div>

      {{-- Viewport 4:3 Murni Tanpa Overlay / Padding / Border Dalam --}}
      <div id="product-upload-box" class="fc-crop-viewport" role="button" tabindex="0" aria-label="Pilih atau seret foto produk">
        <div id="product-upload-empty" class="fc-crop-empty">
          <div class="logo-dropzone__title">Seret &amp; lepas foto di sini atau klik untuk memilih</div>
          <div class="logo-dropzone__icon">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#F97316" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M4 17v1a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-1"/>
            </svg>
          </div>
          <div class="logo-dropzone__hint">Format JPG, PNG, atau WEBP (maks. 2 MB)</div>
        </div>

        <div id="product-upload-preview" class="fc-crop-stage" style="display:none">
          <img id="product-preview-img" class="fc-crop-img" src="" alt="Pratinjau foto produk" draggable="false">
        </div>
      </div>

      {{-- Bilah Kontrol Zoom di BAWAH bingkai 4:3 (tidak menutupi foto) --}}
      <div id="product-zoom-bar" class="fc-crop-zoom-bar" style="display:none">
        <button type="button" id="zoom-out-btn" class="fc-crop-zoom-btn" aria-label="Perkecil gambar">−</button>
        <input type="range" id="zoom-range" class="fc-crop-zoom-range" min="1" max="2.5" step="0.05" value="1" aria-label="Perbesaran">
        <button type="button" id="zoom-in-btn" class="fc-crop-zoom-btn" aria-label="Perbesar gambar">+</button>
        <button type="button" id="zoom-reset-btn" class="fc-crop-zoom-reset">Reset</button>
      </div>

      <div class="product-upload-actions mt-16">
        <button type="button" id="product-btn-cancel" class="product-btn-cancel">Cancel</button>
        <button type="button" id="product-btn-pick-other" class="fc-btn-upload btn--sm" style="border-radius:9999px;display:none">Pilih File Lain</button>
        <button type="button" id="product-btn-upload" class="product-btn-upload" disabled>Upload</button>
      </div>
    </div>
  </div>
@endpush

@push('scripts')
<script>
  // 1. Multi-Photo 3-Slot Gallery + Pan/Zoom Cropper Modal (Canvas 800x600)
  (function () {
    var grid = document.getElementById('fc-seller-gallery-grid');
    var counterEl = document.getElementById('fc-gallery-counter');
    var modal = document.getElementById('fc-cropper-modal');
    var picker = document.getElementById('fc-cropper-picker');
    var box = document.getElementById('product-upload-box');
    var emptyState = document.getElementById('product-upload-empty');
    var previewState = document.getElementById('product-upload-preview');
    var img = document.getElementById('product-preview-img');
    var badge = document.getElementById('product-upload-badge');
    var cancelBtn = document.getElementById('product-btn-cancel');
    var closeX = document.getElementById('fc-cropper-x');
    var pickOtherBtn = document.getElementById('product-btn-pick-other');
    var uploadBtn = document.getElementById('product-btn-upload');
    var zoomBar = document.getElementById('product-zoom-bar');
    var zoomOutBtn = document.getElementById('zoom-out-btn');
    var zoomInBtn = document.getElementById('zoom-in-btn');
    var zoomRange = document.getElementById('zoom-range');
    var zoomResetBtn = document.getElementById('zoom-reset-btn');
    var topToast = document.getElementById('fc-top-toast');

    if (!grid || !modal || !box || !img) return;

    var activeSlotIdx = 0;
    var scale = 1, panX = 0, panY = 0, dragging = false, startX = 0, startY = 0;
    var baseW = 0, baseH = 0;
    var currentFileName = 'produk.jpg';

    function showToast(msg) {
      if (!topToast) return;
      topToast.textContent = msg;
      topToast.classList.add('is-show');
      setTimeout(function () { topToast.classList.remove('is-show'); }, 2800);
    }

    function getSlotEls(idx) {
      var slot = grid.querySelector('[data-slot-idx="' + idx + '"]');
      return {
        slot: slot,
        fileInput: document.getElementById('gallery-file-' + idx),
        existingInput: document.getElementById('gallery-existing-' + idx),
        empty: grid.querySelector('[data-slot-empty="' + idx + '"]'),
        preview: grid.querySelector('[data-slot-preview="' + idx + '"]'),
        img: grid.querySelector('[data-slot-img="' + idx + '"]'),
        actions: grid.querySelector('[data-slot-actions="' + idx + '"]')
      };
    }

    function countFilledSlots() {
      var c = 0;
      for (var i = 0; i < 3; i++) {
        var el = getSlotEls(i);
        if (el.slot && el.slot.classList.contains('has-photo')) c++;
      }
      return c;
    }

    function syncCounter() {
      if (counterEl) counterEl.textContent = countFilledSlots() + ' / 3 foto';
    }

    function setSlotState(idx, url, existingPath, fileObj) {
      var el = getSlotEls(idx);
      if (!el.slot) return;
      var has = Boolean(url);
      el.slot.classList.toggle('has-photo', has);
      if (el.empty) el.empty.style.display = has ? 'none' : '';
      if (el.preview) el.preview.style.display = has ? '' : 'none';
      if (el.actions) el.actions.style.display = has ? '' : 'none';
      if (el.img) el.img.src = url || '';
      if (el.existingInput) el.existingInput.value = existingPath || '';
      if (el.fileInput) {
        if (fileObj && typeof DataTransfer !== 'undefined') {
          var dt = new DataTransfer();
          dt.items.add(fileObj);
          el.fileInput.files = dt.files;
        } else if (!fileObj) {
          el.fileInput.value = '';
        }
      }
      syncCounter();
    }

    function swapSlots(aIdx, bIdx) {
      var a = getSlotEls(aIdx);
      var b = getSlotEls(bIdx);
      var aUrl = a.slot.classList.contains('has-photo') ? a.img.src : '';
      var bUrl = b.slot.classList.contains('has-photo') ? b.img.src : '';
      var aExist = a.existingInput.value;
      var bExist = b.existingInput.value;
      var aFile = (a.fileInput.files && a.fileInput.files[0]) ? a.fileInput.files[0] : null;
      var bFile = (b.fileInput.files && b.fileInput.files[0]) ? b.fileInput.files[0] : null;

      setSlotState(aIdx, bUrl, bExist, bFile);
      setSlotState(bIdx, aUrl, aExist, aFile);
    }

    function clampPan() {
      var frameW = box.clientWidth;
      var frameH = box.clientHeight;
      if (!frameW || !frameH || !baseW || !baseH) return;
      var maxPanX = Math.max(0, (baseW * scale - frameW) / 2);
      var maxPanY = Math.max(0, (baseH * scale - frameH) / 2);
      panX = Math.max(-maxPanX, Math.min(maxPanX, panX));
      panY = Math.max(-maxPanY, Math.min(maxPanY, panY));
    }

    function applyTransform() {
      clampPan();
      img.style.transform = 'translate(' + panX + 'px, ' + panY + 'px) scale(' + scale + ')';
      if (zoomRange) zoomRange.value = String(scale);
    }

    function computeBaseCoverSize() {
      if (!img.naturalWidth || !img.naturalHeight) return;
      var frameW = box.clientWidth;
      var frameH = box.clientHeight;
      if (!frameW || !frameH) return;
      var baseScale = Math.max(frameW / img.naturalWidth, frameH / img.naturalHeight);
      baseW = img.naturalWidth * baseScale;
      baseH = img.naturalHeight * baseScale;
      img.style.width = baseW + 'px';
      img.style.height = baseH + 'px';
      applyTransform();
    }

    function resetFraming() {
      scale = 1; panX = 0; panY = 0;
      applyTransform();
    }

    function setZoom(next) {
      scale = Math.max(1, Math.min(2.5, Math.round(next * 100) / 100));
      applyTransform();
    }

    function resetModal() {
      baseW = 0; baseH = 0;
      resetFraming();
      img.src = '';
      img.style.width = '';
      img.style.height = '';
      picker.value = '';
      previewState.style.display = 'none';
      emptyState.style.display = 'flex';
      if (badge) badge.style.display = 'none';
      if (zoomBar) zoomBar.style.display = 'none';
      box.classList.remove('has-preview');
      if (uploadBtn) uploadBtn.disabled = true;
      if (pickOtherBtn) pickOtherBtn.style.display = 'none';
    }

    function openCropperForSlot(idx, preloadedFile) {
      activeSlotIdx = idx;
      resetModal();
      modal.hidden = false;
      document.body.style.overflow = 'hidden';
      if (preloadedFile) {
        loadFileIntoCropper(preloadedFile);
      }
    }

    function closeCropper() {
      modal.hidden = true;
      document.body.style.overflow = '';
    }

    function loadFileIntoCropper(file) {
      if (!file) return;
      if (file.size > 2 * 1024 * 1024) {
        showToast('Ukuran foto maksimal 2 MB.');
        return;
      }
      currentFileName = file.name || 'produk.jpg';
      scale = 1; panX = 0; panY = 0;
      if (badge) {
        badge.textContent = currentFileName + ' · Geser foto untuk mengatur posisi';
        badge.style.display = 'block';
      }
      if (zoomBar) zoomBar.style.display = 'flex';
      emptyState.style.display = 'none';
      previewState.style.display = 'flex';
      box.classList.add('has-preview');
      if (uploadBtn) uploadBtn.disabled = false;
      if (pickOtherBtn) pickOtherBtn.style.display = '';

      var reader = new FileReader();
      reader.onload = function (e) {
        img.onload = function () {
          computeBaseCoverSize();
        };
        img.src = e.target.result;
      };
      reader.readAsDataURL(file);
    }

    window.addEventListener('resize', function () {
      if (!modal.hidden && box.classList.contains('has-preview')) {
        computeBaseCoverSize();
      }
    });

    // Delegasi klik & drag-drop pada 3 slot galeri
    grid.addEventListener('click', function (e) {
      var delBtn = e.target.closest('[data-delete-slot]');
      if (delBtn) {
        var dIdx = parseInt(delBtn.getAttribute('data-delete-slot'), 10);
        if (countFilledSlots() <= 1) {
          showToast('Minimal 1 foto produk wajib dipertahankan.');
          return;
        }
        setSlotState(dIdx, '', '', null);
        // Jika Foto Utama (slot 0) dihapus, geser foto berikutnya ke slot 0
        if (dIdx === 0) {
          for (var k = 1; k < 3; k++) {
            var kEl = getSlotEls(k);
            if (kEl.slot && kEl.slot.classList.contains('has-photo')) {
              swapSlots(0, k);
              break;
            }
          }
        }
        return;
      }

      var primaryBtn = e.target.closest('[data-make-primary]');
      if (primaryBtn) {
        var pIdx = parseInt(primaryBtn.getAttribute('data-make-primary'), 10);
        swapSlots(0, pIdx);
        showToast('Foto dipindahkan menjadi Foto Utama.');
        return;
      }

      var trigger = e.target.closest('[data-slot-trigger]');
      if (trigger) {
        var sIdx = parseInt(trigger.getAttribute('data-slot-trigger'), 10);
        openCropperForSlot(sIdx, null);
      }
    });

    grid.querySelectorAll('[data-slot-idx]').forEach(function (slotEl) {
      var sIdx = parseInt(slotEl.getAttribute('data-slot-idx'), 10);
      ['dragenter', 'dragover'].forEach(function (ev) {
        slotEl.addEventListener(ev, function (e) {
          e.preventDefault(); e.stopPropagation();
          slotEl.classList.add('is-dragover');
        });
      });
      ['dragleave', 'drop'].forEach(function (ev) {
        slotEl.addEventListener(ev, function (e) {
          e.preventDefault(); e.stopPropagation();
          slotEl.classList.remove('is-dragover');
        });
      });
      slotEl.addEventListener('drop', function (e) {
        var files = e.dataTransfer && e.dataTransfer.files;
        if (files && files.length) openCropperForSlot(sIdx, files[0]);
      });
    });

    // Interaksi dalam Modal Cropper
    box.addEventListener('click', function () {
      if (!box.classList.contains('has-preview')) picker.click();
    });
    if (pickOtherBtn) pickOtherBtn.addEventListener('click', function () { picker.click(); });
    picker.addEventListener('change', function () {
      if (picker.files && picker.files[0]) loadFileIntoCropper(picker.files[0]);
    });

    ['dragenter', 'dragover'].forEach(function (ev) {
      box.addEventListener(ev, function (e) { e.preventDefault(); e.stopPropagation(); box.classList.add('is-dragover'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
      box.addEventListener(ev, function (e) { e.preventDefault(); e.stopPropagation(); box.classList.remove('is-dragover'); });
    });
    box.addEventListener('drop', function (e) {
      var files = e.dataTransfer && e.dataTransfer.files;
      if (files && files.length) loadFileIntoCropper(files[0]);
    });

    function startDrag(cx, cy) {
      if (!box.classList.contains('has-preview')) return;
      dragging = true; startX = cx - panX; startY = cy - panY;
      img.classList.add('is-dragging');
    }
    function moveDrag(cx, cy) {
      if (!dragging) return;
      panX = cx - startX; panY = cy - startY;
      applyTransform();
    }
    function endDrag() {
      if (!dragging) return;
      dragging = false; img.classList.remove('is-dragging');
    }

    img.addEventListener('mousedown', function (e) { e.preventDefault(); startDrag(e.clientX, e.clientY); });
    window.addEventListener('mousemove', function (e) { moveDrag(e.clientX, e.clientY); });
    window.addEventListener('mouseup', endDrag);
    img.addEventListener('touchstart', function (e) { if (e.touches.length === 1) startDrag(e.touches[0].clientX, e.touches[0].clientY); }, { passive: true });
    window.addEventListener('touchmove', function (e) { if (dragging && e.touches.length === 1) moveDrag(e.touches[0].clientX, e.touches[0].clientY); }, { passive: true });
    window.addEventListener('touchend', endDrag);

    if (zoomBar) ['click', 'mousedown', 'touchstart'].forEach(function (ev) { zoomBar.addEventListener(ev, function (e) { e.stopPropagation(); }); });
    if (zoomRange) zoomRange.addEventListener('input', function () { setZoom(parseFloat(zoomRange.value) || 1); });
    if (zoomOutBtn) zoomOutBtn.addEventListener('click', function () { setZoom(scale - 0.15); });
    if (zoomInBtn) zoomInBtn.addEventListener('click', function () { setZoom(scale + 0.15); });
    if (zoomResetBtn) zoomResetBtn.addEventListener('click', resetFraming);

    if (cancelBtn) cancelBtn.addEventListener('click', closeCropper);
    if (closeX) closeX.addEventListener('click', closeCropper);
    modal.addEventListener('click', function (e) { if (e.target === modal) closeCropper(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) closeCropper(); });

    // Export WYSIWYG presisi piksel ke Canvas 1200x900 (4:3) menggunakan getBoundingClientRect()
    if (uploadBtn) {
      uploadBtn.addEventListener('click', function () {
        if (!box.classList.contains('has-preview') || !img.naturalWidth || !img.naturalHeight) return;

        var frameRect = box.getBoundingClientRect();
        var imgRect = img.getBoundingClientRect();
        if (!imgRect.width || !imgRect.height) return;

        var scaleX = img.naturalWidth / imgRect.width;
        var scaleY = img.naturalHeight / imgRect.height;

        var sx = Math.max(0, (frameRect.left - imgRect.left) * scaleX);
        var sy = Math.max(0, (frameRect.top - imgRect.top) * scaleY);
        var sw = Math.min(img.naturalWidth - sx, frameRect.width * scaleX);
        var sh = Math.min(img.naturalHeight - sy, frameRect.height * scaleY);

        var outW = 1200;
        var outH = 900;
        var canvas = document.createElement('canvas');
        canvas.width = outW;
        canvas.height = outH;
        var ctx = canvas.getContext('2d');
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(img, sx, sy, sw, sh, 0, 0, outW, outH);

        canvas.toBlob(function (blob) {
          if (!blob) return;
          var outName = (currentFileName || 'produk.jpg').replace(/\.[^.]+$/, '') + '.jpg';
          var croppedFile = new File([blob], outName, { type: 'image/jpeg' });
          var previewUrl = URL.createObjectURL(blob);
          setSlotState(activeSlotIdx, previewUrl, '', croppedFile);
          closeCropper();
        }, 'image/jpeg', 0.9);
      });
    }

    syncCounter();
  })();

  // 2. Builder Varian & Opsi Dropdown (Accordion Kotak Lonjong + Status Simpan + Toast)
  (function () {
    var container = document.getElementById('option-groups-container');
    var emptyEl = document.getElementById('option-groups-empty');
    var addGroupBtn = document.getElementById('add-option-group-btn');
    var saveOptBtn = document.getElementById('save-options-btn');
    var cancelOptBtn = document.getElementById('cancel-options-btn');
    var savedMsg = document.getElementById('option-groups-saved-msg');
    var savedText = document.getElementById('option-groups-saved-text');
    var topToast = document.getElementById('fc-top-toast');
    if (!container || !addGroupBtn) return;

    var initialGroups = @json(old('option_groups', $p['option_groups'] ?? []));
    var groupSeq = 0;
    var toastTimer = null;
    var hasAnyPendingChange = false;

    var templates = {
      spicy: {
        name: 'Tingkat Kepedasan',
        is_required: true,
        options: [
          { name: 'Level 1 - Tidak Pedas', extra_price: 0 },
          { name: 'Level 2 - Pedas Sedang', extra_price: 0 },
          { name: 'Level 3 - Ekstra Pedas', extra_price: 2000 }
        ]
      },
      portion: {
        name: 'Ukuran Porsi',
        is_required: true,
        options: [
          { name: 'Porsi Reguler', extra_price: 0 },
          { name: 'Porsi Jumbo', extra_price: 4000 }
        ]
      },
      topping: {
        name: 'Tambahan Topping',
        is_required: false,
        options: [
          { name: 'Ekstra Keju', extra_price: 3000 },
          { name: 'Telur Ceplok', extra_price: 4000 },
          { name: 'Sambal Matah Ekstra', extra_price: 2000 }
        ]
      }
    };

    function showTopToast(message, isWarn) {
      if (!topToast) return;
      clearTimeout(toastTimer);
      topToast.classList.remove('is-visible', 'fc-top-toast--warn');
      if (isWarn) topToast.classList.add('fc-top-toast--warn');
      topToast.textContent = message;
      void topToast.offsetWidth; // paksa reflow agar animasi selalu muncul segar
      topToast.classList.add('is-visible');
      toastTimer = setTimeout(function () {
        topToast.classList.remove('is-visible');
      }, 3500);
    }

    function formatClockNow() {
      var d = new Date();
      var pad = function (n) { return String(n).padStart(2, '0'); };
      return pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
    }

    function escapeHtml(str) {
      return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    function findExistingCardByName(targetName) {
      var normalized = String(targetName || '').trim().toLowerCase();
      if (!normalized) return null;
      var inputs = container.querySelectorAll('input[name^="option_groups"][name$="[name]"]');
      for (var i = 0; i < inputs.length; i++) {
        if (inputs[i].value.trim().toLowerCase() === normalized) {
          return inputs[i].closest('.option-group-card');
        }
      }
      return null;
    }

    function syncQuickButtons() {
      document.querySelectorAll('[data-quick-tpl]').forEach(function (btn) {
        var key = btn.getAttribute('data-quick-tpl');
        var tpl = templates[key];
        if (!tpl) return;
        var exists = Boolean(findExistingCardByName(tpl.name));
        btn.classList.toggle('is-active', exists);
        btn.textContent = (exists ? '✓ ' : '+ ') + tpl.name;
      });
    }

    function syncEmpty() {
      if (emptyEl) {
        emptyEl.style.display = container.children.length ? 'none' : 'block';
      }
      syncQuickButtons();
    }

    function closeAllCards(exceptCard) {
      container.querySelectorAll('.option-group-card.is-open').forEach(function (c) {
        if (c !== exceptCard) c.classList.remove('is-open');
      });
    }

    function setCardStatus(card, isSaved, withFlash) {
      card.dataset.saved = isSaved ? '1' : '0';
      if (!isSaved) {
        hasAnyPendingChange = true;
      }
      var badges = card.querySelectorAll('.option-status-badge');
      badges.forEach(function (b) {
        b.className = 'option-status-badge ' + (isSaved ? 'option-status-badge--saved' : 'option-status-badge--dirty');
        b.textContent = isSaved ? '✓ Tersimpan' : '● Belum disimpan';
        if (isSaved && withFlash) {
          void b.offsetWidth;
          b.classList.add('is-flash');
          setTimeout(function () { b.classList.remove('is-flash'); }, 650);
        }
      });
    }

    function syncCardHeader(card) {
      var titleInput = card.querySelector('input[name^="option_groups"][name$="[name]"]');
      var reqCheckbox = card.querySelector('.option-req-checkbox');
      var rowsWrap = card.querySelector('.option-rows-wrap');
      var titleEl = card.querySelector('.option-acc-title');
      var summaryEl = card.querySelector('.option-acc-summary');

      var titleVal = titleInput && titleInput.value.trim() ? titleInput.value.trim() : 'Kategori Baru';
      var optCount = rowsWrap ? rowsWrap.querySelectorAll('.option-row').length : 0;
      var reqLabel = reqCheckbox && reqCheckbox.checked ? 'Wajib' : 'Opsional';

      if (titleEl) titleEl.textContent = titleVal;
      if (summaryEl) summaryEl.textContent = optCount + ' pilihan · ' + reqLabel;
    }

    function updateReqHint(checkbox, hintEl) {
      if (!checkbox || !hintEl) return;
      if (checkbox.checked) {
        hintEl.style.color = '#EA580C';
        hintEl.textContent = 'Wajib: Pembeli harus memilih opsi ini sebelum masuk keranjang.';
      } else {
        hintEl.style.color = '#64748B';
        hintEl.textContent = 'Opsional: Pembeli boleh melewati pilihan ini jika tidak perlu.';
      }
    }

    function addOptionRow(card, rowsContainer, gIdx, opt, markDirty) {
      var oIdx = rowsContainer.dataset.optSeq ? parseInt(rowsContainer.dataset.optSeq, 10) : 0;
      rowsContainer.dataset.optSeq = String(oIdx + 1);

      var row = document.createElement('div');
      row.className = 'option-row';
      row.innerHTML =
        '<input class="input" name="option_groups[' + gIdx + '][options][' + oIdx + '][name]" placeholder="Contoh: Pedas Sedang" value="' + escapeHtml(opt && opt.name ? opt.name : '') + '" required>' +
        '<input class="input" type="number" min="0" step="500" name="option_groups[' + gIdx + '][options][' + oIdx + '][extra_price]" placeholder="Tambahan Rp" value="' + escapeHtml(opt && opt.extra_price != null ? opt.extra_price : 0) + '">' +
        '<button type="button" class="option-row-close-btn" title="Hapus baris pilihan ini">Hapus</button>';

      row.querySelectorAll('input').forEach(function (inp) {
        inp.addEventListener('input', function () {
          setCardStatus(card, false);
        });
      });

      row.querySelector('.option-row-close-btn').addEventListener('click', function () {
        if (rowsContainer.children.length <= 1) {
          row.querySelectorAll('input')[0].value = '';
          row.querySelectorAll('input')[1].value = '0';
        } else {
          row.remove();
        }
        setCardStatus(card, false);
        syncCardHeader(card);
      });

      rowsContainer.appendChild(row);
      if (markDirty) {
        setCardStatus(card, false);
        syncCardHeader(card);
      }
    }

    function addGroupCard(group, startOpen, initialSaved) {
      var gIdx = groupSeq++;
      var isReq = group && group.is_required !== undefined ? Boolean(group.is_required) : true;

      var card = document.createElement('div');
      card.className = 'option-group-card' + (startOpen ? ' is-open' : '');
      card.innerHTML =
        '<div class="option-acc-head">' +
          '<div class="option-acc-left">' +
            '<span class="option-acc-title"></span>' +
            '<span class="option-acc-summary"></span>' +
            '<span class="option-status-badge"></span>' +
          '</div>' +
          '<span class="option-acc-chevron fc-dropdown-circle" aria-hidden="true">' +
            '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>' +
          '</span>' +
        '</div>' +
        '<div class="option-accordion-body">' +
          '<div class="option-accordion-inner">' +
            '<div class="option-accordion-content">' +
              '<div class="between wrap" style="gap:10px;align-items:flex-start;margin-bottom:12px">' +
                '<span class="option-status-badge"></span>' +
                '<div class="option-delete-block">' +
                  '<button type="button" class="option-group-close-btn">Hapus Kategori</button>' +
                  '<span class="option-delete-note">Menghapus seluruh kategori beserta semua daftar pilihannya.</span>' +
                '</div>' +
              '</div>' +
              '<div class="field">' +
                '<label class="label">Judul Kategori Dropdown</label>' +
                '<input class="input" name="option_groups[' + gIdx + '][name]" placeholder="Contoh: Tingkat Kepedasan" value="' + escapeHtml(group && group.name ? group.name : '') + '" required>' +
              '</div>' +
              '<div class="option-req-wrap">' +
                '<label class="row small" style="gap:6px;cursor:pointer;font-weight:600">' +
                  '<input type="checkbox" class="option-req-checkbox" name="option_groups[' + gIdx + '][is_required]" value="1"' + (isReq ? ' checked' : '') + '> Wajib dipilih pembeli' +
                '</label>' +
                '<div class="option-req-hint"></div>' +
              '</div>' +
              '<div class="tiny muted mt-12" style="display:grid;grid-template-columns:1fr 140px 64px;gap:8px"><span>Nama Pilihan</span><span>Tambahan Harga (Rp)</span><span></span></div>' +
              '<div class="stack mt-8 option-rows-wrap" style="gap:8px"></div>' +
              '<button type="button" class="btn btn--outline btn--sm mt-12 add-opt-row-btn">+ Tambah Pilihan</button>' +
            '</div>' +
          '</div>' +
        '</div>';

      var head = card.querySelector('.option-acc-head');
      head.addEventListener('click', function () {
        var willOpen = !card.classList.contains('is-open');
        closeAllCards(card);
        card.classList.toggle('is-open', willOpen);
      });

      var titleInput = card.querySelector('input[name^="option_groups"][name$="[name]"]');
      if (titleInput) {
        titleInput.addEventListener('input', function () {
          setCardStatus(card, false);
          syncCardHeader(card);
          syncQuickButtons();
        });
      }

      var reqCheckbox = card.querySelector('.option-req-checkbox');
      var reqHint = card.querySelector('.option-req-hint');
      updateReqHint(reqCheckbox, reqHint);
      if (reqCheckbox) {
        reqCheckbox.addEventListener('change', function () {
          updateReqHint(reqCheckbox, reqHint);
          setCardStatus(card, false);
          syncCardHeader(card);
        });
      }

      var rowsWrap = card.querySelector('.option-rows-wrap');
      var opts = (group && Array.isArray(group.options) && group.options.length)
        ? group.options
        : [{ name: '', extra_price: 0 }];

      opts.forEach(function (opt) {
        addOptionRow(card, rowsWrap, gIdx, opt, false);
      });

      card.querySelector('.add-opt-row-btn').addEventListener('click', function () {
        addOptionRow(card, rowsWrap, gIdx, { name: '', extra_price: 0 }, true);
      });

      card.querySelector('.option-group-close-btn').addEventListener('click', function () {
        card.remove();
        hasAnyPendingChange = true;
        syncEmpty();
      });

      if (startOpen) {
        closeAllCards(card);
      }

      setCardStatus(card, Boolean(initialSaved), false);
      syncCardHeader(card);
      container.appendChild(card);
      syncEmpty();
      return card;
    }

    // Event delegation pada container untuk mendeteksi SEMUA perubahan (input & change) di kategori lama maupun baru
    function handleDelegatedChange(e) {
      var card = e.target && e.target.closest ? e.target.closest('.option-group-card') : null;
      if (!card) return;
      if (e.target.classList && e.target.classList.contains('input--error') && e.target.value.trim()) {
        e.target.classList.remove('input--error');
      }
      setCardStatus(card, false, false);
      syncCardHeader(card);
      syncQuickButtons();
    }
    container.addEventListener('input', handleDelegatedChange);
    container.addEventListener('change', handleDelegatedChange);

    addGroupBtn.addEventListener('click', function () {
      var card = addGroupCard({ name: '', is_required: true, options: [{ name: '', extra_price: 0 }] }, true, false);
      hasAnyPendingChange = true;
      var titleInput = card.querySelector('input[name^="option_groups"][name$="[name]"]');
      if (titleInput) titleInput.focus();
    });

    document.querySelectorAll('[data-quick-tpl]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var tpl = templates[btn.getAttribute('data-quick-tpl')];
        if (!tpl) return;

        var existingCard = findExistingCardByName(tpl.name);
        if (existingCard) {
          closeAllCards(existingCard);
          existingCard.classList.add('is-open');
          existingCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
          existingCard.classList.add('option-group-card--highlight');
          setTimeout(function () {
            existingCard.classList.remove('option-group-card--highlight');
          }, 1500);
          return;
        }

        hasAnyPendingChange = true;
        addGroupCard(tpl, true, false);
      });
    });

    // Muat kategori lama dalam bentuk kotak lonjong tertutup berstatus ✓ Tersimpan
    if (Array.isArray(initialGroups) && initialGroups.length) {
      initialGroups.forEach(function (g) {
        addGroupCard(g, false, true);
      });
    }
    hasAnyPendingChange = false;
    syncEmpty();

    if (saveOptBtn) {
      saveOptBtn.addEventListener('click', function () {
        var cards = container.querySelectorAll('.option-group-card');
        var anyCardDirty = hasAnyPendingChange;

        for (var i = 0; i < cards.length; i++) {
          if (cards[i].dataset.saved === '0') anyCardDirty = true;
          var inputs = cards[i].querySelectorAll('input[required]');
          for (var j = 0; j < inputs.length; j++) {
            inputs[j].classList.remove('input--error');
            if (!inputs[j].value.trim()) {
              closeAllCards(cards[i]);
              cards[i].classList.add('is-open');
              inputs[j].classList.add('input--error');
              inputs[j].focus();
              showTopToast('⚠ Lengkapi nama kategori & semua baris pilihan yang kosong (atau klik Hapus) sebelum menyimpan.', true);
              return;
            }
          }
        }

        cards.forEach(function (card) {
          syncCardHeader(card);
          setCardStatus(card, true, true);
          card.classList.remove('is-open');
        });

        hasAnyPendingChange = false;

        if (savedMsg && savedText) {
          var nowStr = formatClockNow();
          savedText.textContent = cards.length
            ? '✓ ' + cards.length + ' kategori tersimpan (diperbarui pukul ' + nowStr + '). Jangan lupa klik "Simpan Produk" di akhir halaman untuk menerapkan ke toko.'
            : '✓ Daftar kategori diperbarui (0 kategori · pukul ' + nowStr + '). Klik "Simpan Produk" untuk menerapkan ke toko.';
          savedMsg.style.display = 'flex';
        }

        if (anyCardDirty) {
          showTopToast('✓ Perubahan kategori, harga, & pilihan berhasil disimpan!', false);
        } else {
          showTopToast('✓ Semua kategori sudah tersimpan dan tidak ada perubahan baru.', false);
        }
      });
    }

    if (cancelOptBtn) {
      cancelOptBtn.addEventListener('click', function () {
        container.innerHTML = '';
        if (Array.isArray(initialGroups) && initialGroups.length) {
          initialGroups.forEach(function (g) { addGroupCard(g, false, true); });
        }
        hasAnyPendingChange = false;
        if (savedMsg) savedMsg.style.display = 'none';
        syncEmpty();
      });
    }
  })();
</script>
<script>
  (function () {
    var priceInput = document.getElementById('price');
    var simCard = document.getElementById('fc-price-sim-card');
    var grossEl = document.getElementById('fc-sim-gross');
    var commEl = document.getElementById('fc-sim-comm');
    var netEl = document.getElementById('fc-sim-net');
    if (!priceInput || !simCard || !grossEl || !commEl || !netEl) return;

    var rate = parseFloat(simCard.getAttribute('data-rate') || '0.05');
    if (isNaN(rate) || rate < 0) rate = 0.05;
    var minPrice = parseInt(simCard.getAttribute('data-min-price') || '5000', 10);
    if (isNaN(minPrice) || minPrice < 0) minPrice = 5000;
    var minWarnEl = document.getElementById('fc-sim-min-warn');

    function fmtRp(n) {
      return 'Rp' + Math.max(0, Math.round(n)).toLocaleString('id-ID');
    }

    function updateSim() {
      var raw = String(priceInput.value || '').replace(/[^\d]/g, '');
      var price = raw ? parseInt(raw, 10) : 0;
      var comm = Math.round(price * rate);
      var net = Math.max(0, price - comm);
      grossEl.textContent = fmtRp(price);
      commEl.textContent = comm > 0 ? '−' + fmtRp(comm) : 'Rp0';
      netEl.textContent = fmtRp(net);
      if (minWarnEl) {
        minWarnEl.style.display = (price > 0 && price < minPrice) ? 'block' : 'none';
      }
    }

    priceInput.addEventListener('input', updateSim);
    priceInput.addEventListener('change', updateSim);
    updateSim();
  })();
</script>
@endpush
