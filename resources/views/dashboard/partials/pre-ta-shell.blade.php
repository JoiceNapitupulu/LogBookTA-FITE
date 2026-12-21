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

  {{-- Tab Panel 2: Progres TA (4 Tahap Formal Stepper & Catatan Logbook Terakhir) --}}
  <div x-show="activeTab === 'progres'" x-cloak>
    <!-- Horizontal Circle Stepper 4 Tahap Formal Tugas Akhir -->
    @php
      $stepperStages = array_values($formalStages);
      $stepperCount = count($stepperStages);
    @endphp
    <div class="card shadow-sm border-light-subtle bg-white mb-4">
      <div class="card-header bg-white py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <div>
          <h3 class="h6 fw-bold text-dark mb-0">Progres Tahap Tugas Akhir</h3>
          <p class="text-secondary small mb-0">Pantau capaian tahap formal dari Seminar Proposal hingga Sidang Akhir beserta sesi logbook bimbingan terkait.</p>
        </div>
        <div class="d-flex align-items-center gap-2 shrink-0">
          <span class="badge bg-light text-dark border py-1.5 px-2.5" style="font-size: 0.75rem;">
            Status TA: {{ strtoupper(str_replace('_', ' ', $tugasAkhir->status)) }}
          </span>
        </div>
      </div>

      <div class="card-body p-3 p-md-4">
        <div class="ta-stepper" role="list" aria-label="Tahapan Progres Tugas Akhir">
          @foreach ($stepperStages as $index => $stage)
            @php
              $state = $stage['stepper_state'] ?? 'upcoming';
              $prevState = $index > 0 ? ($stepperStages[$index - 1]['stepper_state'] ?? 'upcoming') : null;
              $nextState = $index < $stepperCount - 1 ? ($stepperStages[$index + 1]['stepper_state'] ?? 'upcoming') : null;
              $lineLeftActive = $index > 0 && ($state !== 'upcoming' || $prevState === 'completed');
              $lineRightActive = $index < $stepperCount - 1 && ($state === 'completed' || ($nextState !== null && $nextState !== 'upcoming'));
              $isUpcoming = $state === 'upcoming';
              $logTotal = (int) ($stage['logbook_total'] ?? 0);
              $logApproved = (int) ($stage['logbook_approved'] ?? 0);
            @endphp
            <div class="ta-step {{ $lineLeftActive ? 'line-left-active' : '' }} {{ $lineRightActive ? 'line-right-active' : '' }}" role="listitem">
              <div class="ta-step-node is-{{ $state }}" aria-hidden="true"></div>
              <a href="{{ $stage['url'] }}" class="ta-step-link d-block" title="Buka detail {{ $stage['full_title'] }}">
                <div class="ta-step-title {{ $isUpcoming ? 'is-upcoming' : '' }}">
                  {{ $stage['full_title'] }}
                </div>
                <div class="ta-step-desc {{ $isUpcoming ? 'is-upcoming' : '' }}">
                  {{ $stage['summary'] }}
                </div>
                <div class="small mt-1.5 {{ $isUpcoming ? 'text-muted' : 'text-secondary' }}" style="font-size: 0.72rem;">
                  <span class="fw-semibold">{{ $stage['bab_range_label'] }}</span>
                  <span>·</span>
                  @if ($logTotal > 0)
                    <span>{{ $logApproved }}/{{ $logTotal }} sesi logbook disetujui</span>
                  @else
                    <span>Belum ada logbook</span>
                  @endif
                </div>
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
                  <div class="d-flex flex-wrap gap-1 mt-1">
                    @foreach ($log->bab_progresses ?: [$log->bab_progress] as $babItem)
                      @if (preg_match('/^BAB [1-7]$/', (string) $babItem))
                        <a href="{{ route('logbook.index', ['bab' => $babItem]) }}" class="badge bg-light text-secondary border text-decoration-none">{{ $babItem }}</a>
                      @else
                        <span class="badge bg-light text-secondary border">{{ $babItem }}</span>
                      @endif
                    @endforeach
                  </div>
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
