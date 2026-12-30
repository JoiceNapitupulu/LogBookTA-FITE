@php
  $variant = $variant ?? 'light';
  $iconSize = (int) ($iconSize ?? 32);
  $iconHeight = (int) round($iconSize * (56 / 64));
  $showWordmark = $showWordmark ?? true;
  $showSubtitle = $showSubtitle ?? false;
  $subtitle = $subtitle ?? 'ACADEMIC THESIS LOGBOOK & ARCHIVE SYSTEM';
  $compactSublabel = $compactSublabel ?? null;
  $inkColor = $variant === 'dark' ? '#FFFFFF' : '#1F2937';
  $blueColor = '#2F6BFF';
  $slateColor = $variant === 'dark' ? 'rgba(255, 255, 255, 0.72)' : '#5B6B7F';
  $wordmarkSize = $iconSize >= 36 ? 26 : ($iconSize >= 30 ? 20 : 15);
@endphp

<span class="d-inline-flex align-items-center" style="gap: {{ $iconSize >= 34 ? 14 : 9 }}px;">
  <svg width="{{ $iconSize }}" height="{{ $iconHeight }}" viewBox="0 0 64 56" fill="none" xmlns="http://www.w3.org/2000/svg" class="flex-shrink-0" aria-hidden="true">
    <rect x="24" y="0" width="16" height="7" rx="3.5" fill="{{ $inkColor }}"/>
    <rect x="17" y="12" width="30" height="7" rx="3.5" fill="{{ $inkColor }}"/>
    <rect x="11" y="24" width="42" height="7" rx="3.5" fill="{{ $blueColor }}"/>
    <rect x="5" y="36" width="21" height="7" rx="3.5" fill="{{ $inkColor }}"/>
    <rect x="38" y="36" width="21" height="7" rx="3.5" fill="{{ $inkColor }}"/>
    <rect x="0" y="48" width="21" height="7" rx="3.5" fill="{{ $inkColor }}"/>
    <rect x="43" y="48" width="21" height="7" rx="3.5" fill="{{ $inkColor }}"/>
  </svg>
  @if ($showWordmark)
    <span class="d-inline-flex flex-column" style="min-width: 0; line-height: 1;">
      <span style="font-family: 'Inter', system-ui, -apple-system, sans-serif; font-weight: 800; font-size: {{ $wordmarkSize }}px; letter-spacing: 0.16em; color: {{ $inkColor }}; line-height: 1;">ATLAS</span>
      @if ($showSubtitle)
        <span style="display: block; width: 28px; height: 2.5px; border-radius: 999px; background-color: {{ $blueColor }}; margin-top: 7px; margin-bottom: 6px;"></span>
        <span style="font-family: 'Inter', system-ui, -apple-system, sans-serif; font-weight: 500; font-size: 9px; letter-spacing: 0.14em; color: {{ $slateColor }}; text-transform: uppercase; line-height: 1.35;">{{ $subtitle }}</span>
      @elseif ($compactSublabel)
        <span style="font-family: 'Inter', system-ui, -apple-system, sans-serif; font-weight: 500; font-size: 10px; letter-spacing: 0.04em; color: {{ $slateColor }}; margin-top: 3px; white-space: nowrap;">{{ $compactSublabel }}</span>
      @endif
    </span>
  @endif
</span>
