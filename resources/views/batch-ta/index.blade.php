@extends('layouts.app')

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
      <div class="d-flex align-items-center gap-2 flex-shrink-0">
        <a href="{{ route('koordinator.batch-ta.create') }}" class="btn btn-dark btn-sm">
          <i class="bi bi-plus-lg"></i>
          <span>New TA</span>
        </a>
      </div>
    @endif
  </div>

  <!-- Filter Prodi FITE -->
  <div class="d-flex flex-wrap align-items-center gap-2">
    <span class="small text-secondary fw-medium me-1">Program Studi:</span>
    <a href="{{ route('koordinator.batch-ta.index', array_filter(['status' => $selectedStatus, 'search' => $search])) }}"
       class="btn btn-sm {{ empty($selectedProdi) ? 'btn-dark' : 'btn-outline-secondary' }}">
      Semua ({{ $prodiCounts['semua'] ?? 0 }})
    </a>
    @foreach (['S1 Sistem Informasi' => 'SI', 'S1 Informatika' => 'IF', 'S1 Teknik Elektro' => 'TE'] as $prodiName => $shortCode)
      <a href="{{ route('koordinator.batch-ta.index', array_filter(['prodi' => $prodiName, 'status' => $selectedStatus, 'search' => $search])) }}"
         class="btn btn-sm {{ ($selectedProdi ?? '') === $prodiName ? 'btn-dark' : 'btn-outline-secondary' }}"
         title="{{ $prodiName }}">
        {{ $shortCode }} ({{ $prodiCounts[$prodiName] ?? 0 }})
      </a>
    @endforeach
  </div>

  <!-- Filter Ringkas & Pencarian -->
  <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
    <div class="d-flex flex-wrap align-items-center gap-2">
      <a href="{{ route('koordinator.batch-ta.index', array_filter(['prodi' => $selectedProdi, 'search' => $search])) }}"
         class="btn btn-sm {{ empty($selectedStatus) ? 'btn-dark' : 'btn-outline-secondary' }}">
        Semua ({{ $statusCounts['semua'] }})
      </a>
      <a href="{{ route('koordinator.batch-ta.index', array_filter(['prodi' => $selectedProdi, 'status' => \App\Models\BatchTa::STATUS_BUKA, 'search' => $search])) }}"
         class="btn btn-sm {{ $selectedStatus === \App\Models\BatchTa::STATUS_BUKA ? 'btn-success' : 'btn-outline-secondary' }}">
        Dibuka ({{ $statusCounts[\App\Models\BatchTa::STATUS_BUKA] }})
      </a>
      <a href="{{ route('koordinator.batch-ta.index', array_filter(['prodi' => $selectedProdi, 'status' => \App\Models\BatchTa::STATUS_TUTUP, 'search' => $search])) }}"
         class="btn btn-sm {{ $selectedStatus === \App\Models\BatchTa::STATUS_TUTUP ? 'btn-secondary' : 'btn-outline-secondary' }}">
        Periode Lalu / Ditutup ({{ $statusCounts[\App\Models\BatchTa::STATUS_TUTUP] }})
      </a>
    </div>

    <form method="GET" action="{{ route('koordinator.batch-ta.index') }}" class="d-flex align-items-center gap-2">
      @if (! empty($selectedProdi))
        <input type="hidden" name="prodi" value="{{ $selectedProdi }}">
      @endif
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
            <a href="{{ route('koordinator.batch-ta.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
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
          $canManage = $batch->isManagedBy(auth()->user());
          $creatorName = $batch->creator->name ?? 'Koordinator TA';
          $initials = collect(explode(' ', preg_replace('/[^A-Za-z\s]/', '', $creatorName)))
              ->filter()
              ->take(2)
              ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
              ->implode('');
          $initials = $initials !== '' ? $initials : 'TA';
          $gradId = 'fg_' . $batch->id;
        @endphp
        <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
          <div class="folder-tile h-100 d-flex flex-column align-items-center">
            <!-- Kebab Menu Pojok Kanan Atas -->
            <div class="dropdown folder-kebab">
              <button
                type="button"
                class="folder-kebab-btn"
                data-bs-toggle="dropdown"
                aria-expanded="false"
                aria-label="Aksi {{ $batch->nama }}">
                <i class="bi bi-three-dots-vertical"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-sm border-light-subtle small text-start">
                <li>
                  <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('koordinator.batch-ta.show', $batch) }}">
                    <i class="bi {{ $canManage ? 'bi-folder2-open' : 'bi-eye' }} text-secondary"></i>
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

            <!-- Ilustrasi Folder 3D Berlapis -->
            <a href="{{ route('koordinator.batch-ta.show', $batch) }}" class="folder-graphic-wrap text-decoration-none" aria-label="Buka {{ $batch->nama }}">
              @if ($batch->isBuka())
                <svg width="152" height="114" viewBox="0 0 152 114" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <defs>
                    <linearGradient id="{{ $gradId }}_back" x1="14" y1="12" x2="138" y2="104" gradientUnits="userSpaceOnUse">
                      <stop stop-color="#60A5FA"/>
                      <stop offset="1" stop-color="#3B82F6"/>
                    </linearGradient>
                    <linearGradient id="{{ $gradId }}_front" x1="12" y1="36" x2="140" y2="106" gradientUnits="userSpaceOnUse">
                      <stop stop-color="#93C5FD"/>
                      <stop offset="0.35" stop-color="#60A5FA"/>
                      <stop offset="1" stop-color="#3B82F6"/>
                    </linearGradient>
                    <filter id="{{ $gradId }}_shadow" x="4" y="34" width="144" height="78" filterUnits="userSpaceOnUse">
                      <feDropShadow dx="0" dy="6" stdDeviation="5" flood-color="#1D4ED8" flood-opacity="0.18"/>
                    </filter>
                  </defs>
                  <!-- Back Folder Body -->
                  <path d="M14 24C14 17.3726 19.3726 12 26 12H58C62.2 12 66.1 14.1 68.4 17.6L71 21.5C72.2 23.3 74.2 24.4 76.4 24.4H126C132.627 24.4 138 29.7726 138 36.4V92C138 98.6274 132.627 104 126 104H26C19.3726 104 14 98.6274 14 92V24Z" fill="url(#{{ $gradId }}_back)"/>
                  <!-- Paper Cards Peeking Out -->
                  <rect x="26" y="18" width="44" height="52" rx="7" transform="rotate(-7 26 18)" fill="#E0F2FE" stroke="#FFFFFF" stroke-width="2"/>
                  <rect x="54" y="10" width="46" height="54" rx="7" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.5"/>
                  <rect x="63" y="21" width="28" height="4" rx="2" fill="#CBD5E1"/>
                  <rect x="63" y="29" width="22" height="4" rx="2" fill="#E2E8F0"/>
                  <rect x="88" y="16" width="38" height="46" rx="7" transform="rotate(8 88 16)" fill="#FDE68A" stroke="#FFFFFF" stroke-width="2"/>
                  <!-- Front Folder Flap -->
                  <g filter="url(#{{ $gradId }}_shadow)">
                    <path d="M12 46C12 40.4772 16.4772 36 22 36H130C135.523 36 140 40.4772 140 46V93C140 99.6274 134.627 105 128 105H24C17.3726 105 12 99.6274 12 93V46Z" fill="url(#{{ $gradId }}_front)"/>
                  </g>
                  <!-- Subtle Top Highlight -->
                  <path d="M22 36.75H130C134.9 36.75 138.9 40.6 139.2 45.4C138.8 41.2 135 38 130 38H22C17 38 13.2 41.2 12.8 45.4C13.1 40.6 17.1 36.75 22 36.75Z" fill="#FFFFFF" fill-opacity="0.45"/>
                  <!-- Initials Pill Left -->
                  <circle cx="32" cy="85" r="11" fill="#1E3A8A" fill-opacity="0.32"/>
                  <text x="32" y="89" text-anchor="middle" fill="#FFFFFF" font-family="Inter, sans-serif" font-size="9" font-weight="600">{{ $initials }}</text>
                  <!-- Status Pill Right -->
                  <rect x="86" y="75" width="44" height="20" rx="10" fill="#FFFFFF" fill-opacity="0.28"/>
                  <text x="108" y="88" text-anchor="middle" fill="#FFFFFF" font-family="Inter, sans-serif" font-size="9.5" font-weight="600">Dibuka</text>
                </svg>
              @else
                <svg width="152" height="114" viewBox="0 0 152 114" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <defs>
                    <linearGradient id="{{ $gradId }}_back" x1="14" y1="12" x2="138" y2="104" gradientUnits="userSpaceOnUse">
                      <stop stop-color="#475569"/>
                      <stop offset="1" stop-color="#334155"/>
                    </linearGradient>
                    <linearGradient id="{{ $gradId }}_front" x1="12" y1="36" x2="140" y2="106" gradientUnits="userSpaceOnUse">
                      <stop stop-color="#CBD5E1"/>
                      <stop offset="0.4" stop-color="#94A3B8"/>
                      <stop offset="1" stop-color="#475569"/>
                    </linearGradient>
                    <filter id="{{ $gradId }}_shadow" x="4" y="34" width="144" height="78" filterUnits="userSpaceOnUse">
                      <feDropShadow dx="0" dy="6" stdDeviation="5" flood-color="#0F172A" flood-opacity="0.16"/>
                    </filter>
                  </defs>
                  <!-- Back Folder Body -->
                  <path d="M14 24C14 17.3726 19.3726 12 26 12H58C62.2 12 66.1 14.1 68.4 17.6L71 21.5C72.2 23.3 74.2 24.4 76.4 24.4H126C132.627 24.4 138 29.7726 138 36.4V92C138 98.6274 132.627 104 126 104H26C19.3726 104 14 98.6274 14 92V24Z" fill="url(#{{ $gradId }}_back)"/>
                  <!-- Layered White Document Sheets -->
                  <rect x="28" y="13" width="46" height="54" rx="6" transform="rotate(-5 28 13)" fill="#F8FAFC" stroke="#E2E8F0" stroke-width="1.5"/>
                  <rect x="37" y="23" width="24" height="3.5" rx="1.75" transform="rotate(-5 37 23)" fill="#CBD5E1"/>
                  <rect x="38" y="30" width="18" height="3.5" rx="1.75" transform="rotate(-5 38 30)" fill="#E2E8F0"/>
                  <rect x="74" y="12" width="48" height="54" rx="6" transform="rotate(5 74 12)" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.5"/>
                  <rect x="83" y="23" width="26" height="3.5" rx="1.75" transform="rotate(5 83 23)" fill="#CBD5E1"/>
                  <rect x="82" y="30" width="20" height="3.5" rx="1.75" transform="rotate(5 82 30)" fill="#E2E8F0"/>
                  <!-- Front Folder Flap -->
                  <g filter="url(#{{ $gradId }}_shadow)">
                    <path d="M12 46C12 40.4772 16.4772 36 22 36H130C135.523 36 140 40.4772 140 46V93C140 99.6274 134.627 105 128 105H24C17.3726 105 12 99.6274 12 93V46Z" fill="url(#{{ $gradId }}_front)"/>
                  </g>
                  <!-- Subtle Top Highlight -->
                  <path d="M22 36.75H130C134.9 36.75 138.9 40.6 139.2 45.4C138.8 41.2 135 38 130 38H22C17 38 13.2 41.2 12.8 45.4C13.1 40.6 17.1 36.75 22 36.75Z" fill="#FFFFFF" fill-opacity="0.45"/>
                  <!-- Initials Pill Left -->
                  <circle cx="32" cy="85" r="11" fill="#0F172A" fill-opacity="0.32"/>
                  <text x="32" y="89" text-anchor="middle" fill="#FFFFFF" font-family="Inter, sans-serif" font-size="9" font-weight="600">{{ $initials }}</text>
                  <!-- Status Pill Right -->
                  <rect x="86" y="75" width="44" height="20" rx="10" fill="#FFFFFF" fill-opacity="0.24"/>
                  <text x="108" y="88" text-anchor="middle" fill="#FFFFFF" font-family="Inter, sans-serif" font-size="9.5" font-weight="600">Arsip</text>
                </svg>
              @endif
            </a>

            <!-- Judul & Ringkasan Minimalis di Bawah Folder -->
            <a href="{{ route('koordinator.batch-ta.show', $batch) }}"
               class="folder-title text-decoration-none mb-1"
               title="{{ $batch->nama }}">
              {{ $batch->nama }}
            </a>

            <div class="text-secondary" style="font-size: 0.78rem;">
              {{ $batch->topik_ta_count ?? 0 }} Topik &middot; {{ $batch->enrollments_count ?? 0 }} Enrolled
            </div>

            <div class="text-secondary text-truncate w-100 mt-1" style="font-size: 0.74rem;" title="{{ $creatorName }}">
              {{ $creatorName }}
            </div>

            <div class="mt-2 d-flex flex-wrap align-items-center justify-content-center gap-1">
              @if ($batch->prodi)
                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-medium" style="font-size: 0.68rem;">{{ $batch->prodi }}</span>
              @endif
              @if ($canManage)
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-medium" style="font-size: 0.7rem;">Pengelola Anda</span>
              @else
                <span class="badge bg-white text-secondary border fw-normal" style="font-size: 0.7rem;">Hanya Lihat</span>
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
