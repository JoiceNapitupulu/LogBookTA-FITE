<div class="gh-sidebar-section-label">Menu Utama</div>
<div class="d-flex flex-column gap-1">
  <a href="{{ route('dashboard') }}"
     class="nav-link-academic {{ request()->routeIs('dashboard') || request()->routeIs('workspace') ? 'active' : '' }}"
     title="Dashboard">
    <i class="bi bi-house-door text-center" style="width: 18px;"></i>
    <span class="text-truncate">Dashboard</span>
  </a>

  <a href="{{ route('koordinator.batch-ta.index') }}"
     class="nav-link-academic {{ request()->routeIs('koordinator.batch-ta.*') ? 'active' : '' }}"
     title="Ruang & Periode TA">
    <i class="bi bi-collection text-center" style="width: 18px;"></i>
    <span class="text-truncate">Ruang &amp; Periode TA</span>
    @if (($sbBadges['batch'] ?? 0) > 0)
      <span class="gh-nav-badge">{{ $fmtBadge((int) $sbBadges['batch']) }}</span>
    @endif
  </a>

  <a href="{{ route('logbook.index') }}"
     class="nav-link-academic {{ request()->routeIs('logbook.*') ? 'active' : '' }}"
     title="Logbook Bimbingan">
    <i class="bi bi-journal-text text-center" style="width: 18px;"></i>
    <span class="text-truncate">Logbook Bimbingan</span>
    @if (($sbBadges['logbook'] ?? 0) > 0)
      <span class="gh-nav-badge">{{ $fmtBadge((int) $sbBadges['logbook']) }}</span>
    @endif
  </a>

  <a href="{{ route('bimbingan.index') }}"
     class="nav-link-academic {{ request()->routeIs('bimbingan.*') ? 'active' : '' }}"
     title="Janji Bimbingan">
    <i class="bi bi-calendar-check text-center" style="width: 18px;"></i>
    <span class="text-truncate">Janji Bimbingan</span>
    @if (($sbBadges['bimbingan'] ?? 0) > 0)
      <span class="gh-nav-badge">{{ $fmtBadge((int) $sbBadges['bimbingan']) }}</span>
    @endif
  </a>

  <a href="{{ route('ujian.index') }}"
     class="nav-link-academic {{ request()->routeIs('ujian.*') ? 'active' : '' }}"
     title="Seminar & Sidang TA">
    <i class="bi bi-mortarboard text-center" style="width: 18px;"></i>
    <span class="text-truncate">Seminar &amp; Sidang TA</span>
    @if (($sbBadges['ujian'] ?? 0) > 0)
      <span class="gh-nav-badge">{{ $fmtBadge((int) $sbBadges['ujian']) }}</span>
    @endif
  </a>
</div>

<div class="gh-nav-divider"></div>
<div class="gh-sidebar-section-label">Kelola Koordinator</div>
<div class="d-flex flex-column gap-1">
  <a href="{{ route('koordinator.rekap-proposal') }}"
     class="nav-link-academic {{ request()->routeIs('koordinator.rekap-proposal') ? 'active' : '' }}"
     title="Rekap Proposal Topik">
    <i class="bi bi-file-earmark-check text-center" style="width: 18px;"></i>
    <span class="text-truncate">Rekap Proposal Topik</span>
  </a>

  <a href="{{ route('tugas-akhir.perubahan.index') }}"
     class="nav-link-academic {{ request()->routeIs('tugas-akhir.perubahan.*') ? 'active' : '' }}"
     title="Permohonan Ganti Judul">
    <i class="bi bi-pencil-square text-center" style="width: 18px;"></i>
    <span class="text-truncate">Permohonan Ganti Judul</span>
    @if (($sbBadges['perubahan'] ?? 0) > 0)
      <span class="gh-nav-badge">{{ $fmtBadge((int) $sbBadges['perubahan']) }}</span>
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
