<!-- Top Header 56px -->
<header class="gh-glass-header px-3 px-md-4 d-flex align-items-center justify-content-between flex-shrink-0" style="height: 56px;">

  <!-- Left: Hamburger Toggle Button (shown when sidebar collapsed) + Breadcrumb -->
  <div class="d-flex align-items-center gap-2.5 min-w-0">
    <button type="button"
            x-show="!sidebarOpen"
            x-cloak
            @click="toggleSidebar(true)"
            class="gh-icon-btn flex-shrink-0"
            title="Buka menu navigasi"
            aria-label="Buka menu navigasi">
      <i class="bi bi-list fs-5"></i>
    </button>

    <a href="{{ route('dashboard') }}"
       x-show="!sidebarOpen"
       x-cloak
       class="flex-shrink-0"
       style="line-height: 0;"
       title="Dashboard TA FITE IT Del">
      <img src="{{ asset('images/logo-del.png') }}" alt="Logo Institut Teknologi Del" class="object-contain" style="width: 26px; height: 26px;">
    </a>

    <!-- Breadcrumb Bootstrap Sederhana -->
    <nav aria-label="breadcrumb" class="min-w-0">
      <ol class="breadcrumb mb-0 text-xs flex-nowrap" style="font-size: 12.5px;">
        <li class="breadcrumb-item text-nowrap"><a href="{{ route('dashboard') }}" class="text-secondary text-decoration-none">TA FITE</a></li>
        <li class="breadcrumb-item active text-dark fw-semibold text-truncate" aria-current="page">@yield('breadcrumb', 'Workspace')</li>
      </ol>
    </nav>
  </div>

  <!-- Right Quick Actions -->
  <div class="d-flex align-items-center gap-3">

    <!-- Lonceng Notifikasi In-App -->
    <div class="position-relative" @click.away="notifDropdownOpen = false">
      <button type="button"
              @click="notifDropdownOpen = !notifDropdownOpen"
              class="btn btn-light p-0 rounded-circle position-relative"
              style="width: 34px; height: 34px;"
              title="Pemberitahuan">
        <i class="bi bi-bell fs-6"></i>
        <span class="position-absolute top-0 end-0 translate-middle p-1 bg-primary border border-light rounded-circle" style="margin-top: 6px; margin-right: -2px;">
          <span class="visually-hidden">Notifikasi</span>
        </span>
      </button>

      <!-- Dropdown Notifikasi -->
      <div x-show="notifDropdownOpen" x-cloak
           class="position-absolute end-0 mt-2 bg-white border rounded shadow p-3 z-3 text-xs" style="width: 320px; font-size: 12px;">
        <div class="d-flex align-items-center justify-content-between pb-2 border-bottom mb-2">
          <span class="fw-bold text-dark">Pemberitahuan Sistem</span>
          <span class="badge bg-primary-subtle text-primary border border-primary-subtle text-[10px]">Aktif</span>
        </div>
        <div class="d-flex flex-column gap-2" style="max-height: 240px; overflow-y: auto;">
          <div class="p-2 rounded bg-light border">
            <p class="fw-semibold text-dark mb-0.5">Catatan Evaluasi Logbook</p>
            <p class="text-secondary mb-0" style="font-size: 11px;">Dosen pembimbing telah memperbarui catatan asistensi.</p>
          </div>
          <div class="p-2 rounded bg-light border">
            <p class="fw-semibold text-dark mb-0.5">Verifikasi Berkas Ujian TA</p>
            <p class="text-secondary mb-0" style="font-size: 11px;">Koordinator TA melakukan validasi persyaratan naskah.</p>
          </div>
          <div class="p-2 rounded bg-light border">
            <p class="fw-semibold text-dark mb-0.5">Jadwal &amp; Ruangan Ujian</p>
            <p class="text-secondary mb-0" style="font-size: 11px;">BAAK mengalokasikan ruang sidang dan tautan daring.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- User Block Topbar (Compact, only shown when sidebar collapsed) -->
    @auth
      <div x-show="!sidebarOpen" x-cloak>
        <div class="d-flex align-items-center gap-2 border-start ps-3" style="border-color: #e9ecef !important;">
          <div class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0 lh-1"
               title="{{ auth()->user()->name }} ({{ $roleLabel }})"
               style="width: 32px; height: 32px; font-size: 11px;">
            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
          </div>
          <form action="{{ route('logout') }}" method="POST" class="d-inline-flex align-items-center mb-0">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center justify-content-center p-0 rounded-2" title="Keluar dari akun" style="width: 32px; height: 32px;">
              <i class="bi bi-box-arrow-right fs-6"></i>
            </button>
          </form>
        </div>
      </div>
    @else
      <a href="{{ route('login') }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
        <i class="bi bi-box-arrow-in-right"></i>
        <span>Masuk Akun</span>
      </a>
    @endauth

  </div>

</header>
