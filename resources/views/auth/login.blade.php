@extends('layouts.auth')

@section('title', 'Sign In')

@section('content')
<main class="atlas-glass-canvas" x-data="{ showPassword: false, showHelp: false }">
  <div class="atlas-dot-grid" aria-hidden="true"></div>
  <div class="atlas-orb atlas-orb-primary" aria-hidden="true"></div>
  <div class="atlas-orb atlas-orb-secondary" aria-hidden="true"></div>

  <section class="atlas-glass-card" aria-label="Formulir Masuk ATLAS">
    <!-- Logo ATLAS ("Ledger") dengan ruang aman -->
    <div class="text-center mb-4">
      <div class="d-inline-flex justify-content-center py-2">
        @include('partials.atlas-logo', [
          'variant' => 'light',
          'iconSize' => 38,
          'showWordmark' => true,
          'showSubtitle' => true,
        ])
      </div>
      <p class="mt-3" style="font-size: 0.8125rem; color: #5B6B7F; line-height: 1.5;">
        Setiap catatan, selangkah ke puncak.
      </p>
    </div>

    <!-- Flash Error / Info -->
    @if ($errors->any())
      <div class="atlas-glass-alert atlas-glass-alert-danger d-flex align-items-start gap-2 mb-3" role="alert">
        <i class="bi bi-exclamation-circle-fill flex-shrink-0 mt-0.5"></i>
        <span>{{ $errors->first() }}</span>
      </div>
    @elseif (session('info'))
      <div class="atlas-glass-alert atlas-glass-alert-info d-flex align-items-start gap-2 mb-3" role="status">
        <i class="bi bi-info-circle-fill flex-shrink-0 mt-0.5"></i>
        <span>{{ session('info') }}</span>
      </div>
    @endif

    <!-- Form Login -->
    <form action="{{ route('login.post') }}" method="POST" novalidate>
      @csrf

      <div class="mb-3">
        <label for="username" class="atlas-label">Username</label>
        <div class="atlas-input-wrap">
          <i class="bi bi-person atlas-input-icon" aria-hidden="true"></i>
          <input id="username"
                 type="text"
                 name="username"
                 value="{{ old('username') }}"
                 required
                 autofocus
                 autocomplete="username"
                 placeholder="Email, NIM, NIDN, atau Kode Dosen"
                 class="atlas-glass-input">
        </div>
      </div>

      <div class="mb-3">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <label for="password" class="atlas-label mb-0">Kata Sandi</label>
          <button type="button"
                  @click="showHelp = !showHelp"
                  class="border-0 bg-transparent p-0"
                  style="font-size: 0.78rem; font-weight: 500; color: #2F6BFF; cursor: pointer;">
            Lupa kata sandi?
          </button>
        </div>
        <div class="atlas-input-wrap">
          <i class="bi bi-lock atlas-input-icon" aria-hidden="true"></i>
          <input id="password"
                 :type="showPassword ? 'text' : 'password'"
                 name="password"
                 required
                 autocomplete="current-password"
                 placeholder="Masukkan kata sandi"
                 class="atlas-glass-input"
                 style="padding-right: 2.75rem;">
          <button type="button"
                  @click="showPassword = !showPassword"
                  class="atlas-eye-btn"
                  :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                  :title="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
            <i class="bi" :class="showPassword ? 'bi-eye-slash' : 'bi-eye'"></i>
          </button>
        </div>

        <div x-show="showHelp" x-cloak x-transition.opacity.duration.150ms class="atlas-help-panel">
          <div class="d-flex align-items-start gap-2">
            <i class="bi bi-info-circle flex-shrink-0" style="color: #2F6BFF; margin-top: 2px;"></i>
            <span>Untuk reset kata sandi atau pendaftaran akun, silakan hubungi Teaching Assistant FITE atau BAAK Institut Teknologi Del.</span>
          </div>
        </div>
      </div>

      <div class="d-flex align-items-center justify-content-between mb-4">
        <label class="d-inline-flex align-items-center gap-2 mb-0" style="font-size: 0.8125rem; color: #5B6B7F; cursor: pointer;">
          <input type="checkbox"
                 name="remember"
                 value="1"
                 class="form-check-input m-0"
                 style="width: 16px; height: 16px; border-radius: 5px; border-color: rgba(31, 41, 55, 0.22); cursor: pointer;">
          <span>Ingat saya</span>
        </label>
      </div>

      <button type="submit" class="atlas-glass-btn">
        <span>Masuk ke ATLAS</span>
        <i class="bi bi-arrow-right"></i>
      </button>
    </form>
  </section>

  <!-- Pill Identitas Institusi -->
  <div class="atlas-glass-pill">
    <img src="{{ asset('images/logo-del.png') }}"
         alt="Logo Institut Teknologi Del"
         style="width: 18px; height: 18px; object-fit: contain;">
    <span>FITE · Institut Teknologi Del</span>
  </div>
</main>
@endsection
