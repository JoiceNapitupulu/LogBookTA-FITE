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
      $notifList = $topbarNotifications ?? collect();
      $notifUnread = (int) ($unreadNotificationCount ?? 0);
      $resolveNotifMeta = static function (string $title): array {
          $lower = strtolower($title);
          if (str_contains($lower, 'bimbingan') || str_contains($lower, 'janji')) {
              return ['icon' => 'bi-calendar-check', 'class' => 'is-info'];
          }
          if (str_contains($lower, 'logbook') || str_contains($lower, 'notula')) {
              return ['icon' => 'bi-journal-text', 'class' => 'is-warning'];
          }
          if (str_contains($lower, 'ujian') || str_contains($lower, 'seminar') || str_contains($lower, 'sidang') || str_contains($lower, 'revisi')) {
              return ['icon' => 'bi-mortarboard', 'class' => 'is-success'];
          }
          if (str_contains($lower, 'proposal') || str_contains($lower, 'topik')) {
              return ['icon' => 'bi-file-earmark-check', 'class' => 'is-primary'];
          }

          return ['icon' => 'bi-bell', 'class' => 'is-neutral'];
      };
    @endphp

    <!-- Lonceng Notifikasi In-App -->
    <div class="position-relative" @click.away="notifDropdownOpen = false">
      <button type="button"
              @click="notifDropdownOpen = !notifDropdownOpen; if (notifDropdownOpen) profilePopoverOpen = false;"
              class="btn btn-light p-0 rounded-circle position-relative"
              style="width: 34px; height: 34px;"
              title="Notifikasi"
              aria-label="Notifikasi">
        <i class="bi bi-bell fs-6"></i>
        @if ($notifUnread > 0)
          <span class="gh-notif-badge">{{ $notifUnread > 9 ? '9+' : $notifUnread }}</span>
        @endif
      </button>

      <!-- Dropdown Notifikasi Standar -->
      <div x-show="notifDropdownOpen" x-cloak class="gh-notif-panel z-3">
        <div class="gh-notif-header">
          <div class="d-flex align-items-center gap-2">
            <span class="fw-semibold text-dark" style="font-size: 0.875rem;">Notifikasi</span>
            @if ($notifUnread > 0)
              <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle fw-semibold" style="font-size: 0.68rem;">
                {{ $notifUnread }} baru
              </span>
            @endif
          </div>

          @if ($notifUnread > 0)
            <form action="{{ route('notifications.read-all') }}" method="POST" class="mb-0">
              @csrf
              <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none gh-notif-mark-all">
                Tandai semua dibaca
              </button>
            </form>
          @endif
        </div>

        <div class="gh-notif-list">
          @forelse ($notifList as $notif)
            @php
              $title = (string) ($notif->data['title'] ?? 'Pemberitahuan');
              $message = (string) ($notif->data['message'] ?? '');
              $isUnread = $notif->read_at === null;
              $meta = $resolveNotifMeta($title);
            @endphp
            <form action="{{ route('notifications.read', $notif->id) }}" method="POST" class="mb-0">
              @csrf
              <button type="submit" class="gh-notif-item {{ $isUnread ? 'is-unread' : '' }}">
                <span class="gh-notif-icon {{ $meta['class'] }}">
                  <i class="bi {{ $meta['icon'] }}"></i>
                </span>
                <span class="flex-grow-1 min-w-0 text-start">
                  <span class="d-block text-dark lh-sm {{ $isUnread ? 'fw-semibold' : 'fw-medium' }}" style="font-size: 0.8125rem;">
                    {{ $title }}
                  </span>
                  @if ($message !== '')
                    <span class="gh-notif-msg">{{ $message }}</span>
                  @endif
                  <span class="d-block text-secondary mt-1" style="font-size: 0.7rem;">
                    {{ $notif->created_at?->diffForHumans() ?? 'Baru saja' }}
                  </span>
                </span>
                @if ($isUnread)
                  <span class="gh-notif-dot" aria-label="Belum dibaca"></span>
                @endif
              </button>
            </form>
          @empty
            <div class="text-center py-4 px-3">
              <div class="mx-auto mb-2 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                <i class="bi bi-bell-slash text-secondary"></i>
              </div>
              <p class="fw-semibold text-dark small mb-1">Belum ada notifikasi</p>
              <p class="text-secondary mb-0" style="font-size: 0.75rem;">
                Aktivitas bimbingan, proposal, dan seminar akan muncul di sini.
              </p>
            </div>
          @endforelse
        </div>
      </div>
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
