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

    <!-- Breadcrumb Bootstrap dengan Tautan Parent Aktif -->
    @php
      $rawBreadcrumb = html_entity_decode(trim($__env->yieldContent('breadcrumb', 'Workspace')), ENT_QUOTES, 'UTF-8');
      $breadcrumbSegments = array_values(array_filter(
          array_map('trim', explode(' / ', $rawBreadcrumb)),
          static fn (string $seg): bool => $seg !== ''
      ));
      if ($breadcrumbSegments === []) {
          $breadcrumbSegments = ['Workspace'];
      }
      $routeBatch = request()->route('batchTa');
      $isBatchModel = $routeBatch instanceof \App\Models\BatchTa;
      $resolveBreadcrumbUrl = static function (string $label) use ($isBatchModel, $routeBatch): ?string {
          return match ($label) {
              'Dashboard', 'Tugas Akhir' => route('dashboard'),
              'Daftar TA', 'Koordinator TA' => route('koordinator.batch-ta.index'),
              'Pustaka Arsip TA' => route('arsip.index'),
              default => ($isBatchModel && $label === $routeBatch->nama)
                  ? route('koordinator.batch-ta.show', $routeBatch)
                  : null,
          };
      };
      $lastIdx = count($breadcrumbSegments) - 1;
    @endphp
    <nav aria-label="breadcrumb" class="min-w-0">
      <ol class="breadcrumb mb-0 text-xs flex-nowrap" style="font-size: 12.5px;">
        <li class="breadcrumb-item text-nowrap"><a href="{{ route('dashboard') }}" class="text-secondary text-decoration-none">TA FITE</a></li>
        @foreach ($breadcrumbSegments as $idx => $segment)
          @if ($idx < $lastIdx)
            @php $segUrl = $resolveBreadcrumbUrl($segment); @endphp
            <li class="breadcrumb-item text-nowrap">
              @if ($segUrl)
                <a href="{{ $segUrl }}" class="text-secondary text-decoration-none">{{ $segment }}</a>
              @else
                <span class="text-secondary">{{ $segment }}</span>
              @endif
            </li>
          @else
            <li class="breadcrumb-item active text-dark fw-semibold text-truncate" aria-current="page">{{ $segment }}</li>
          @endif
        @endforeach
      </ol>
    </nav>
  </div>

  <!-- Right Quick Actions -->
  <div class="d-flex align-items-center gap-3">
    @php
      $notifUnread = (int) ($unreadNotificationCount ?? 0);
    @endphp

    <!-- Lonceng Notifikasi In-App -->
    <div class="position-relative">
      <button type="button"
              @click.stop="notifDropdownOpen = !notifDropdownOpen; if (notifDropdownOpen) profilePopoverOpen = false;"
              class="btn btn-light p-0 rounded-circle position-relative"
              style="width: 34px; height: 34px;"
              title="Notifikasi"
              aria-label="Notifikasi"
              :aria-expanded="notifDropdownOpen">
        <i class="bi bi-bell fs-6"></i>
        @if ($notifUnread > 0)
          <span class="gh-notif-badge">{{ $notifUnread > 9 ? '9+' : $notifUnread }}</span>
        @endif
      </button>
    </div>

    <!-- User Block Topbar (Compact, only shown when sidebar collapsed) -->
    <div x-show="!sidebarOpen" x-cloak>
      <div class="d-flex align-items-center gap-2 border-start ps-3" style="border-color: #e9ecef !important;">
        <button type="button"
                @click.stop="toggleProfilePopover('topbar')"
                :aria-expanded="profilePopoverOpen && profilePopoverAnchor === 'topbar'"
                class="gh-topbar-avatar-btn d-inline-flex align-items-center justify-content-center rounded-circle border-0 p-0 bg-dark text-white fw-bold flex-shrink-0"
                title="Lihat profil {{ auth()->user()->name }}"
                aria-label="Lihat profil akun">
          @if (auth()->user()->avatarUrl())
            <img src="{{ auth()->user()->avatarUrl() }}"
                 alt="Foto profil {{ auth()->user()->name }}"
                 class="rounded-circle object-fit-cover w-100 h-100">
          @else
            <span>{{ auth()->user()->initials() }}</span>
          @endif
        </button>
        <form action="{{ route('logout') }}" method="POST" class="d-inline-flex align-items-center mb-0">
          @csrf
          <button type="submit" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center justify-content-center p-0 rounded-2" title="Keluar dari akun" style="width: 32px; height: 32px;">
            <i class="bi bi-box-arrow-right fs-6"></i>
          </button>
        </form>
      </div>
    </div>

  </div>

</header>
