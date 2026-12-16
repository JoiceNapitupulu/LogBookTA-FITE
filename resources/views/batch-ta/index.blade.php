@extends('layouts.notion')

@section('title', 'Daftar Tugas Akhir (TA)')
@section('breadcrumb', 'Daftar TA')

@push('styles')
<style>
  .ecourse-card {
    border: 1px solid #d1d5db;
    border-radius: 10px;
    background: #ffffff;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
    transition: box-shadow 0.18s ease, border-color 0.18s ease, transform 0.18s ease;
  }

  .ecourse-card:hover {
    border-color: #9ca3af;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
    transform: translateY(-1px);
  }

  .ecourse-banner {
    display: block;
    height: 112px;
    border-top-left-radius: 9px;
    border-top-right-radius: 9px;
    position: relative;
    overflow: hidden;
    background-size: cover;
    background-position: center;
  }

  .ecourse-banner-open {
    background-color: #0d9488;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='360' height='120' viewBox='0 0 360 120'%3E%3Crect width='360' height='120' fill='%230d9488'/%3E%3Cpolygon points='0,0 90,0 45,60' fill='%2314b8a6' fill-opacity='0.55'/%3E%3Cpolygon points='90,0 180,0 135,60' fill='%230f766e' fill-opacity='0.45'/%3E%3Cpolygon points='180,0 270,0 225,60' fill='%232dd4bf' fill-opacity='0.35'/%3E%3Cpolygon points='270,0 360,0 315,60' fill='%230f766e' fill-opacity='0.5'/%3E%3Cpolygon points='45,60 135,60 90,120' fill='%2314b8a6' fill-opacity='0.45'/%3E%3Cpolygon points='135,60 225,60 180,120' fill='%230f766e' fill-opacity='0.35'/%3E%3Cpolygon points='225,60 315,60 270,120' fill='%232dd4bf' fill-opacity='0.3'/%3E%3Cpolygon points='0,120 90,120 45,60' fill='%230f766e' fill-opacity='0.5'/%3E%3Cpolygon points='270,120 360,120 315,60' fill='%2314b8a6' fill-opacity='0.4'/%3E%3C/svg%3E");
  }

  .ecourse-banner-closed {
    background-color: #cbd5e1;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='360' height='120' viewBox='0 0 360 120'%3E%3Crect width='360' height='120' fill='%23cbd5e1'/%3E%3Cpolygon points='0,60 60,0 120,60 60,120' fill='%2394a3b8' fill-opacity='0.35'/%3E%3Cpolygon points='120,60 180,0 240,60 180,120' fill='%23e2e8f0' fill-opacity='0.65'/%3E%3Cpolygon points='240,60 300,0 360,60 300,120' fill='%2394a3b8' fill-opacity='0.3'/%3E%3Cpolygon points='60,0 180,0 120,60' fill='%23f1f5f9' fill-opacity='0.5'/%3E%3Cpolygon points='180,120 300,120 240,60' fill='%2364748b' fill-opacity='0.22'/%3E%3C/svg%3E");
  }

  .ecourse-status-pill {
    position: absolute;
    top: 10px;
    right: 10px;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 9px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(4px);
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.1);
  }

  .ecourse-card-title {
    color: #0f4c81;
    font-size: 0.95rem;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }

  .ecourse-card-title:hover {
    color: #0a355c;
    text-decoration: underline !important;
  }

  .ecourse-kebab-btn {
    width: 30px;
    height: 30px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    color: #475569;
    border: none;
    background: transparent;
    transition: background-color 0.15s ease, color 0.15s ease;
  }

  .ecourse-kebab-btn:hover,
  .ecourse-kebab-btn:focus {
    background-color: #f1f5f9;
    color: #0f172a;
  }
</style>
@endpush

@section('content')
<div class="d-flex flex-column gap-4">

  <!-- Header Halaman Akademik -->
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 pb-3 border-bottom">
    <div>
      <h1 class="h4 fw-bold text-dark mb-1">Daftar Tugas Akhir (TA)</h1>
      <p class="text-secondary small mb-0">
        Pilih ruang periode Tugas Akhir untuk mengelola topik, calon pembimbing, peserta, dan enrollment key.
      </p>
    </div>

    @if (auth()->user()->isKoordinator())
      <div class="d-flex align-items-center gap-2 flex-shrink-0">
        <a href="{{ route('koordinator.batch-ta.create') }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-plus-lg"></i>
          <span>New TA</span>
        </a>
      </div>
    @endif
  </div>

  <!-- Filter Ringkas & Pencarian -->
  <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
    <div class="d-flex flex-wrap align-items-center gap-2">
      <a href="{{ route('koordinator.batch-ta.index', array_filter(['search' => $search])) }}"
         class="btn btn-sm {{ empty($selectedStatus) ? 'btn-dark' : 'btn-outline-secondary' }}">
        Semua ({{ $statusCounts['semua'] }})
      </a>
      <a href="{{ route('koordinator.batch-ta.index', array_filter(['status' => \App\Models\BatchTa::STATUS_BUKA, 'search' => $search])) }}"
         class="btn btn-sm {{ $selectedStatus === \App\Models\BatchTa::STATUS_BUKA ? 'btn-success' : 'btn-outline-secondary' }}">
        Dibuka ({{ $statusCounts[\App\Models\BatchTa::STATUS_BUKA] }})
      </a>
      <a href="{{ route('koordinator.batch-ta.index', array_filter(['status' => \App\Models\BatchTa::STATUS_TUTUP, 'search' => $search])) }}"
         class="btn btn-sm {{ $selectedStatus === \App\Models\BatchTa::STATUS_TUTUP ? 'btn-secondary' : 'btn-outline-secondary' }}">
        Periode Lalu / Ditutup ({{ $statusCounts[\App\Models\BatchTa::STATUS_TUTUP] }})
      </a>
    </div>

    <form method="GET" action="{{ route('koordinator.batch-ta.index') }}" class="d-flex align-items-center gap-2">
      @if ($selectedStatus)
        <input type="hidden" name="status" value="{{ $selectedStatus }}">
      @endif
      <div class="input-group input-group-sm" style="min-width: 240px;">
        <span class="input-group-text bg-white text-secondary">
          <i class="bi bi-search"></i>
        </span>
        <input
          type="text"
          name="search"
          value="{{ $search }}"
          placeholder="Cari nama TA atau enrollment key..."
          class="form-control">
      </div>
      <button type="submit" class="btn btn-sm btn-outline-dark">Cari</button>
    </form>
  </div>

  <!-- Grid Card Bergaya eCourse -->
  @if ($batches->isEmpty())
    <div class="card shadow-sm border-light-subtle">
      <div class="card-body py-5 text-center">
        <div class="mx-auto mb-3 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
          <i class="bi bi-collection fs-4 text-secondary"></i>
        </div>
        <h2 class="h6 fw-bold text-dark mb-1">Belum Ada Ruang Tugas Akhir</h2>
        <p class="text-secondary small mb-3">
          @if ($selectedStatus || $search !== '')
            Tidak ditemukan ruang TA yang sesuai dengan filter atau kata kunci pencarian saat ini.
          @else
            Buat ruang Tugas Akhir baru untuk mulai membuka periode pendaftaran atau mendokumentasikan arsip periode sebelumnya.
          @endif
        </p>
        <div class="d-inline-flex align-items-center gap-2">
          @if ($selectedStatus || $search !== '')
            <a href="{{ route('koordinator.batch-ta.index') }}" class="btn btn-outline-secondary btn-sm">Reset Filter</a>
          @endif
          @if (auth()->user()->isKoordinator())
            <a href="{{ route('koordinator.batch-ta.create') }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
              <i class="bi bi-plus-lg"></i>
              <span>New TA</span>
            </a>
          @endif
        </div>
      </div>
    </div>
  @else
    <div class="row g-3">
      @foreach ($batches as $batch)
        @php
          $canManage = $batch->isManagedBy(auth()->user());
        @endphp
        <div class="col-12 col-md-6 col-xl-4">
          <div class="ecourse-card h-100 d-flex flex-column">
            <!-- Banner Geometris eCourse -->
            <a href="{{ route('koordinator.batch-ta.show', $batch) }}"
               class="ecourse-banner {{ $batch->isBuka() ? 'ecourse-banner-open' : 'ecourse-banner-closed' }}"
               aria-label="Buka {{ $batch->nama }}">
              <span class="ecourse-status-pill {{ $batch->isBuka() ? 'text-success' : 'text-secondary' }}">
                {{ $batch->isBuka() ? 'Dibuka' : 'Ditutup' }}
              </span>
            </a>

            <!-- Konten Ringkas eCourse -->
            <div class="p-3 d-flex flex-column flex-grow-1">
              <a href="{{ route('koordinator.batch-ta.show', $batch) }}"
                 class="ecourse-card-title fw-semibold text-decoration-none mb-1"
                 title="{{ $batch->nama }}">
                {{ $batch->nama }}
              </a>

              <div class="text-secondary small text-truncate">
                TA {{ $batch->tahun_ajaran }} &middot; {{ $batch->creator->name ?? 'Koordinator TA' }}
              </div>

              <div class="mt-auto pt-3 d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0" style="font-size: 12px;">
                  <span class="text-secondary text-truncate">
                    {{ $batch->topik_ta_count ?? 0 }} Topik &middot; {{ $batch->enrollments_count ?? 0 }} Enrolled
                  </span>
                  <span class="text-muted">&middot;</span>
                  @if ($canManage)
                    <span class="text-primary fw-medium flex-shrink-0">Pengelola Anda</span>
                  @else
                    <span class="text-secondary flex-shrink-0">Hanya Lihat</span>
                  @endif
                </div>

                <!-- Menu Aksi Minimalis (Kebab eCourse) -->
                <div class="dropdown flex-shrink-0">
                  <button
                    type="button"
                    class="ecourse-kebab-btn"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                    aria-label="Aksi {{ $batch->nama }}">
                    <i class="bi bi-three-dots-vertical"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end shadow-sm border-light-subtle small">
                    <li>
                      <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('koordinator.batch-ta.show', $batch) }}">
                        <i class="bi {{ $canManage ? 'bi-box-arrow-in-right' : 'bi-eye' }} text-secondary"></i>
                        <span>{{ $canManage ? 'Buka Ruang TA' : 'Lihat Ruang TA' }}</span>
                      </a>
                    </li>
                    @if ($canManage)
                      <li>
                        <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('koordinator.batch-ta.edit', $batch) }}">
                          <i class="bi bi-pencil text-secondary"></i>
                          <span>Edit Ruang TA</span>
                        </a>
                      </li>
                    @endif
                    @if ($batch->isBuka())
                      <li><hr class="dropdown-divider my-1"></li>
                      <li>
                        <button
                          type="button"
                          class="dropdown-item d-flex align-items-center gap-2 js-copy-key"
                          data-copy-key="{{ $batch->enroll_key }}">
                          <i class="bi bi-clipboard text-secondary"></i>
                          <span class="js-copy-label">Salin Key ({{ $batch->enroll_key }})</span>
                        </button>
                      </li>
                    @endif
                  </ul>
                </div>
              </div>
            </div>
          </div>
        </div>
      @endforeach
    </div>

    @if ($batches->hasPages())
      <div class="pt-2">
        {{ $batches->links() }}
      </div>
    @endif
  @endif

</div>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-copy-key').forEach(function (button) {
      button.addEventListener('click', function () {
        const key = button.getAttribute('data-copy-key');
        const label = button.querySelector('.js-copy-label');
        if (!key) return;

        navigator.clipboard?.writeText(key).then(function () {
          if (label) {
            const original = label.textContent;
            label.textContent = 'Key Tersalin';
            setTimeout(function () {
              label.textContent = original;
            }, 1800);
          }
        });
      });
    });
  });
</script>
@endpush
