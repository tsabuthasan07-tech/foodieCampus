@extends('layouts.seller')
@section('title', 'Titik Temu — FoodieCampus')

@section('content')
  <div class="page-head">
    <div>
      <div class="eyebrow">Koordinasi</div>
      <h1 class="page-title">Titik temu kini melalui Obrolan</h1>
      <p class="page-sub">Kesepakatan lokasi dan jam serah terima dilakukan langsung bersama pembeli di menu Obrolan.</p>
    </div>
  </div>
  <div class="card">
    <div class="empty">
      <div class="empty__icon" style="background:#FFF7ED;color:#F97316">{{ icon('chat', 26) }}</div>
      <h3>Gunakan Fitur Obrolan &amp; Kartu Titik Temu</h3>
      <p>Anda dapat mengajukan lokasi, patokan, serta jam ketemuan sesuai jadwal kosong kuliah langsung di dalam obrolan pesanan.</p>
      <a class="btn btn--sm mt-8" href="{{ route('seller.chat.index') }}">{{ icon('chat', 15) }} Buka Obrolan</a>
    </div>
  </div>
@endsection
