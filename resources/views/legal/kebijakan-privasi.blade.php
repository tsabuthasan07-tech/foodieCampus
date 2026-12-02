@extends('layouts.buyer')

@section('title', 'Kebijakan Privasi | FoodieCampus')

@section('content')
  <div class="container">
    <div class="section-head">
      <div>
        <div class="eyebrow">Kebijakan</div>
        <h2 class="section-title">Kebijakan Privasi</h2>
      </div>
    </div>

    <div class="legal-content mt-20">
      <section class="legal-section">
        <h3>1. Data yang Kami Kumpulkan</h3>
        <p>Kami mengumpulkan data berikut: nama, email, NIM (untuk penjual), riwayat pesanan, obrolan, foto bukti serah terima/menu (via Cloudinary), dan data pembayaran (Midtrans).</p>
      </section>

      <section class="legal-section">
        <h3>2. Tujuan Penggunaan Data</h3>
        <p>Data kami digunakan untuk: mengelola akun, memproses pesanan, menyediakan layanan obrolan, memastikan keamanan, dan menyampaikan notifikasi. Kami tidak menjual data ke pihak ketiga.</p>
      </section>

      <section class="legal-section">
        <h3>3. Keamanan Akun</h3>
        <p>Semua data dialokasikan secara aman. Penjual wajib memastikan keamanan NIM/email kampus. Kami menerapkan otentikasi dua faktor (2FA) untuk tindakan sensitif.</p>
      </section>

      <section class="legal-section">
        <h3>4. Kontak &amp; Penghapusan Data</h3>
        <p>Untuk mengajukan bantuan, pelaporan kendala aplikasi/pesanan, atau permintaan penghapusan data akun, silakan hubungi Admin Kampus FoodieCampus melalui WhatsApp resmi di bawah ini. Permintaan Anda akan diproses dalam 3–7 hari kerja.</p>
        <div class="mt-12">
          <a href="{{ admin_whatsapp_url() }}" target="_blank" rel="noopener noreferrer" class="fc-btn-whatsapp">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
            <span>Hubungi Admin ({{ config('foodiecampus.contact.whatsapp_display', '+62 877-4193-8973') }})</span>
          </a>
        </div>
      </section>
    </div>
  </div>
@endsection