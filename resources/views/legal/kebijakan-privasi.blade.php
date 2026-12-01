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
        @php $contactEmail = config('foodiecampus.contact.email'); @endphp
        @if (! empty($contactEmail))
          <p>Untuk menghapus data atau mengajukan bantuan, hubungi <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a> atau melalui fitur <b>Obrolan</b> di dalam aplikasi. Kami akan memproses permintaan dalam 30 hari kerja.</p>
        @else
          <p>Untuk mengajukan bantuan, pelaporan kendala, atau permintaan penghapusan data akun, silakan hubungi kami melalui fitur <b>Obrolan</b> di dalam aplikasi atau kanal resmi Admin Kampus FoodieCampus. Permintaan akan diproses dalam 30 hari kerja.</p>
        @endif
      </section>
    </div>
  </div>
@endsection