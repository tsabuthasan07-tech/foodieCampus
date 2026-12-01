@props(['title' => null, 'eyebrow' => null, 'sub' => null])
<div class="page-head">
  <div>
    @if ($eyebrow)<div class="eyebrow">{{ $eyebrow }}</div>@endif
    <h1 class="page-title">{{ $title }}</h1>
    @if ($sub)<p class="page-sub">{{ $sub }}</p>@endif
  </div>
  {{ $slot }}
</div>
