@php
  $studentUser = auth()->user();
  $hasActiveTa = $studentUser && $studentUser->isMahasiswa() && $studentUser->tugasAkhir() !== null;
  $courseBatch = $batchTa ?? null;

  if (! $courseBatch && $studentUser && $studentUser->isMahasiswa()) {
      $courseBatch = $studentUser->tugasAkhir()?->batchTa
          ?? $studentUser->mahasiswaProfile
              ?->batchTa()
              ->with('creator')
              ->latest('batch_enrollments.id')
              ->first();
  }

  $activeStudentTab = $activeStudentTab ?? (
      request()->routeIs('dashboard', 'workspace', 'pre-ta.*', 'batch.enroll.form') ? 'ringkasan' : (
          request()->routeIs('topik.*') ? 'topik' : (
              request()->routeIs('logbook.*') ? 'logbook' : (
                  request()->routeIs('bimbingan.*') ? 'bimbingan' : (
                      request()->routeIs('ujian.*') ? 'ujian' : (
                      request()->routeIs('tugas-akhir.perubahan.*') ? 'perubahan' : 'ringkasan'
                  )
                  )
              )
          )
      )
  );
@endphp

@if ($courseBatch)
  @once
  @push('styles')
  <style>
    .ecourse-nav-tabs {
      border-bottom: 1px solid #e2e8f0;
      gap: 4px;
    }

    .ecourse-nav-link {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 10px 14px;
      font-size: 0.875rem;
      font-weight: 500;
      color: #0f4c81;
      text-decoration: none;
      border-bottom: 3px solid transparent;
      white-space: nowrap;
      transition: color 0.15s ease, background-color 0.15s ease, border-color 0.15s ease;
      border-top-left-radius: 6px;
      border-top-right-radius: 6px;
    }

    .ecourse-nav-link:hover {
      color: #0a355c;
      background-color: #f8fafc;
    }

    .ecourse-nav-link.is-active {
      color: #0f172a;
      font-weight: 600;
      border-bottom-color: #0f4c81;
      background-color: transparent;
    }
  </style>
  @endpush
  @endonce

  <div class="d-flex flex-column gap-3 mb-2">
    <div class="d-flex flex-wrap align-items-center gap-2 small text-secondary">
      <span>TA {{ $courseBatch->tahun_ajaran }}</span>
      @if ($courseBatch->prodi)
        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-medium" style="font-size: 11px;">
          {{ $courseBatch->prodi }}
        </span>
      @endif
      @if ($courseBatch->isBuka())
        <span class="badge bg-success-subtle text-success border border-success-subtle fw-medium" style="font-size: 11px;">Dibuka</span>
      @else
        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle fw-medium" style="font-size: 11px;">Ditutup</span>
      @endif
    </div>

    <h1 class="h3 fw-bold text-dark mb-0">{{ $courseBatch->nama }}</h1>

    <!-- Navigasi Tab Horizontal di dalam Ruang TA Mahasiswa -->
    <div class="d-flex flex-column flex-xl-row align-items-xl-end justify-content-between gap-2 ecourse-nav-tabs mt-1">
      <nav class="d-flex flex-wrap align-items-center" aria-label="Menu Ruang TA Mahasiswa">
        <a href="{{ $hasActiveTa ? route('dashboard') : route('batch.enroll.form', $courseBatch) }}"
           class="ecourse-nav-link {{ $activeStudentTab === 'ringkasan' ? 'is-active' : '' }}">
          <span>Ringkasan Ruang</span>
        </a>

        <a href="{{ route('topik.index') }}"
           class="ecourse-nav-link {{ $activeStudentTab === 'topik' ? 'is-active' : '' }}">
          <span>Topik &amp; Proposal Topik</span>
        </a>

        <a href="{{ route('logbook.index') }}"
           class="ecourse-nav-link {{ $activeStudentTab === 'logbook' ? 'is-active' : '' }}">
          <span>Logbook Bimbingan</span>
        </a>

        <a href="{{ route('bimbingan.index') }}"
           class="ecourse-nav-link {{ $activeStudentTab === 'bimbingan' ? 'is-active' : '' }}">
          <span>Janji Bimbingan</span>
        </a>

        <a href="{{ route('ujian.index') }}"
           class="ecourse-nav-link {{ $activeStudentTab === 'ujian' ? 'is-active' : '' }}">
          <span>Seminar &amp; Ujian TA</span>
        </a>

        @if ($hasActiveTa)
          <a href="{{ route('tugas-akhir.perubahan.index') }}"
             class="ecourse-nav-link {{ $activeStudentTab === 'perubahan' ? 'is-active' : '' }}">
            <span>Ganti Judul</span>
          </a>
        @endif
      </nav>
    </div>
  </div>
@endif
