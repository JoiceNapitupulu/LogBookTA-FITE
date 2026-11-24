@extends('layouts.notion')

@section('title', 'Manajemen Batch Tugas Akhir')
@section('breadcrumb', 'Batch TA')

@section('content')
<div class="d-flex flex-column gap-4">

  <!-- Header Halaman Akademik -->
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 pb-3 border-bottom">
    <div>
      <h1 class="h4 fw-bold text-dark mb-1">Manajemen Batch Tugas Akhir</h1>
      <p class="text-secondary small mb-0">
        Kelola periode course Tugas Akhir FITE, enroll key pendaftaran mahasiswa, status aktif, dan batas kuota dosen pembimbing.
      </p>
    </div>

    <div class="d-flex align-items-center gap-2 shrink-0">
      <a href="{{ route('koordinator.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5">
        <i class="bi bi-arrow-left"></i>
        <span>Panel Koordinator</span>
      </a>
      <a href="{{ route('koordinator.batch-ta.create') }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
        <i class="bi bi-plus-lg"></i>
        <span>New TA</span>
      </a>
    </div>
  </div>

  <!-- Filter Bar Status & Pencarian -->
  <div class="card shadow-sm border-light-subtle">
    <div class="card-body py-3 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('koordinator.batch-ta.index', array_filter(['search' => $search])) }}"
           class="btn btn-sm {{ empty($selectedStatus) ? 'btn-dark' : 'btn-outline-secondary' }}">
          Semua ({{ $statusCounts['semua'] }})
        </a>
        <a href="{{ route('koordinator.batch-ta.index', array_filter(['status' => \App\Models\BatchTa::STATUS_BUKA, 'search' => $search])) }}"
           class="btn btn-sm {{ $selectedStatus === \App\Models\BatchTa::STATUS_BUKA ? 'btn-success' : 'btn-outline-secondary' }}">
          Dibuka ({{ $statusCounts[\App\Models\BatchTa::STATUS_BUKA] }})
        </a>
        <a href="{{ route('koordinator.batch-ta.index', array_filter(['status' => \App\Models\BatchTa::STATUS_DRAFT, 'search' => $search])) }}"
           class="btn btn-sm {{ $selectedStatus === \App\Models\BatchTa::STATUS_DRAFT ? 'btn-warning' : 'btn-outline-secondary' }}">
          Draft ({{ $statusCounts[\App\Models\BatchTa::STATUS_DRAFT] }})
        </a>
        <a href="{{ route('koordinator.batch-ta.index', array_filter(['status' => \App\Models\BatchTa::STATUS_TUTUP, 'search' => $search])) }}"
           class="btn btn-sm {{ $selectedStatus === \App\Models\BatchTa::STATUS_TUTUP ? 'btn-secondary' : 'btn-outline-secondary' }}">
          Ditutup ({{ $statusCounts[\App\Models\BatchTa::STATUS_TUTUP] }})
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
            placeholder="Cari nama batch atau enroll key..."
            class="form-control">
        </div>
        <button type="submit" class="btn btn-sm btn-outline-dark">Cari</button>
      </form>
    </div>
  </div>

  <!-- Grid Daftar Course Batch TA -->
  @if ($batches->isEmpty())
    <div class="card shadow-sm border-light-subtle">
      <div class="card-body py-5 text-center">
        <div class="mx-auto mb-3 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
          <i class="bi bi-collection fs-4 text-secondary"></i>
        </div>
        <h2 class="h6 fw-bold text-dark mb-1">Belum Ada Batch TA</h2>
        <p class="text-secondary small mb-3">
          @if ($selectedStatus || $search !== '')
            Tidak ditemukan batch yang sesuai dengan filter atau kata kunci pencarian saat ini.
          @else
            Buat periode Batch Tugas Akhir pertama untuk mulai mengelola topik, kuota pembimbing, dan pendaftaran mahasiswa.
          @endif
        </p>
        <div class="d-inline-flex align-items-center gap-2">
          @if ($selectedStatus || $search !== '')
            <a href="{{ route('koordinator.batch-ta.index') }}" class="btn btn-outline-secondary btn-sm">Reset Filter</a>
          @endif
          <a href="{{ route('koordinator.batch-ta.create') }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-plus-lg"></i>
            <span>New TA</span>
          </a>
        </div>
      </div>
    </div>
  @else
    <div class="row g-3">
      @foreach ($batches as $batch)
        @php
          $badge = $batch->statusBadge;
        @endphp
        <div class="col-12 col-md-6 col-xl-4">
          <div class="card h-100 shadow-sm border-light-subtle bg-white d-flex flex-column">
            <!-- Header Strip Bergaya Course Card -->
            <div class="card-header bg-light border-bottom py-2.5 px-3 d-flex align-items-center justify-content-between gap-2">
              <span class="badge bg-white text-dark border fw-semibold">
                TA {{ $batch->tahun_ajaran }}
              </span>
              <span class="badge {{ $badge['class'] }} d-inline-flex align-items-center gap-1">
                <i class="bi {{ $badge['icon'] }}"></i>
                <span>{{ $badge['label'] }}</span>
              </span>
            </div>

            <div class="card-body p-3 d-flex flex-column gap-3 flex-grow-1">
              <div>
                <h2 class="h6 fw-bold text-dark mb-1">
                  <a href="{{ route('koordinator.batch-ta.show', $batch) }}" class="text-dark text-decoration-none">
                    {{ $batch->nama }}
                  </a>
                </h2>
                <p class="text-secondary small mb-0" style="min-height: 2.5rem;">
                  {{ $batch->deskripsi ? \Illuminate\Support\Str::limit($batch->deskripsi, 110) : 'Tidak ada deskripsi tambahan untuk periode batch ini.' }}
                </p>
              </div>

              <!-- Box Enroll Key + Tombol Copy -->
              <div class="p-2.5 rounded bg-light border d-flex align-items-center justify-content-between gap-2">
                <div class="min-w-0">
                  <span class="d-block text-secondary text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.4px;">
                    Enroll Key
                  </span>
                  <code class="fw-bold text-dark fs-6">{{ $batch->enroll_key }}</code>
                </div>
                <button
                  type="button"
                  class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 js-copy-key"
                  data-copy-key="{{ $batch->enroll_key }}"
                  title="Salin Enroll Key">
                  <i class="bi bi-clipboard"></i>
                  <span class="js-copy-label">Copy</span>
                </button>
              </div>

              <!-- Metadata Kuota & Pembuat -->
              <div class="d-flex flex-column gap-1 text-secondary small mt-auto">
                <div class="d-flex align-items-center justify-content-between">
                  <span>Maks. Kuota Dospem</span>
                  <strong class="text-dark">{{ $batch->max_kuota_dospem }} Kelompok / Dospem</strong>
                </div>
                <div class="d-flex align-items-center justify-content-between">
                  <span>Dibuat oleh</span>
                  <span class="text-dark text-truncate" style="max-width: 180px;">{{ $batch->creator->name ?? 'Koordinator TA' }}</span>
                </div>
              </div>
            </div>

            <!-- Footer Actions -->
            <div class="card-footer bg-white border-top px-3 py-2.5 d-flex flex-wrap align-items-center justify-content-between gap-2">
              <div class="d-flex align-items-center gap-1.5">
                <a href="{{ route('koordinator.batch-ta.show', $batch) }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1">
                  <i class="bi bi-box-arrow-in-right"></i>
                  <span>Detail</span>
                </a>
                <a href="{{ route('koordinator.batch-ta.edit', $batch) }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                  <i class="bi bi-pencil"></i>
                  <span>Edit</span>
                </a>
              </div>

              <div class="d-flex align-items-center gap-1.5">
                @if ($batch->isBuka())
                  <form method="POST" action="{{ route('koordinator.batch-ta.update-status', $batch) }}" class="m-0">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ \App\Models\BatchTa::STATUS_TUTUP }}">
                    <button type="submit" class="btn btn-outline-secondary btn-sm">
                      Tutup
                    </button>
                  </form>
                @else
                  <form method="POST" action="{{ route('koordinator.batch-ta.update-status', $batch) }}" class="m-0">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ \App\Models\BatchTa::STATUS_BUKA }}">
                    <button type="submit" class="btn btn-outline-success btn-sm">
                      Buka
                    </button>
                  </form>
                @endif

                @if ($batch->isDraft())
                  <form method="POST"
                        action="{{ route('koordinator.batch-ta.destroy', $batch) }}"
                        class="m-0"
                        onsubmit="return confirm('Hapus batch draft ini? Tindakan ini tidak dapat dibatalkan.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus Batch Draft">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                @endif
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
            label.textContent = 'Tersalin';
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
