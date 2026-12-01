@extends('layouts.admin')
@section('title', 'Verifikasi Penjual — FoodieCampus')

@section('content')
  <div class="page-head">
    <div>
      <div class="eyebrow">Keamanan</div>
      <h1 class="page-title">Verifikasi pengajuan penjual</h1>
      <p class="page-sub">Cocokkan email kampus (.ac.id), fakultas, jurusan, angkatan, dan data toko sebelum mengaktifkan akun penjual.</p>
    </div>
    <span class="badge badge--wait">{{ count($verify) }} menunggu</span>
  </div>

  @if (count($verify))
    @include('admin.partials.verify-cards', ['items' => $verify])
  @else
    <div class="card"><div class="empty">
      <div class="empty__icon" style="background:var(--green-50);color:var(--green)">{{ icon('check', 26) }}</div>
      <h3>Semua pengajuan sudah diverifikasi</h3>
      <p>Tidak ada antrean verifikasi penjual saat ini.</p>
    </div></div>
  @endif

  <div class="alert alert--info mt-16">{{ icon('shield', 15) }}<span>Penjual yang disetujui otomatis mendapat role <b>Penjual</b> dan tokonya langsung aktif. Pengajuan yang ditolak akan menampilkan catatan alasan kepada pembeli untuk diperbaiki.</span></div>
@endsection
