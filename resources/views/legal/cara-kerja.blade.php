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

    <div class="card card--pad mt-24">
      <h3 style="font-size:16px;font-weight:700;margin:0 0 6px">Masih butuh bantuan?</h3>
      <p class="small muted" style="margin:0 0 14px">Untuk mengajukan bantuan, pelaporan kendala aplikasi/pesanan, atau permintaan penghapusan data akun, silakan hubungi Admin Kampus FoodieCampus melalui WhatsApp resmi di bawah ini.</p>
      <a href="{{ admin_whatsapp_url() }}" target="_blank" rel="noopener noreferrer" class="fc-btn-whatsapp">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
        <span>Hubungi Admin ({{ config('foodiecampus.contact.whatsapp_display', '+62 877-4193-8973') }})</span>
      </a>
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