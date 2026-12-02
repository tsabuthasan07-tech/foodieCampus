@php
  $contact = config('foodiecampus.contact', []);
  $isAuth = auth()->check();
  $user = auth()->user();
  $isSeller = $user && $user->isApprovedSeller();
@endphp

<footer class="fc-footer" role="contentinfo">
  <div class="fc-footer-container">
    <div class="fc-footer-grid">
      <!-- Col 1: Brand & Campus Identity -->
      <div class="fc-footer-col fc-footer-brand">
        <a class="brand fc-footer__brand" href="{{ route('landing') }}">
          @include('partials.logo')
        </a>
        <p class="fc-footer__desc">
          Marketplace pre-order kuliner mahasiswa UIN Walisongo Semarang. Pesan sesuai jadwal kuliah, bayar aman lewat QRIS Escrow atau COD.
        </p>
        <div class="fc-footer__pill">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
          <span>Kampus UIN Walisongo Semarang</span>
        </div>
      </div>

      <!-- Col 2: Jelajahi -->
      <div class="fc-footer-col">
        <h3 class="fc-footer-heading">Jelajahi</h3>
        <ul class="fc-footer-links">
          <li><a href="{{ route('landing') }}">Beranda &amp; Katalog</a></li>
          @if (! $isAuth)
            <li><a href="{{ route('login') }}">Masuk Akun</a></li>
            <li><a href="{{ route('register') }}">Daftar Pembeli</a></li>
          @else
            <li><a href="{{ route('buyer.orders') }}">Pesanan Saya</a></li>
            <li><a href="{{ route('buyer.chat.index') }}">Obrolan</a></li>
            @if ($isSeller)
              <li><a href="{{ route('seller.dashboard') }}">Dashboard Penjual</a></li>
            @else
              <li><a href="{{ route('buyer.upgrade-seller') }}">Buka Toko</a></li>
            @endif
          @endif
        </ul>
      </div>

      <!-- Col 3: Bantuan & Aturan -->
      <div class="fc-footer-col">
        <h3 class="fc-footer-heading">Bantuan &amp; Aturan</h3>
        <ul class="fc-footer-links">
          <li><a href="{{ route('legal.cara-kerja') }}">Cara Kerja &amp; FAQ</a></li>
          <li><a href="{{ route('legal.syarat-ketentuan') }}">Syarat &amp; Ketentuan</a></li>
          <li><a href="{{ route('legal.kebijakan-privasi') }}">Kebijakan Privasi</a></li>
        </ul>
      </div>

      <!-- Col 4: Area Layanan -->
      <div class="fc-footer-col">
        <h3 class="fc-footer-heading">Area Layanan</h3>
        <ul class="fc-footer-contact-list">
          <li>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            <span>{{ $contact['location'] ?? 'Lingkungan Kampus UIN Walisongo, Semarang' }}</span>
          </li>
          <li>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>
            <span>{{ $contact['support_hours'] ?? 'Senin – Sabtu, 07.00 – 20.00 WIB' }}</span>
          </li>
          <li>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
            <span>Khusus Sivitas Akademika &amp; Penjual Terverifikasi NIM</span>
          </li>
          <li>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
            <a href="{{ admin_whatsapp_url() }}" target="_blank" rel="noopener noreferrer">Hubungi Admin ({{ $contact['whatsapp_display'] ?? '+62 877-4193-8973' }})</a>
          </li>
          @if (! empty($contact['email']))
            <li>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
              <a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a>
            </li>
          @endif
          @if (! empty($contact['instagram_handle']))
            <li>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
              <a href="{{ $contact['instagram_url'] ?? '#' }}" target="_blank" rel="noopener noreferrer">{{ $contact['instagram_handle'] }}</a>
            </li>
          @endif
        </ul>
      </div>
    </div>

    <div class="fc-footer-bottom">
      <p>© {{ date('Y') }} FoodieCampus · UIN Walisongo Semarang.</p>
      <p>Pembayaran QRIS Escrow &amp; COD Kampus</p>
    </div>
  </div>
</footer>
