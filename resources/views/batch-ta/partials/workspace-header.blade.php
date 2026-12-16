@php
  $badge = $batchTa->statusBadge;
  $activePage = $activePage ?? 'ringkasan';
  $canManage = $batchTa->isManagedBy(auth()->user());
@endphp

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

  .ecourse-section-card {
    border: 1px solid #d1d5db;
    border-radius: 10px;
    background: #ffffff;
    overflow: hidden;
  }

  .ecourse-section-body.is-collapsed {
    display: none;
  }

  .ecourse-section-toggle {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    border: none;
    background-color: #eff6ff;
    color: #0f4c81;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: background-color 0.15s ease, transform 0.2s ease;
  }

  .ecourse-section-toggle:hover {
    background-color: #dbeafe;
  }

  .ecourse-section-toggle.is-collapsed i {
    transform: rotate(-90deg);
  }

  .ecourse-section-toggle i {
    transition: transform 0.2s ease;
    font-size: 0.85rem;
  }
</style>
@endpush
@endonce

<div class="d-flex flex-column gap-2">
  <!-- Baris Atas: Judul Course & Aksi Kanan Atas -->
  <div class="d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-2">
    <div class="flex-grow-1" style="min-width: 0;">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-1 small text-secondary">
        <a href="{{ route('koordinator.batch-ta.index') }}" class="text-decoration-none text-secondary d-inline-flex align-items-center gap-1">
          <i class="bi bi-arrow-left"></i>
          <span>Daftar TA</span>
        </a>
        <span>&middot;</span>
        <span>TA {{ $batchTa->tahun_ajaran }}</span>
        <span class="badge {{ $badge['class'] }} fw-medium" style="font-size: 11px;">
          {{ $badge['label'] }}
        </span>
        @if (! $canManage)
          <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle fw-medium" style="font-size: 11px;">
            Hanya Lihat
          </span>
        @endif
      </div>

      <h1 class="h3 fw-bold text-dark mb-1">{{ $batchTa->nama }}</h1>

      <div class="text-secondary small">
        Pengelola: <strong class="text-dark">{{ $batchTa->creator->name ?? 'Koordinator TA' }}</strong>
        <span class="mx-1">&middot;</span>
        Diperbarui: <span class="text-dark">{{ $batchTa->updated_at?->format('d M Y, H:i') ?? '-' }}</span>
      </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0 pt-md-1">
      @if ($canManage)
        <a href="{{ route('koordinator.batch-ta.edit', $batchTa) }}"
           class="btn {{ $activePage === 'edit' ? 'btn-dark' : 'btn-outline-secondary' }} btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-pencil"></i>
          <span>Edit</span>
        </a>
      @endif
    </div>
  </div>

  <!-- Navigasi Tab Horizontal ala eCourse -->
  <div class="d-flex flex-column flex-xl-row align-items-xl-end justify-content-between gap-2 ecourse-nav-tabs mt-1">
    <nav class="d-flex flex-wrap align-items-center" aria-label="Navigasi Ruang TA">
      <a href="{{ route('koordinator.batch-ta.show', $batchTa) }}"
         class="ecourse-nav-link {{ $activePage === 'ringkasan' ? 'is-active' : '' }}">
        <span>Ringkasan Ruang</span>
      </a>

      <a href="{{ route('koordinator.batch-ta.topik.index', $batchTa) }}"
         class="ecourse-nav-link {{ $activePage === 'topik' ? 'is-active' : '' }}">
        <span>{{ $canManage ? 'Kelola Topik & Dospem' : 'Daftar Topik & Dospem' }}</span>
      </a>

      @php
        $headerDosenId = auth()->user()?->dosenProfile?->id;
        $headerPendingSeleksi = 0;
        if ($headerDosenId) {
            $headerPendingSeleksi = \App\Models\ProposalTa::whereIn('status', ['diajukan', 'tahap1_direview'])
                ->where(function ($q) use ($batchTa) {
                    $q->where('batch_ta_id', $batchTa->id)
                        ->orWhereHas('topik', fn ($tq) => $tq->where('batch_ta_id', $batchTa->id));
                })
                ->whereHas('topik', function ($tq) use ($headerDosenId) {
                    $tq->where('dosen_id', $headerDosenId)
                        ->orWhereHas('dosens', fn ($dq) => $dq->where('dosen_profiles.id', $headerDosenId));
                })
                ->count();
        }
      @endphp
      <a href="{{ route('koordinator.batch-ta.seleksi.index', $batchTa) }}"
         class="ecourse-nav-link {{ $activePage === 'seleksi' ? 'is-active' : '' }}">
        <span>Seleksi Proposal</span>
        @if ($headerPendingSeleksi > 0)
          <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill" style="font-size: 11px;">
            {{ $headerPendingSeleksi }}
          </span>
        @endif
      </a>

      <a href="{{ route('koordinator.batch-ta.monitoring.index', $batchTa) }}"
         class="ecourse-nav-link {{ $activePage === 'monitoring' ? 'is-active' : '' }}">
        <span>Monitoring Kelompok TA</span>
      </a>

      <a href="{{ route('koordinator.batch-ta.ujian.index', $batchTa) }}"
         class="ecourse-nav-link {{ $activePage === 'ujian' ? 'is-active' : '' }}">
        <span>{{ $canManage ? 'Verifikasi Ujian TA' : 'Daftar Ujian TA' }}</span>
      </a>
    </nav>

    @isset($contextActions)
      <div class="d-flex flex-wrap align-items-center gap-2 pb-2 flex-shrink-0">
        {{ $contextActions }}
      </div>
    @endisset
  </div>
</div>
