@php
  $profileUser = auth()->user();
  $mhsProfile = $profileUser->isMahasiswa() ? $profileUser->mahasiswaProfile : null;
  $dsnProfile = $profileUser->isDosen() ? $profileUser->dosenProfile : null;
  $avatarUrl = $profileUser->avatarUrl();
@endphp

<!-- Floating Profile Popover (Liquid Glass Academic Light) -->
<div x-show="profilePopoverOpen"
     x-cloak
     x-transition.opacity.duration.150ms
     @click.outside="profilePopoverOpen = false"
     @keydown.escape.window="profilePopoverOpen = false"
     :class="profilePopoverAnchor === 'topbar' ? 'gh-profile-popover is-topbar' : 'gh-profile-popover is-sidebar'"
     role="dialog"
     aria-label="Profil Akun">

  <!-- Header: Foto Profil, Nama, & Peran -->
  <div class="gh-profile-header">
    <div class="gh-profile-avatar-wrap">
      @if ($avatarUrl)
        <img src="{{ $avatarUrl }}"
             alt="Foto profil {{ $profileUser->name }}"
             class="gh-profile-avatar-img">
      @else
        <div class="gh-profile-avatar-fallback">{{ $profileUser->initials() }}</div>
      @endif

      <form action="{{ route('profile.avatar.update') }}"
            method="POST"
            enctype="multipart/form-data"
            class="mb-0">
        @csrf
        <input id="gh-avatar-file-input"
               type="file"
               name="avatar"
               accept="image/png,image/jpeg,image/webp"
               class="d-none"
               onchange="this.form.submit()">
        <label for="gh-avatar-file-input"
               class="gh-profile-avatar-btn"
               title="Ganti foto profil"
               aria-label="Ganti foto profil">
          <i class="bi bi-camera"></i>
        </label>
      </form>
    </div>

    <div class="fw-bold text-dark lh-sm mt-2 px-2" style="font-size: 0.95rem;">
      {{ $profileUser->name }}
    </div>
    <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle fw-semibold mt-1" style="font-size: 0.7rem;">
      {{ $roleLabel }}
    </span>

    @if ($avatarUrl)
      <form action="{{ route('profile.avatar.destroy') }}" method="POST" class="mt-1 mb-0">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-link btn-sm p-0 text-danger text-decoration-none" style="font-size: 0.72rem;">
          Hapus foto
        </button>
      </form>
    @endif
  </div>

  <!-- Daftar Informasi Penting -->
  <div class="gh-profile-meta-list">
    <div class="gh-profile-meta-row">
      <span class="gh-profile-meta-icon"><i class="bi bi-envelope"></i></span>
      <div class="min-w-0 flex-grow-1">
        <div class="gh-profile-meta-label">Email</div>
        <div class="gh-profile-meta-value text-break">{{ $profileUser->email }}</div>
      </div>
    </div>

    @if ($mhsProfile)
      <div class="gh-profile-meta-row">
        <span class="gh-profile-meta-icon"><i class="bi bi-person-badge"></i></span>
        <div class="min-w-0 flex-grow-1">
          <div class="gh-profile-meta-label">NIM</div>
          <div class="gh-profile-meta-value">{{ $mhsProfile->nim }}</div>
        </div>
      </div>
      <div class="gh-profile-meta-row">
        <span class="gh-profile-meta-icon"><i class="bi bi-mortarboard"></i></span>
        <div class="min-w-0 flex-grow-1">
          <div class="gh-profile-meta-label">Program Studi</div>
          <div class="gh-profile-meta-value">{{ $mhsProfile->prodi }}</div>
        </div>
      </div>
      @if ($mhsProfile->angkatan)
        <div class="gh-profile-meta-row">
          <span class="gh-profile-meta-icon"><i class="bi bi-calendar3"></i></span>
          <div class="min-w-0 flex-grow-1">
            <div class="gh-profile-meta-label">Angkatan</div>
            <div class="gh-profile-meta-value">{{ $mhsProfile->angkatan }}</div>
          </div>
        </div>
      @endif
    @elseif ($dsnProfile)
      <div class="gh-profile-meta-row">
        <span class="gh-profile-meta-icon"><i class="bi bi-person-badge"></i></span>
        <div class="min-w-0 flex-grow-1">
          <div class="gh-profile-meta-label">NIDN</div>
          <div class="gh-profile-meta-value">
            {{ $dsnProfile->nidn }}@if ($dsnProfile->kode_dosen) ({{ $dsnProfile->kode_dosen }})@endif
          </div>
        </div>
      </div>
      <div class="gh-profile-meta-row">
        <span class="gh-profile-meta-icon"><i class="bi bi-mortarboard"></i></span>
        <div class="min-w-0 flex-grow-1">
          <div class="gh-profile-meta-label">Program Studi</div>
          <div class="gh-profile-meta-value">{{ $dsnProfile->prodi }}</div>
        </div>
      </div>
    @else
      <div class="gh-profile-meta-row">
        <span class="gh-profile-meta-icon"><i class="bi bi-building"></i></span>
        <div class="min-w-0 flex-grow-1">
          <div class="gh-profile-meta-label">Unit</div>
          <div class="gh-profile-meta-value">
            {{ $profileUser->isBaak() ? 'BAAK Fakultas (FITE)' : 'Teaching Assistant (FITE)' }}
          </div>
        </div>
      </div>
    @endif
  </div>

  <!-- Footer: Tombol Keluar -->
  <div class="gh-profile-footer">
    <form action="{{ route('logout') }}" method="POST" class="mb-0">
      @csrf
      <button type="submit" class="btn btn-outline-danger btn-sm w-100 d-inline-flex align-items-center justify-content-center gap-2">
        <i class="bi bi-box-arrow-right"></i>
        <span>Keluar</span>
      </button>
    </form>
  </div>
</div>
