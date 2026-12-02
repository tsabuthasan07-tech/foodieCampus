@php
  $status = $activeStatus ?? [];
  $hasSchedule = (bool) ($status['has_schedule'] ?? false);
  $isActiveNow = (bool) ($status['is_active_now'] ?? false);
  $activeUntil = $status['active_until'] ?? null;
  $nextSlotLabel = $status['next_slot_label'] ?? null;
  $schedule = $status['schedule'] ?? [];
  $scheduleNote = $status['schedule_note'] ?? null;
  $todayName = $status['today_name'] ?? '';
  $showDropdown = $showDropdown ?? true;
  $dropdownLabel = $dropdownLabel ?? 'Lihat Jam Aktif Penjual';
  $compact = (bool) ($compact ?? false);
@endphp

<div class="fc-active-hours-block {{ $compact ? 'fc-active-hours-block--compact' : '' }}">
  <div class="fc-active-status-row">
    @if (! $hasSchedule)
      <span class="fc-status-pill fc-status-pill--neutral">
        ● Jam aktif fleksibel
      </span>
    @elseif ($isActiveNow)
      <span class="fc-status-pill fc-status-pill--active">
        ● Aktif sampai {{ $activeUntil }}
      </span>
    @else
      <span class="fc-status-pill fc-status-pill--away">
        ● Di Luar Jam Aktif
      </span>
      @if ($nextSlotLabel)
        <span class="fc-status-next">Buka kembali: <b>{{ $nextSlotLabel }}</b></span>
      @endif
    @endif
  </div>
  @if ($hasSchedule && ! $isActiveNow)
    <p class="fc-status-closed-note">
      Penjual sedang tidak melayani pesanan di luar jam aktif. Silakan pesan kembali saat toko buka.
    </p>
  @endif

  @if ($showDropdown && ($hasSchedule || $scheduleNote))
    <div class="fc-hours-acc" data-hours-acc>
      <button type="button" class="fc-hours-acc__head" data-hours-toggle>
        <span>{{ $dropdownLabel }}</span>
        <span class="fc-dropdown-circle fc-dropdown-circle--xs" aria-hidden="true">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
        </span>
      </button>
      <div class="fc-hours-acc__body">
        <div class="fc-hours-acc__inner">
          <div class="fc-hours-acc__content">
            @if ($hasSchedule)
              <div class="fc-hours-week-list">
                @foreach (\App\Models\Store::DAYS as $day)
                  @php $slots = $schedule[$day] ?? []; @endphp
                  <div class="fc-hours-week-row {{ $day === $todayName ? 'is-today' : '' }}">
                    <span class="fc-hours-day">{{ $day }}{{ $day === $todayName ? ' (Hari ini)' : '' }}</span>
                    <span class="fc-hours-slots">
                      @if (! empty($slots))
                        {{ implode(' · ', array_column($slots, 'label')) }}
                      @else
                        <span class="muted">Tidak aktif</span>
                      @endif
                    </span>
                  </div>
                @endforeach
              </div>
            @endif
            @if ($scheduleNote)
              <div class="fc-hours-note">📝 {{ $scheduleNote }}</div>
            @endif
          </div>
        </div>
      </div>
    </div>
  @endif
</div>
