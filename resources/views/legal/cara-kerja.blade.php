@extends('layouts.buyer')

@section('title', 'Cara Kerja & FAQ | FoodieCampus')

@section('content')
  <div class="container" style="max-width: 800px; padding-top: 24px;">
    <div class="section-head">
      <div>
        <div class="eyebrow">Panduan Pengguna</div>
        <h2 class="section-title">Cara Kerja & FAQ</h2>
      </div>
    </div>

    <div class="faq-container mt-20">
      <!-- Step 1 -->
      <div class="faq-item">
        <button type="button" class="faq-toggle" aria-expanded="false">
          <span class="faq-title">1. Proses Pemesanan (PO / Ready Stock)</span>
          <span class="faq-icon">+</span>
        </button>
        <div class="faq-content">
          <p>Pilih menu di katalog, tentukan kuantitas, dan pilih metode bayar: QRIS Escrow yang aman atau COD tunai saat serah terima di kampus. Lacak status pesanan secara real-time.</p>
        </div>
      </div>

      <!-- Step 2 -->
      <div class="faq-item">
        <button type="button" class="faq-toggle" aria-expanded="false">
          <span class="faq-title">2. Konfirmasi Serah Terima & Titik Temu</span>
          <span class="faq-icon">+</span>
        </button>
        <div class="faq-content">
          <p>Sepakati waktu dan lokasi titik temu melalui fitur Obrolan Toko. Setelah serah terima, konfirmasi pesanan untuk menyelesaikan transaksi dan mencairkan dana escrow.</p>
        </div>
      </div>

      <!-- Step 3 -->
      <div class="faq-item">
        <button type="button" class="faq-toggle" aria-expanded="false">
          <span class="faq-title">3. Biaya Layanan & Komisi Platform</span>
          <span class="faq-icon">+</span>
        </button>
        <div class="faq-content">
          <p>Pembeli dikenakan biaya layanan flat <strong>Rp500</strong> (berlaku sama untuk QRIS maupun COD). Penjual dikenakan komisi platform <strong>5%</strong> dari subtotal produk (berdasarkan harga efektif).</p>
        </div>
      </div>

      <!-- Step 4 -->
      <div class="faq-item">
        <button type="button" class="faq-toggle" aria-expanded="false">
          <span class="faq-title">4. Ketentuan Buka Toko & Verifikasi NIM</span>
          <span class="faq-icon">+</span>
        </button>
        <div class="faq-content">
          <p>Mahasiswa UIN Walisongo dapat membuka toko dengan memasukkan NIM numerik yang terverifikasi dengan domain resmi <code>@student.walisongo.ac.id</code>.</p>
        </div>
      </div>

      <!-- Step 5 -->
      <div class="faq-item">
        <button type="button" class="faq-toggle" aria-expanded="false">
          <span class="faq-title">5. Batas COD & Sistem Sanksi (Strike 3 Tingkat)</span>
          <span class="faq-icon">+</span>
        </button>
        <div class="faq-content">
          <p>Pesanan COD dibatasi maksimal <strong>Rp50.000</strong> dan maksimal <strong>2</strong> pesanan aktif. Pelanggaran dikenakan sanksi bertahap: Strike 1 (peringatan & kunci COD 7 hari), Strike 2 (kunci COD permanen & beku sementara), dan Strike 3 (suspensi permanen).</p>
        </div>
      </div>
    </div>
  </div>

  @push('scripts')
    <script>
      document.addEventListener('click', function (e) {
        var toggle = e.target.closest('.faq-toggle');
        if (!toggle) return;
        var item = toggle.closest('.faq-item');
        var content = item.querySelector('.faq-content');
        var expanded = toggle.getAttribute('aria-expanded') === 'true';

        // Tutup semua FAQ lain
        document.querySelectorAll('.faq-toggle').forEach(function (t) {
          t.setAttribute('aria-expanded', 'false');
          t.closest('.faq-item').querySelector('.faq-content').classList.remove('open');
        });

        if (!expanded) {
          toggle.setAttribute('aria-expanded', 'true');
          content.classList.add('open');
        }
      });
    </script>
  @endpush
@endsection