<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Dashboard') — ATLAS</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

  <!-- Google Fonts: Plus Jakarta Sans & Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Bootstrap 5.3 CSS & Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  @vite(['resources/css/app.css', 'resources/css/workspace.css', 'resources/js/app.js'])
  @stack('styles')
</head>
<body class="overflow-x-hidden" x-data="{
    notifDropdownOpen: false,
    profilePopoverOpen: false,
    profilePopoverAnchor: 'sidebar',
    sidebarOpen: localStorage.getItem('ta_fite_sidebar_open') !== 'false',
    toggleSidebar(state) {
      this.sidebarOpen = typeof state === 'boolean' ? state : !this.sidebarOpen;
      this.profilePopoverOpen = false;
      localStorage.setItem('ta_fite_sidebar_open', this.sidebarOpen ? 'true' : 'false');
    },
    toggleProfilePopover(anchor) {
      if (this.profilePopoverOpen && this.profilePopoverAnchor === anchor) {
        this.profilePopoverOpen = false;
        return;
      }
      this.notifDropdownOpen = false;
      this.profilePopoverAnchor = anchor;
      this.profilePopoverOpen = true;
    }
  }">

  @php
    $authUser = auth()->user();
    $roleLabel = 'Pengguna';
    $navRole = null;

    if ($authUser->isKoordinator()) {
        $roleLabel = 'Koordinator TA';
        $navRole = 'koordinator';
    } elseif ($authUser->isDosen()) {
        $roleLabel = 'Dosen Pembimbing';
        $navRole = 'dosen';
    } elseif ($authUser->isBaak()) {
        $roleLabel = 'BAAK';
        $navRole = 'baak';
    } elseif ($authUser->isTA()) {
        $roleLabel = 'Teaching Assistant';
        $navRole = 'ta';
    } elseif ($authUser->isMahasiswa()) {
        $roleLabel = 'Mahasiswa';
        $navRole = 'mahasiswa';
    }
  @endphp

  @include('layouts.partials.toasts')

  <div class="d-flex h-100 gh-shell-bg" style="height: 100vh; overflow: hidden;">
    @include('layouts.partials.sidebar')

    <div class="flex-grow-1 d-flex flex-column h-100 overflow-hidden gh-main-panel"
         :class="{ 'has-sidebar': sidebarOpen }"
         style="min-width: 0;">

      @include('layouts.partials.topbar')

      <main class="flex-grow-1 overflow-y-auto main-workspace-canvas w-100 mx-auto" style="max-width: 1200px;">
        @yield('content')
      </main>
    </div>
  </div>

  @include('layouts.partials.notifications-popover')
  @include('layouts.partials.profile-popover')

  <!-- Bootstrap 5.3 JS Bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  @stack('scripts')
</body>
</html>
