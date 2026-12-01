@extends('layouts.seller')
@section('title', 'Detail Pesanan '.$o['id'].' — FoodieCampus')

@section('content')
  @php
    $nextLabel = ['Konfirmasi pesanan', 'Tandai siap di titik temu', 'Selesaikan pesanan'][$o['status']] ?? null;
    $nextMsg = ['Pesanan dikonfirmasi. Pembeli akan diberi tahu.', 'Pesanan siap di titik temu.', 'Pesanan selesai. Dana diteruskan ke saldo penjual.'][$o['status']] ?? null;
  @endphp
  <a class="back-btn" href="{{ route('seller.orders') }}">{{ icon('arrowLeft', 16) }} Kembali</a>
  <div class="between wrap">
    <div><h1 class="page-title">{{ $o['id'] }}</h1><p class="page-sub">{{ $o['date'] }} · {{ $o['buyer'] }}</p></div>
    {{ status_badge($o['status']) }}
  </div>
  <div class="split mt-16">
    <div class="stack">
      <div class="card card--pad">
        <div class="between"><h3 style="font-size:15px;font-weight:800">Pembeli</h3><span class="badge badge--green">{{ icon('shield', 12) }} Terverifikasi</span></div>
        <div class="row mt-16">
          <div class="avatar">{{ mb_substr($o['buyer'], 0, 1) }}</div>
          <div>
            <div class="strong">{{ $o['buyer'] }}</div>
            <div class="tiny muted">
              @if (! empty($o['buyer_nim']) && $o['buyer_nim'] !== '—')
                Mahasiswa · NIM {{ $o['buyer_nim'] }}
              @else
                Pembeli Terverifikasi
              @endif
            </div>
          </div>
          <a class="fc-btn-secondary btn--sm" style="margin-left:auto" href="{{ route('chat.order', $o['id']) }}">{{ icon('chat', 14) }} Chat Pembeli</a>
        </div>
      </div>
      <div class="card">
        <div class="card-head"><h3>Item pesanan</h3><span class="small muted">{{ array_sum(array_column(order_items($o), 'qty')) }} item</span></div>
        <div class="card-body"><x-order-lines :o="$o" /></div>
      </div>
      <div class="card card--pad">
        <h3 style="font-size:15px;font-weight:800">Status pesanan</h3>
        <x-timeline :o="$o" />
      </div>
    </div>
    <div class="stack">
      <div class="card card--pad">
        <div class="between">
          <h3 style="font-size:15px;font-weight:800">Serah terima</h3>
          <a class="link" href="{{ route('chat.order', $o['id']) }}">Atur di Obrolan</a>
        </div>
        <div class="fc-meetup-map-banner mt-16"><span class="fc-meetup-map-banner__pin">{{ icon('pin', 14) }} {{ $o['pickup'] }}</span></div>
        <div class="small strong mt-16">{{ $o['pickup'] }}</div>
        <div class="tiny muted">{{ $o['time'] }}</div>
        <a class="fc-btn-secondary btn--block btn--sm mt-12" href="{{ route('chat.order', $o['id']) }}">{{ icon('chat', 15) }} Chat Pembeli &amp; Sepakati Titik Temu</a>
        <hr class="divider">
        <div class="between"><span class="small muted">Pembayaran</span>{{ pay_badge($o) }}</div>
        @if ($o['is_pure_cod'] ?? false)
          <div class="alert alert--info mt-10" style="font-size:12px">
            {{ icon('wallet', 15) }}
            <span><b>Total Tunai yang Dibayarkan Pembeli: {{ rp($o['remaining_cash'] ?: $o['total_amount']) }}</b> (termasuk biaya layanan {{ rp($o['service_fee'] ?: \App\Models\Order::buyerServiceFee()) }})</span>
          </div>
        @endif
      </div>
      <div class="card card--pad">
        @if ($o['is_disputed'] ?? false)
          <button type="button" class="fc-btn-secondary btn--block btn--lg" disabled>{{ icon('shield', 17) }} Pesanan Dibekukan (Sengketa Aktif)</button>
          <div class="tiny muted center mt-8">Status pesanan dan dana escrow dibekukan sementara hingga Admin Kampus menyelesaikan laporan.</div>
        @elseif (($o['is_pure_cod'] ?? false) && $o['status'] === 2 && ! ($o['awaiting_handover_confirm'] ?? false))
          <h3 style="font-size:15px;font-weight:800">Bukti Serah Terima COD</h3>
          <p class="tiny muted mt-4">Unggah foto serah terima pesanan &amp; pembayaran tunai ({{ rp($o['remaining_cash'] ?: $o['total_amount']) }}) sebelum menyelesaikan pesanan.</p>
          <form method="POST" action="{{ route('seller.order.handover', $o['id']) }}" enctype="multipart/form-data" class="stack mt-12" style="gap:10px">
            @csrf
            <input type="file" id="fc-handover-photo" name="handover_photo" accept="image/*" capture="environment" required style="display:none">
            <label for="fc-handover-photo" class="fc-btn-upload btn--block" id="fc-handover-photo-label">
              {{ icon('upload', 15) }} <span id="fc-handover-photo-text">Ambil / Unggah Foto Bukti Serah Terima</span>
            </label>
            <div id="fc-handover-preview" style="display:none">
              <img src="" alt="Pratinjau foto serah terima" style="width:100%;max-height:180px;object-fit:cover;border-radius:12px;border:1px solid #E2E8F0">
            </div>
            @error('handover_photo')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
            <button type="submit" class="fc-btn-success btn--block btn--lg">{{ icon('check', 17) }} Serahkan &amp; Terima Tunai</button>
          </form>
        @elseif (($o['awaiting_handover_confirm'] ?? false) && $o['status'] === 2)
          <div class="between wrap" style="gap:8px">
            <h3 style="font-size:15px;font-weight:800">Menunggu Konfirmasi Pembeli</h3>
            <span class="badge badge--wait">COD · Auto-selesai 2 jam</span>
          </div>
          <p class="tiny muted mt-6">Foto bukti serah terima telah diunggah pada <b>{{ $o['handover_submitted_at'] }}</b>. Jika pembeli tidak merespons, pesanan otomatis selesai pada <b>{{ $o['handover_auto_complete_at'] }}</b>.</p>
          @if (! empty($o['handover_photo_url']))
            <button type="button" class="fc-btn-secondary btn--sm mt-10" data-fc-lightbox-src="{{ $o['handover_photo_url'] }}" data-fc-lightbox-caption="Foto Bukti Serah Terima — {{ $o['id'] }}">
              {{ icon('eye', 14) }} Lihat Foto Serah Terima
            </button>
          @endif
        @elseif ($o['status'] >= 0 && $o['status'] < 3)
          <form method="POST" action="{{ route('seller.order.status', $o['id']) }}">
            @csrf
            <button type="submit" class="fc-btn-success btn--block btn--lg">{{ icon('check', 17) }} {{ $nextLabel }}</button>
          </form>
          @if (($o['is_pure_cod'] ?? false) && $o['status'] === 0)
            <form method="POST" action="{{ route('seller.order.decline', $o['id']) }}" class="mt-8" onsubmit="return confirm('Tolak pesanan COD ini? Tidak ada penalti strike dan stok akan dikembalikan.');">
              @csrf
              <button type="submit" class="fc-btn-danger-soft btn--block btn--sm">Tolak Pesanan COD</button>
            </form>
          @endif
          <div class="tiny muted center mt-8">Status akan langsung terlihat oleh pembeli.</div>
        @elseif ($o['status'] === 3)
          <button type="button" class="fc-btn-success btn--block btn--lg" disabled>{{ icon('check', 17) }} Pesanan selesai</button>
          <div class="tiny muted center mt-8">Selesai{{ ! empty($o['completed_at']) ? ' pada '.$o['completed_at'] : '' }}. {{ ($o['is_pure_cod'] ?? false) ? 'Transaksi tunai COD telah tercatat.' : 'Dana diteruskan ke saldo toko jika tidak ada sengketa.' }}</div>
        @else
          <button type="button" class="fc-btn-secondary btn--block btn--lg" disabled>Pesanan dibatalkan</button>
        @endif
      </div>
      @include('partials.order-dispute-card', ['o' => $o, 'role' => 'seller'])
      <div class="alert alert--warn">{{ icon('alert', 15) }}<span>Jangan menandai selesai sebelum pembeli menerima pesanan. Dana e-wallet baru dicairkan setelah status selesai.</span></div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    (function () {
      var input = document.getElementById('fc-handover-photo');
      var preview = document.getElementById('fc-handover-preview');
      var textEl = document.getElementById('fc-handover-photo-text');
      if (input && preview) {
        input.addEventListener('change', function () {
          var f = input.files && input.files[0];
          if (!f) {
            preview.style.display = 'none';
            if (textEl) textEl.textContent = 'Ambil / Unggah Foto Bukti Serah Terima';
            return;
          }
          if (textEl) textEl.textContent = f.name;
          var img = preview.querySelector('img');
          if (img) img.src = URL.createObjectURL(f);
          preview.style.display = 'block';
        });
      }
    })();
  </script>
@endpush
