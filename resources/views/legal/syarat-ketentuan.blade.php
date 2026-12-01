@extends('layouts.buyer')

@section('title', 'Syarat & Ketentuan | FoodieCampus')

@section('content')
  <div class="container">
    <div class="section-head">
      <div>
        <div class="eyebrow">Kebijakan</div>
        <h2 class="section-title">Syarat & Ketentuan</h2>
      </div>
    </div>

    <div class="legal-content mt-20">
      <section class="legal-section">
        <h3>1. Akun & Verifikasi Kampus</h3>
        <p>Semua pembeli mendaftar menggunakan email/nomor telepon. Penjual <strong>wajib verifikasi NIM @student.walisongo.ac.id</strong> untuk membuka toko. NIM hanya numerik; domain ditambahkan otomatis.</p>
      </section>

      <section class="legal-section">
        <h3>2. Harga & Promosi</h3>
        <p>Harga dasar produk minimal <strong>Rp5.000</strong>. Harga promo (opsional) hanya pada Paket Promosi; harus <strong>>= Rp5.000</strong> dan <strong>< harga dasar</strong>. Aktif hanya saat disetujui, dibayar, dan dalam jadwal.</p>
      </section>

      <section class="legal-section">
        <h3>3. Biaya Layanan & Komisi</h3>
        <ul>
          <li>Biaya layanan pembeli: <strong>Rp500</strong> flat (QRIS & COD).</li>
          <li>Komisi platform penjual: <strong>5%</strong> dari subtotal produk (harga efektif), berlaku untuk QRIS & COD.</li>
        </ul>
      </section>

      <section class="legal-section">
        <h3>4. Mekanisme COD & Tagihan</h3>
        <p>Pembeli bayar <code>subtotal + 500</code>. Penyelesaian COD: seller obligation = <code>round(subtotal * 0.05) + 500</code>. Deduction dari Saldo Tersedia, sisa ke <code>cod_fee_debt</code> (cap <strong>Rp10.000</strong>). Jika cap tercapai, COD dikunci hingga lunas via QRIS/auto-offset.</p>
      </section>

      <section class="legal-section">
        <h3>5. Pencairan Saldo Penjual</h3>
        <ul>
          <li>Biaya transfer: <strong>Rp0</strong>.</li>
          <li>Minimal penarikan: <strong>Rp30.000</strong>.</li>
          <li>Cooldown: maks. <strong>1x per minggu (7 hari)</strong> dari penarikan <code>completed</code> terakhir.</li>
          <li>Syarat: rekening terverifikasi, <code>withdrawable_balance &ge; 30000</code>, <code>cod_fee_debt == 0</code>, tidak ada penarikan <code>pending</code>, tidak dalam cooldown.</li>
        </ul>
      </section>

      <section class="legal-section">
        <h3>6. Sistem Sanksi Strike 3 Tingkat</h3>
        <ul>
          <li><strong>Strike 1:</strong> Peringatan + kunci COD 7 hari.</li>
          <li><strong>Strike 2:</strong> Kunci COD permanen + beku sementara (default 3 hari, maks. 7).</li>
          <li><strong>Strike 3:</strong> Suspensi permanen hingga Admin mengembalikan.</li>
        </ul>
      </section>
    </div>
  </div>
@endsection