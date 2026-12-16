@extends('layouts.notion')

@section('title', 'Daftar Tugas Akhir (TA)')
@section('breadcrumb', 'Daftar TA')

@push('styles')
<style>
  .folder-tile {
    position: relative;
    border-radius: 18px;
    padding: 22px 18px 18px;
    background-color: #f6f7f9;
    border: 1px solid transparent;
    transition: background-color 0.18s ease, border-color 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
    text-align: center;
  }

  .folder-tile:hover {
    background-color: #f1f3f7;
    border-color: #e5e7eb;
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.06);
  }

  .folder-graphic-wrap {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 156px;
    height: 118px;
    margin: 0 auto 12px;
    transition: transform 0.2s ease;
  }

  .folder-tile:hover .folder-graphic-wrap {
    transform: translateY(-2px) scale(1.02);
  }

  .folder-title {
    color: #111827;
    font-size: 0.95rem;
    font-weight: 600;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }

  .folder-title:hover {
    color: #0f4c81;
  }

  .folder-kebab {
    position: absolute;
    top: 10px;
    right: 10px;
    z-index: 2;
  }

  .folder-kebab-btn {
    width: 30px;
    height: 30px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    color: #6b7280;
    border: none;
    background: transparent;
    transition: background-color 0.15s ease, color 0.15s ease;
  }

  .folder-kebab-btn:hover,
  .folder-kebab-btn:focus {
    background-color: rgba(15, 23, 42, 0.06);
    color: #111827;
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
      <div class="d-flex align-items-center gap-2 shrink-0">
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
        <span class="input-group-text">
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

  <!-- Grid Folder 3D -->
  @if ($batches->isEmpty())
    <div class="card">
      <div class="card-body py-5 text-center">
        <div class="mx-auto mb-3 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
          <i class="bi bi-folder2-open fs-4 text-secondary"></i>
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
    <div class="row g-4">
      @foreach ($batches as $batch)
        @php
          $badge = $batch->statusBadge;
          $canManage = $batch->isManagedBy(auth()->user());
        @endphp
        <div class="col-12 col-md-6 col-xl-4">
          <div class="card h-100 shadow-sm border-light-subtle bg-white d-flex flex-column overflow-hidden">
            <!-- Banner Header eCourse -->
            <div class="card-header py-3 px-3 border-bottom d-flex align-items-center justify-content-between gap-2 {{ $batch->isBuka() ? 'bg-success-subtle border-success-subtle' : 'bg-light' }}">
              <div class="d-flex flex-wrap align-items-center gap-1.5">
                <span class="badge bg-white text-dark border fw-semibold">
                  TA {{ $batch->tahun_ajaran }}
                </span>
                <span class="badge bg-white text-secondary border">
                  {{ $batch->tugas_akhir_periode_count ?? 0 }} Kelompok TA
                </span>
                <span class="badge bg-white text-secondary border">
                  {{ $batch->topik_ta_count ?? 0 }} Topik
                </span>
                <span class="badge bg-white text-secondary border">
                  {{ $batch->enrollments_count ?? 0 }} Enrolled
                </span>
              </div>
              <span class="badge {{ $badge['class'] }} d-inline-flex align-items-center gap-1">
                <i class="bi {{ $badge['icon'] }}"></i>
                <span>{{ $badge['label'] }}</span>
              </span>
            </div>

            <div class="card-body p-3 d-flex flex-column gap-3 flex-grow-1">
              <div>
                <h2 class="h5 fw-bold text-dark mb-1">
                  <a href="{{ route('koordinator.batch-ta.show', $batch) }}" class="text-dark text-decoration-none">
                    {{ $batch->nama }}
                  </a>
                </h2>
                <p class="text-secondary small mb-2" style="min-height: 2.5rem;">
                  {{ $batch->deskripsi ? \Illuminate\Support\Str::limit($batch->deskripsi, 115) : 'Ruang pelaksanaan Tugas Akhir FITE Institut Teknologi Del.' }}
                </p>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
                  <span class="text-secondary small text-truncate">
                    Pengelola: <strong class="text-dark">{{ $batch->creator->name ?? 'Koordinator TA' }}</strong>
                  </span>
                  @if ($canManage)
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle shrink-0">Pengelola Anda</span>
                  @else
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle d-inline-flex align-items-center gap-1 shrink-0">
                      <i class="bi bi-eye"></i>
                      <span>Hanya Lihat</span>
                    </span>
                  @endif
                </div>
              </div>

              <!-- Box Enrollment Key atau Status Arsip -->
              @if ($batch->isBuka())
                <div class="p-2.5 rounded bg-light border d-flex align-items-center justify-content-between gap-2 mt-auto">
                  <div class="min-w-0">
                    <span class="d-block text-secondary text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.4px;">
                      Enrollment Key (Terbuka)
                    </span>
                    <code class="fw-bold text-dark fs-6">{{ $batch->enroll_key }}</code>
                  </div>
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 js-copy-key"
                    data-copy-key="{{ $batch->enroll_key }}"
                    title="Salin Enrollment Key">
                    <i class="bi bi-clipboard"></i>
                    <span class="js-copy-label">Copy</span>
                  </button>
                </div>
              @else
                <div class="p-2.5 rounded bg-light border d-flex align-items-center justify-content-between gap-2 mt-auto">
                  <div>
                    <span class="d-block text-secondary text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.4px;">
                      Status Pendaftaran
                    </span>
                    <span class="small fw-semibold text-secondary">Tanpa Enrollment Key (Ditutup)</span>
                  </div>
                  <i class="bi bi-archive text-secondary fs-5"></i>
                </div>
              @endif
            </div>

            <!-- Footer Actions -->
            <div class="card-footer bg-white border-top px-3 py-2.5 d-flex align-items-center justify-content-between gap-2">
              <a href="{{ route('koordinator.batch-ta.show', $batch) }}" class="btn {{ $canManage ? 'btn-dark' : 'btn-outline-dark' }} btn-sm d-inline-flex align-items-center gap-1.5 flex-grow-1 justify-content-center">
                <i class="bi {{ $canManage ? 'bi-box-arrow-in-right' : 'bi-eye' }}"></i>
                <span>{{ $canManage ? 'Buka Ruang TA' : 'Lihat Ruang TA' }}</span>
              </a>
              @if ($canManage)
                <a href="{{ route('koordinator.batch-ta.edit', $batch) }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                  <i class="bi bi-pencil"></i>
                  <span>Edit</span>
                </a>
              @endif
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
