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

<!-- Popover Notifikasi Fixed (Di luar header & container overflow-hidden agar tidak terpotong) -->
<div x-show="notifDropdownOpen"
     x-cloak
     x-transition.opacity.duration.150ms
     @click.outside="notifDropdownOpen = false"
     @keydown.escape.window="notifDropdownOpen = false"
     class="gh-notif-panel position-fixed bg-white border rounded-4 shadow-lg overflow-hidden"
     style="top: 62px; right: 16px; width: 360px; max-width: calc(100vw - 24px); z-index: 1060;"
     role="dialog"
     aria-label="Daftar Notifikasi">
  <div class="gh-notif-header d-flex align-items-center justify-content-between gap-2 px-3 py-2.5 border-bottom">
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
        <button type="submit" class="gh-notif-item w-100 d-flex align-items-start gap-2.5 px-3 py-2.5 border-0 border-bottom text-start {{ $isUnread ? 'is-unread' : '' }}">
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
