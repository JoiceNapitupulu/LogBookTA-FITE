<div class="gh-sidebar-section-label">Menu Utama</div>
<div class="d-flex flex-column gap-1">
  <a href="{{ route('dashboard') }}"
     class="nav-link-academic {{ request()->routeIs('dashboard') || request()->routeIs('workspace') ? 'active' : '' }}"
     title="Dashboard">
    <i class="bi bi-house-door text-center" style="width: 18px;"></i>
    <span class="text-truncate">Dashboard</span>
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
