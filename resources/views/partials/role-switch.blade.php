{{-- Switcher peran ketat (RBAC):
  - Admin: tidak menampilkan switcher sama sekali.
  - Penjual terverifikasi (approved): menampilkan switcher Pembeli | Penjual saja (tanpa Admin).
  - Pembeli biasa: menampilkan tombol "Buka Toko / Jadi Penjual" menuju /buyer/upgrade-seller.
--}}
@php
  $authUser = auth()->user();
@endphp

@if ($authUser && $authUser->role !== 'admin')
  @if ($authUser->isApprovedSeller())
    @php $inSellerArea = request()->routeIs('seller.*'); @endphp
    <div class="role-switch" title="Beralih mode Pembeli / Penjual">
      <a href="{{ route('buyer.home') }}" class="{{ ! $inSellerArea ? 'active' : '' }}" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none">
        <span class="role-full">Pembeli</span><span class="role-short">Beli</span>
      </a>
      <a href="{{ route('seller.dashboard') }}" class="{{ $inSellerArea ? 'active' : '' }}" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none">
        <span class="role-full">Penjual</span><span class="role-short">Jual</span>
      </a>
    </div>
  @else
    <a class="fc-btn-primary-soft fc-nav-cta-btn" href="{{ route('buyer.upgrade-seller') }}">
      @if ($authUser->seller_verification_status === 'pending')
        {{ icon('clock', 15) }} Menunggu Verifikasi Toko
      @else
        {{ icon('plus', 15) }} Buka Toko / Jadi Penjual
      @endif
    </a>
  @endif
@endif
