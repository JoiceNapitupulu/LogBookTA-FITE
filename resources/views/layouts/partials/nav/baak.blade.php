<div class="gh-sidebar-section-label">Menu Utama</div>
<div class="d-flex flex-column gap-1">
  <a href="{{ route('dashboard') }}"
     class="nav-link-academic {{ request()->routeIs('dashboard') || request()->routeIs('workspace') ? 'active' : '' }}"
     title="Dashboard">
    <i class="bi bi-house-door text-center" style="width: 18px;"></i>
    <span class="text-truncate">Dashboard</span>
  </a>

  <a href="{{ route('ujian.index') }}"
     class="nav-link-academic {{ request()->routeIs('ujian.*') ? 'active' : '' }}"
     title="Seminar & Ujian TA">
    <i class="bi bi-mortarboard text-center" style="width: 18px;"></i>
    <span class="text-truncate">Seminar &amp; Ujian TA</span>
    @if (($sbBadges['ujian'] ?? 0) > 0)
      <span class="gh-nav-badge">{{ $fmtBadge((int) $sbBadges['ujian']) }}</span>
    @endif
  </a>
</div>

<div class="gh-nav-divider"></div>
<div class="gh-sidebar-section-label">Repositori</div>
<div class="d-flex flex-column gap-1">
  <a href="{{ route('arsip.index') }}"
     class="nav-link-academic {{ request()->routeIs('arsip.*') ? 'active' : '' }}"
     title="Pustaka Arsip TA">
    <i class="bi bi-archive text-center" style="width: 18px;"></i>
    <span class="text-truncate">Pustaka Arsip TA</span>
    @if (($sbBadges['arsip'] ?? 0) > 0)
      <span class="gh-nav-badge">{{ $fmtBadge((int) $sbBadges['arsip']) }}</span>
    @endif
  </a>
</div>
