@extends('layouts.admin')
@section('title', 'Pratinjau Produk: '.$p['name'].' — FoodieCampus')

@section('content')
  @php
    $gallery = $p['gallery_images'] ?? (! empty($p['image_url']) ? [$p['image_url']] : []);
  @endphp

  <a class="back-btn" href="{{ route('admin.promotions') }}">{{ icon('arrowLeft', 16) }} Kembali ke Promosi</a>

  <div class="between wrap" style="gap:10px">
    <div>
      <div class="eyebrow">Inspeksi Produk · Read-Only Admin</div>
      <h1 class="page-title">{{ $p['name'] }}</h1>
      <p class="page-sub">{{ $p['store'] }} · Kategori {{ $p['cat'] }} · {{ rp($p['price']) }}</p>
    </div>
    <div class="row wrap" style="gap:8px">
      @if ($p['is_preorder'])
        <span class="badge badge--wait">Pre-Order · Sisa {{ $p['quota'] }}/{{ $p['totalQuota'] }}</span>
      @else
        <span class="badge badge--ready">Ready Stock</span>
      @endif
      <span class="badge {{ $product->moderation_status === 'approved' ? 'badge--done' : ($product->moderation_status === 'rejected' ? 'badge--cancel' : 'badge--wait') }}">
        Moderasi: {{ ucfirst((string) $product->moderation_status) }}
      </span>
    </div>
  </div>

  <div class="split mt-16">
    <div class="card card--pad">
      <h3 style="font-size:15px;font-weight:800">Galeri Foto Produk ({{ count($gallery) }})</h3>
      @if (count($gallery))
        <div class="mt-12" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px">
          @foreach ($gallery as $idx => $imgUrl)
            <a href="{{ $imgUrl }}" target="_blank" rel="noopener noreferrer" style="display:block;border-radius:12px;overflow:hidden;border:1px solid #E2E8F0;aspect-ratio:4/3;background:#F8FAFC">
              <img src="{{ $imgUrl }}" alt="{{ $p['name'] }} ({{ $idx + 1 }})" style="width:100%;height:100%;object-fit:cover;display:block">
            </a>
          @endforeach
        </div>
      @else
        <div class="small muted mt-12">Belum ada foto produk.</div>
      @endif
    </div>

    <div class="stack">
      <div class="card card--pad">
        <h3 style="font-size:15px;font-weight:800">Informasi Produk</h3>
        <div class="between mt-12"><span class="small muted">Harga</span><b class="small">{{ rp($p['price']) }}</b></div>
        <div class="between mt-8"><span class="small muted">Toko</span><b class="small">{{ $p['store'] }}</b></div>
        <div class="between mt-8"><span class="small muted">Pemilik Toko</span><span class="small">{{ $product->store?->user?->name ?? '—' }}</span></div>
        <div class="between mt-8"><span class="small muted">Status Aktif</span><span class="small">{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</span></div>
        <hr class="divider">
        <div class="tiny muted">Deskripsi</div>
        <div class="small mt-4" style="white-space:pre-line;line-height:1.55">{{ $product->description ?: 'Tidak ada deskripsi tambahan.' }}</div>
      </div>

      @if (! empty($p['option_groups']))
        <div class="card card--pad">
          <h3 style="font-size:15px;font-weight:800">Varian / Pilihan</h3>
          <div class="stack mt-10" style="gap:10px">
            @foreach ($p['option_groups'] as $grp)
              <div>
                <div class="tiny strong">{{ $grp['name'] }}</div>
                <div class="row wrap mt-4" style="gap:6px">
                  @foreach ($grp['options'] ?? [] as $opt)
                    <span class="badge badge--gray">{{ $opt['name'] }}@if (($opt['extra_price'] ?? 0) > 0) (+{{ rp($opt['extra_price']) }})@endif</span>
                  @endforeach
                </div>
              </div>
            @endforeach
          </div>
        </div>
      @endif
    </div>
  </div>
@endsection
