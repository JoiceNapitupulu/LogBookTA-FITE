{{-- Pre-TA Workspace Shell (F6): Navbar Kelola TA | Progres TA & 4 Card Tahap Formal --}}
<div x-data="{ activeTab: @js($activeWorkspaceTab ?? 'kelola') }" class="d-flex flex-column gap-4">

  {{-- Internal Pre-TA Workspace Navbar --}}
  <div class="card shadow-sm border-light-subtle">
    <div class="card-body py-2.5 px-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
      <ul class="nav nav-pills gap-1.5" role="tablist" aria-label="Navigasi Workspace Pre-TA">
        <li class="nav-item" role="presentation">
          <button
            type="button"
            role="tab"
            :aria-selected="activeTab === 'kelola'"
            @click="activeTab = 'kelola'"
            :class="activeTab === 'kelola' ? 'active bg-dark text-white' : 'text-secondary bg-light'"
            class="nav-link btn-sm py-1.5 px-3 d-inline-flex align-items-center gap-2 fw-semibold border-0"
          >
            <i class="bi bi-grid-1x2"></i>
            <span>Kelola TA</span>
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button
            type="button"
            role="tab"
            :aria-selected="activeTab === 'progres'"
            @click="activeTab = 'progres'"
            :class="activeTab === 'progres' ? 'active bg-dark text-white' : 'text-secondary bg-light'"
            class="nav-link btn-sm py-1.5 px-3 d-inline-flex align-items-center gap-2 fw-semibold border-0"
          >
            <i class="bi bi-list-check"></i>
            <span>Progres TA</span>
          </button>
        </li>
      </ul>

      <div class="d-flex align-items-center gap-2 text-secondary small">
        <i class="bi bi-layers"></i>
        <span>Fase Pre-TA · 4 Tahap Formal</span>
      </div>
    </div>
  </div>

  {{-- Tab Panel 1: Kelola TA (4 Card Tahap Formal) --}}
  <div x-show="activeTab === 'kelola'" x-cloak>
    <div class="card shadow-sm border-light-subtle mb-4">
      <div class="card-header bg-white py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <div>
          <h3 class="h6 fw-bold text-dark mb-0">Kelola Tahap Formal Tugas Akhir</h3>
          <p class="text-secondary small mb-0">
            Pilih salah satu tahap formal untuk melihat status aktual, mengunggah <strong>Proposal Formal</strong> (pada tahap Sempro), dan melanjutkan proses seminar.
          </p>
        </div>
        <a href="{{ route('ujian.index') }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5 shrink-0">
          <i class="bi bi-mortarboard"></i>
          <span>Manajemen Seminar TA</span>
        </a>
      </div>

      <div class="card-body p-3 p-md-4">
        <div class="row g-3 row-cols-1 row-cols-md-2 row-cols-xl-4">
          @foreach ($formalStages as $stage)
            @php
              $badgeClass = match ($stage['status']) {
                  'selesai' => 'bg-success text-white',
                  'proses' => 'bg-primary-subtle text-primary border border-primary-subtle',
                  default => 'bg-light text-secondary border',
              };
              $badgeIcon = match ($stage['status']) {
                  'selesai' => 'bi-check-circle-fill',
                  'proses' => 'bi-clock-history',
                  default => 'bi-circle',
              };
              $cardBorderClass = match ($stage['status']) {
                  'selesai' => 'border-success-subtle bg-success-subtle/10',
                  'proses' => 'border-primary-subtle bg-primary-subtle/10',
                  default => 'border-light-subtle bg-white',
              };
            @endphp
            <div class="col">
              <a href="{{ $stage['url'] }}"
                 class="card h-100 border {{ $cardBorderClass }} shadow-xs text-decoration-none text-reset d-flex flex-column">
                <div class="card-body p-3 d-flex flex-column h-100">
                  <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <span class="badge bg-light text-dark border fw-semibold" style="font-size: 0.7rem;">
                      Tahap {{ $stage['order'] }}
                    </span>
                    <span class="badge {{ $badgeClass }} d-inline-flex align-items-center gap-1" style="font-size: 0.7rem;">
                      <i class="bi {{ $badgeIcon }}"></i>
                      <span>{{ $stage['status_label'] }}</span>
                    </span>
                  </div>

                  <div class="d-flex align-items-center gap-2 mb-2">
                    <div class="rounded bg-light border d-flex align-items-center justify-content-center shrink-0" style="width: 36px; height: 36px;">
                      <i class="bi {{ $stage['icon'] }} fs-5 text-dark"></i>
                    </div>
                    <div class="min-w-0">
                      <h4 class="h6 fw-bold text-dark mb-0">{{ $stage['title'] }}</h4>
                      <p class="text-secondary mb-0 text-truncate" style="font-size: 0.75rem;">{{ $stage['full_title'] }}</p>
                    </div>
                  </div>

                  <p class="small text-secondary mb-3">{{ $stage['summary'] }}</p>

                  <div class="mt-auto pt-2 border-top d-flex align-items-center justify-content-between gap-2">
                    <span class="small text-secondary">{{ $stage['doc_label'] }}</span>
                    <span class="small fw-semibold text-primary d-inline-flex align-items-center gap-1">
                      <span>Detail</span>
                      <i class="bi bi-arrow-right"></i>
                    </span>
                  </div>
                </div>
              </a>
            </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>

  {{-- Tab Panel 2: Progres TA (10 Tahapan Resmi & Catatan Logbook Terakhir) --}}
  <div x-show="activeTab === 'progres'" x-cloak>
    <!-- Stepper Horizontal Pencapaian 10 Tahapan Resmi Tugas Akhir -->
    <div class="card shadow-sm border-light-subtle mb-4">
      <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
          <div>
            <h3 class="h6 fw-bold text-dark mb-0">Tahapan Progres Tugas Akhir (10 Tahap Resmi)</h3>
            <p class="text-secondary small mb-0">Pantau pencapaian 10 tahapan resmi FITE. Klik setiap tahap untuk mengakses logbook atau berkas seminar terkait.</p>
          </div>
          <div class="d-flex align-items-center gap-2">
            <span class="badge bg-light text-dark border py-1.5 px-2.5" style="font-size: 0.75rem;">
              Status TA: {{ strtoupper($tugasAkhir->status) }}
            </span>
          </div>
        </div>

        <!-- Grid 10 Tahap (Responsif: 2 kolom di mobile, 5 kolom di desktop) -->
        <div class="row g-2 text-center row-cols-2 row-cols-sm-3 row-cols-md-5" style="font-size: 0.75rem;">
          @foreach ($taSteps as $st)
            <div class="col">
              <a href="{{ $st['url'] }}"
                 class="d-block h-100 text-decoration-none text-reset transition-all hover-lift"
                 title="Buka {{ $st['name'] }}">
                @if ($st['status'] === 'approved')
                  <div class="p-2.5 rounded-3 border border-success-subtle bg-success-subtle/40 h-100 d-flex flex-column justify-content-between shadow-xs">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                      <span class="text-success fw-bold text-uppercase" style="font-size: 0.65rem;">Tahap {{ $st['order'] }}</span>
                      @if ($st['type'] === 'bab')
                        <i class="bi bi-journal-text text-success" style="font-size: 0.75rem;"></i>
                      @elseif ($st['type'] === 'seminar')
                        <i class="bi bi-mortarboard text-success" style="font-size: 0.75rem;"></i>
                      @else
                        <i class="bi bi-file-earmark-text text-success" style="font-size: 0.75rem;"></i>
                      @endif
                    </div>
                    <p class="fw-bold text-dark my-1 lh-sm text-truncate" style="font-size: 0.8125rem;">{{ $st['name'] }}</p>
                    <div class="mt-2">
                      <span class="badge bg-success text-white py-1 px-2 font-monospace" style="font-size: 0.6875rem;">
                        <i class="bi bi-check-circle-fill me-0.5"></i> {{ $st['label'] }}
                      </span>
                    </div>
                  </div>
                @elseif ($st['status'] === 'revision')
                  <div class="p-2.5 rounded-3 border border-warning-subtle bg-warning-subtle/50 h-100 d-flex flex-column justify-content-between shadow-xs">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                      <span class="text-warning-emphasis fw-bold text-uppercase" style="font-size: 0.65rem;">Tahap {{ $st['order'] }}</span>
                      @if ($st['type'] === 'bab')
                        <i class="bi bi-journal-text text-warning-emphasis" style="font-size: 0.75rem;"></i>
                      @elseif ($st['type'] === 'seminar')
                        <i class="bi bi-mortarboard text-warning-emphasis" style="font-size: 0.75rem;"></i>
                      @else
                        <i class="bi bi-file-earmark-text text-warning-emphasis" style="font-size: 0.75rem;"></i>
                      @endif
                    </div>
                    <p class="fw-bold text-dark my-1 lh-sm text-truncate" style="font-size: 0.8125rem;">{{ $st['name'] }}</p>
                    <div class="mt-2">
                      <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-1 px-2 font-monospace" style="font-size: 0.6875rem;">
                        <i class="bi bi-exclamation-triangle-fill me-0.5"></i> {{ $st['label'] }}
                      </span>
                    </div>
                  </div>
                @elseif ($st['status'] === 'pending')
                  <div class="p-2.5 rounded-3 border border-primary-subtle bg-primary-subtle/40 h-100 d-flex flex-column justify-content-between shadow-xs">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                      <span class="text-primary fw-bold text-uppercase" style="font-size: 0.65rem;">Tahap {{ $st['order'] }}</span>
                      @if ($st['type'] === 'bab')
                        <i class="bi bi-journal-text text-primary" style="font-size: 0.75rem;"></i>
                      @elseif ($st['type'] === 'seminar')
                        <i class="bi bi-mortarboard text-primary" style="font-size: 0.75rem;"></i>
                      @else
                        <i class="bi bi-file-earmark-text text-primary" style="font-size: 0.75rem;"></i>
                      @endif
                    </div>
                    <p class="fw-bold text-dark my-1 lh-sm text-truncate" style="font-size: 0.8125rem;">{{ $st['name'] }}</p>
                    <div class="mt-2">
                      <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-1 px-2 font-monospace" style="font-size: 0.6875rem;">
                        <i class="bi bi-clock-history me-0.5"></i> {{ $st['label'] }}
                      </span>
                    </div>
                  </div>
                @else
                  <div class="p-2.5 rounded-3 border border-light-subtle bg-light text-secondary h-100 d-flex flex-column justify-content-between opacity-85">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                      <span class="text-secondary fw-medium text-uppercase" style="font-size: 0.65rem;">Tahap {{ $st['order'] }}</span>
                      @if ($st['type'] === 'bab')
                        <i class="bi bi-journal-text text-secondary opacity-75" style="font-size: 0.75rem;"></i>
                      @elseif ($st['type'] === 'seminar')
                        <i class="bi bi-mortarboard text-secondary opacity-75" style="font-size: 0.75rem;"></i>
                      @else
                        <i class="bi bi-file-earmark-text text-secondary opacity-75" style="font-size: 0.75rem;"></i>
                      @endif
                    </div>
                    <p class="fw-medium text-secondary my-1 lh-sm text-truncate" style="font-size: 0.8125rem;">{{ $st['name'] }}</p>
                    <div class="mt-2">
                      <span class="badge bg-white text-secondary border py-1 px-2 font-monospace" style="font-size: 0.6875rem;">
                        <i class="bi bi-dash-circle me-0.5"></i> {{ $st['label'] }}
                      </span>
                    </div>
                  </div>
                @endif
              </a>
            </div>
          @endforeach
        </div>
      </div>
    </div>

    <!-- Ringkasan Logbook Terkini -->
    <div class="card shadow-sm border-light-subtle mb-4">
      <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
        <div>
          <h3 class="h6 fw-bold text-dark mb-0">Catatan Logbook Terakhir</h3>
          <p class="text-secondary small mb-0">Aktivitas riset dan catatan pembimbing</p>
        </div>
        <a href="{{ route('logbook.index') }}" class="small fw-semibold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
          <span>Buka Halaman Logbook</span>
          <i class="bi bi-arrow-right"></i>
        </a>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Tanggal / Bab</th>
              <th class="py-2.5 px-3">Aktivitas Pengerjaan</th>
              <th class="py-2.5 px-3">Kendala Teknis</th>
              <th class="py-2.5 px-3">Catatan Dosen</th>
              <th class="py-2.5 px-3">Status</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($logbooks->take(3) as $log)
              <tr>
                <td class="px-3 py-3 text-nowrap">
                  <span class="fw-bold text-dark d-block">{{ $log->tanggal->format('d M Y') }}</span>
                  <span class="badge bg-light text-secondary border mt-0.5">{{ implode(', ', $log->bab_progresses ?: [$log->bab_progress]) }}</span>
                </td>
                <td class="px-3 py-3" style="max-width: 280px;">
                  <p class="fw-medium text-dark mb-0 line-clamp-2">{{ $log->deskripsi_kegiatan }}</p>
                </td>
                <td class="px-3 py-3 text-secondary" style="max-width: 240px;">
                  {{ $log->kendala ?? 'Tidak ada kendala' }}
                </td>
                <td class="px-3 py-3 text-secondary" style="max-width: 240px;">
                  {{ $log->catatan_dosen ?? 'Belum ada catatan' }}
                </td>
                <td class="px-3 py-3 text-nowrap">
                  @if ($log->status_verifikasi === 'disetujui')
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Disetujui</span>
                  @elseif ($log->status_verifikasi === 'revisi')
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Perlu Revisi</span>
                  @else
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Menunggu Evaluasi</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="py-4 text-center text-secondary">
                  Belum ada catatan logbook yang terdata. Klik "Isi Logbook" untuk memulai.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
