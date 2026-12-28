<!-- ================================================================= -->
<!-- SOFT-CANVAS COLLAPSIBLE SIDEBAR (WHITE ACTIVE PILL)              -->
<!-- ================================================================= -->
<aside class="gh-sidebar select-none"
       :class="{ 'is-collapsed': !sidebarOpen }"
       aria-label="Navigasi Utama">
  <div class="gh-sidebar-inner">
    @php
      $sbBadges = $sidebarBadges ?? ['batch' => 0, 'logbook' => 0, 'bimbingan' => 0, 'ujian' => 0, 'arsip' => 0];
      $fmtBadge = fn (int $n): string => $n > 99 ? '99+' : (string) $n;
    @endphp

    <!-- Top Section -->
    <div class="overflow-y-auto flex-grow-1">
      <!-- Sidebar Header: Logo Del & Tombol Collapse Sidebar -->
      <div class="px-3 d-flex align-items-center justify-content-between" style="height: 60px;">
        <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none min-w-0">
          <img src="{{ asset('images/logo-del.png') }}" alt="Logo Institut Teknologi Del" class="flex-shrink-0 object-contain" style="width: 28px; height: 28px;">
          <div style="min-width: 0;">
            <span class="d-block fw-bold text-dark lh-1 text-nowrap" style="font-size: 13.5px; letter-spacing: -0.2px;">TA FITE IT Del</span>
            <span class="d-block text-secondary lh-1 mt-1 text-nowrap" style="font-size: 10.5px;">Workspace Akademik</span>
          </div>
        </a>

        <button type="button"
                @click="toggleSidebar(false)"
                class="gh-close-btn"
                title="Tutup menu"
                aria-label="Tutup menu">
          <i class="bi bi-layout-sidebar-inset" style="font-size: 0.95rem;"></i>
        </button>
      </div>

      <!-- Navigation Items per Role dengan Pill Putih Aktif & Badge Counter Antrean -->
      <nav class="px-3 py-2">
        @include('layouts.partials.nav.' . $navRole)
      </nav>
    </div>

    <!-- Sidebar Footer: Kartu Akun Pengguna -->
    <div class="px-3 pb-3 pt-2 flex-shrink-0">
      @auth
        <div class="gh-sidebar-section-label px-1 mb-1.5">Akun</div>
        <div class="gh-account-card">
          <div class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0 lh-1"
               style="width: 34px; height: 34px; font-size: 11.5px;">
            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
          </div>
          <div class="min-w-0 flex-grow-1 lh-sm">
            <div class="fw-semibold text-dark text-truncate" style="font-size: 12.5px;" title="{{ auth()->user()->name }}">
              {{ auth()->user()->name }}
            </div>
            <div class="text-secondary text-truncate" style="font-size: 11px;">
              {{ $roleLabel }}
            </div>
          </div>
          <form action="{{ route('logout') }}" method="POST" class="d-inline-flex mb-0 flex-shrink-0">
            @csrf
            <button type="submit"
                    class="btn btn-sm btn-outline-danger d-inline-flex align-items-center justify-content-center p-0 rounded-2"
                    title="Keluar dari akun"
                    aria-label="Keluar dari akun"
                    style="width: 30px; height: 30px;">
              <i class="bi bi-box-arrow-right" style="font-size: 0.85rem;"></i>
            </button>
          </form>
        </div>
      @else
        <div class="text-center py-1">
          <span class="text-secondary d-block" style="font-size: 11px;">
            LogBookTA &middot; FITE IT Del
          </span>
        </div>
      @endauth
    </div>
  </div>
</aside>
