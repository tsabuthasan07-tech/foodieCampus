@extends('layouts.admin')
@section('title', 'Moderasi Produk — FoodieCampus')

@section('content')
  <div class="page-head">
    <div>
      <div class="eyebrow">Konten</div>
      <h1 class="page-title">Moderasi produk</h1>
      <p class="page-sub">Tinjau produk baru sebelum tampil di marketplace.</p>
    </div>
    <span class="badge badge--wait">{{ $pendingProducts->count() }} menunggu</span>
  </div>

  @if ($pendingProducts->isNotEmpty())
    <div class="fc-mod-grid">
      @foreach ($pendingProducts as $product)
        @php
          $gallery = $product->gallery_images;
          $imgUrl = $gallery[0] ?? null;
          $photoCount = count($gallery);
          $storeName = $product->store?->name ?? 'Toko Kampus';
          $timeAgo = $product->created_at?->diffForHumans() ?? 'Baru saja';
          $previewPayload = [
              'name' => $product->name,
              'store' => $storeName,
              'price' => rp($product->price),
              'cat' => $product->category?->name ?? 'Lainnya',
              'desc' => $product->description ?: 'Tidak ada deskripsi produk.',
              'images' => $gallery,
          ];
        @endphp
        <div class="card fc-mod-card">
          <div class="thumb {{ $product->grad ?: 'g1' }} fc-mod-thumb-trigger"
               role="button"
               tabindex="0"
               data-mod-preview='@json($previewPayload)'
               aria-label="Pratinjau foto {{ $product->name }}">
            @if ($imgUrl)
              <img src="{{ $imgUrl }}" alt="{{ $product->name }}">
            @else
              <span>{{ $product->emoji ?: '🍽️' }}</span>
            @endif
            @if ($photoCount > 1)
              <span class="fc-mod-photo-badge">{{ $photoCount }} foto</span>
            @endif
            <span class="deadline-pill">{{ $timeAgo }}</span>
          </div>
          <div class="fc-mod-card__body">
            <div class="fc-mod-card__title" title="{{ $product->name }}">{{ $product->name }}</div>
            <div class="tiny muted fc-mod-card__meta">{{ $storeName }} · {{ rp($product->price) }}</div>
            <div class="fc-mod-card__actions">
              <form method="POST" action="{{ route('admin.moderation.approve', $product->id) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="fc-btn-success fc-mod-btn">
                  {{ icon('check', 14) }}
                  <span>Setujui</span>
                </button>
              </form>
              <form method="POST" action="{{ route('admin.moderation.reject', $product->id) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="fc-btn-danger-soft fc-mod-btn">
                  <span>Tolak</span>
                </button>
              </form>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @else
    <div class="card">
      <div class="empty">
        <div class="empty__icon" style="background:var(--green-50);color:var(--green)">{{ icon('check', 26) }}</div>
        <h3>Tidak ada produk menunggu</h3>
        <p>Semua produk sudah ditinjau. Produk baru akan muncul di sini.</p>
      </div>
    </div>
  @endif

  <div class="card mt-16">
    <div class="card-head">
      <h3>Riwayat moderasi</h3>
      <span class="small muted">{{ $moderationHistory->count() }} riwayat terbaru</span>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Produk</th>
            <th>Toko</th>
            <th>Keputusan</th>
            <th>Waktu</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($moderationHistory as $hist)
            @php
              $hImg = \App\Services\CloudinaryService::resolveUrl($hist->image_url);
              $ts = ($hist->moderated_at ?? $hist->updated_at)?->copy()->timezone('Asia/Jakarta');
              $nowJkt = \Carbon\Carbon::now('Asia/Jakarta');
              if (! $ts) {
                  $waktuLabel = '—';
              } elseif ($ts->isSameDay($nowJkt)) {
                  $waktuLabel = 'Hari ini, '.$ts->format('H.i');
              } elseif ($ts->isSameDay($nowJkt->copy()->subDay())) {
                  $waktuLabel = 'Kemarin, '.$ts->format('H.i');
              } else {
                  $waktuLabel = $ts->format('d M Y, H.i');
              }
            @endphp
            <tr>
              <td>
                <div class="row" style="gap:10px;align-items:center">
                  @if ($hImg)
                    <img src="{{ $hImg }}" alt="{{ $hist->name }}" class="fc-mod-hist-thumb">
                  @else
                    <div class="thumb {{ $hist->grad ?: 'g1' }} fc-mod-hist-thumb"><span>{{ $hist->emoji ?: '🍽️' }}</span></div>
                  @endif
                  <span class="cell-main">{{ $hist->name }}</span>
                </div>
              </td>
              <td>{{ $hist->store?->name ?? 'Toko Kampus' }}</td>
              <td>
                @if ($hist->moderation_status === 'approved')
                  <span class="badge badge--done">Disetujui</span>
                @else
                  <span class="badge badge--cancel">Ditolak</span>
                @endif
              </td>
              <td class="cell-sub">{{ $waktuLabel }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="center muted" style="padding:28px 16px">
                Belum ada riwayat moderasi produk.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection

@push('modals')
  <div id="fc-mod-preview-modal" class="fc-reject-modal-backdrop" hidden>
    <div class="fc-mod-preview-card" role="dialog" aria-modal="true" aria-labelledby="fc-mod-preview-title">
      <div class="between" style="margin-bottom:12px">
        <div>
          <div class="eyebrow" style="margin-bottom:2px">Pratinjau Produk</div>
          <h3 id="fc-mod-preview-title" style="margin:0;font-size:17px;font-weight:800;color:#0F172A"></h3>
        </div>
        <button type="button" class="fc-meetup-close-btn" id="fc-mod-preview-close" aria-label="Tutup">&times;</button>
      </div>

      <div class="fc-mod-preview-stage">
        <img id="fc-mod-preview-img" src="" alt="Pratinjau produk">
        <button type="button" class="fc-gallery-arrow fc-gallery-arrow--prev" id="fc-mod-prev" aria-label="Foto sebelumnya">‹</button>
        <button type="button" class="fc-gallery-arrow fc-gallery-arrow--next" id="fc-mod-next" aria-label="Foto berikutnya">›</button>
        <span class="fc-gallery-count-pill" id="fc-mod-counter">1 / 1</span>
      </div>

      <div class="fc-gallery-thumbs mt-12" id="fc-mod-thumbs" style="display:none"></div>

      <div class="fc-mod-preview-meta mt-14">
        <div class="between wrap" style="gap:8px">
          <span class="small muted" id="fc-mod-preview-store"></span>
          <strong class="price" id="fc-mod-preview-price"></strong>
        </div>
        <p class="small muted mt-8" id="fc-mod-preview-desc" style="margin-bottom:0;line-height:1.55"></p>
      </div>
    </div>
  </div>
@endpush

@push('scripts')
<script>
  (function () {
    var modal = document.getElementById('fc-mod-preview-modal');
    var titleEl = document.getElementById('fc-mod-preview-title');
    var imgEl = document.getElementById('fc-mod-preview-img');
    var prevBtn = document.getElementById('fc-mod-prev');
    var nextBtn = document.getElementById('fc-mod-next');
    var counterEl = document.getElementById('fc-mod-counter');
    var thumbsEl = document.getElementById('fc-mod-thumbs');
    var storeEl = document.getElementById('fc-mod-preview-store');
    var priceEl = document.getElementById('fc-mod-preview-price');
    var descEl = document.getElementById('fc-mod-preview-desc');
    var closeBtn = document.getElementById('fc-mod-preview-close');

    if (!modal || !imgEl) return;

    var currentImages = [];
    var currentIdx = 0;

    function showSlide(idx) {
      if (!currentImages.length) return;
      currentIdx = (idx + currentImages.length) % currentImages.length;
      imgEl.src = currentImages[currentIdx];
      if (counterEl) counterEl.textContent = (currentIdx + 1) + ' / ' + currentImages.length;
      if (thumbsEl) {
        thumbsEl.querySelectorAll('[data-mod-thumb]').forEach(function (btn) {
          btn.classList.toggle('is-active', parseInt(btn.getAttribute('data-mod-thumb'), 10) === currentIdx);
        });
      }
    }

    function openPreview(data) {
      currentImages = Array.isArray(data.images) ? data.images : [];
      currentIdx = 0;
      if (titleEl) titleEl.textContent = data.name || 'Produk';
      if (storeEl) storeEl.textContent = (data.store || 'Toko') + ' · ' + (data.cat || '');
      if (priceEl) priceEl.textContent = data.price || '';
      if (descEl) descEl.textContent = data.desc || '';

      var multi = currentImages.length > 1;
      if (prevBtn) prevBtn.style.display = multi ? '' : 'none';
      if (nextBtn) nextBtn.style.display = multi ? '' : 'none';
      if (counterEl) counterEl.style.display = multi ? '' : 'none';

      if (thumbsEl) {
        thumbsEl.innerHTML = '';
        if (multi) {
          currentImages.forEach(function (url, idx) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'fc-gallery-thumb' + (idx === 0 ? ' is-active' : '');
            b.setAttribute('data-mod-thumb', String(idx));
            b.innerHTML = '<img src="' + url.replace(/"/g, '&quot;') + '" alt="Foto ' + (idx + 1) + '">';
            thumbsEl.appendChild(b);
          });
          thumbsEl.style.display = 'flex';
        } else {
          thumbsEl.style.display = 'none';
        }
      }

      if (currentImages.length) {
        showSlide(0);
      } else {
        imgEl.src = '';
      }

      modal.hidden = false;
      document.body.style.overflow = 'hidden';
    }

    function closePreview() {
      modal.hidden = true;
      document.body.style.overflow = '';
    }

    document.addEventListener('click', function (e) {
      var trig = e.target.closest('[data-mod-preview]');
      if (!trig) return;
      try {
        var payload = JSON.parse(trig.getAttribute('data-mod-preview') || '{}');
        openPreview(payload);
      } catch (err) {}
    });

    if (prevBtn) prevBtn.addEventListener('click', function () { showSlide(currentIdx - 1); });
    if (nextBtn) nextBtn.addEventListener('click', function () { showSlide(currentIdx + 1); });
    if (thumbsEl) {
      thumbsEl.addEventListener('click', function (e) {
        var b = e.target.closest('[data-mod-thumb]');
        if (b) showSlide(parseInt(b.getAttribute('data-mod-thumb'), 10) || 0);
      });
    }
    if (closeBtn) closeBtn.addEventListener('click', closePreview);
    modal.addEventListener('click', function (e) { if (e.target === modal) closePreview(); });
    document.addEventListener('keydown', function (e) {
      if (modal.hidden) return;
      if (e.key === 'Escape') closePreview();
      else if (e.key === 'ArrowLeft' && currentImages.length > 1) showSlide(currentIdx - 1);
      else if (e.key === 'ArrowRight' && currentImages.length > 1) showSlide(currentIdx + 1);
    });
  })();
</script>
@endpush
