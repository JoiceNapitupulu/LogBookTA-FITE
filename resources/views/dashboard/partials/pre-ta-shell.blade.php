{{-- Unified Pre-TA Workspace: Horizontal Circle Stepper 4 Tahap Formal + Logbook Terakhir --}}
@php
  $stepperStages = array_values($formalStages);
  $stepperCount = count($stepperStages);
@endphp

<div class="d-flex flex-column gap-4">

  <!-- Horizontal Circle Stepper 4 Tahap Formal Tugas Akhir -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-header bg-white py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
      <div>
        <h3 class="h6 fw-bold text-dark mb-0">Progres Tahap Tugas Akhir</h3>
        <p class="text-secondary small mb-0">Pantau capaian tahap formal dari Seminar Proposal hingga Sidang Akhir. Klik setiap tahap untuk mengelola pendaftaran, berkas, atau revisi.</p>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2 shrink-0">
        <span class="badge bg-light text-dark border py-1.5 px-2.5" style="font-size: 0.75rem;">
          Status TA: {{ strtoupper(str_replace('_', ' ', $tugasAkhir->status)) }}
        </span>
        <a href="{{ route('ujian.index') }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-clock-history"></i>
          <span>Riwayat Ujian</span>
        </a>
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
            $ctaLabel = $state === 'completed' ? 'Lihat Detail' : 'Kelola Tahap';
          @endphp
          <div class="ta-step {{ $lineLeftActive ? 'line-left-active' : '' }} {{ $lineRightActive ? 'line-right-active' : '' }}" role="listitem">
            <div class="ta-step-node is-{{ $state }}" aria-hidden="true"></div>
            <a href="{{ $stage['url'] }}" class="ta-step-link d-block" title="Buka {{ $stage['full_title'] }}">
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
              <div class="small fw-semibold mt-1.5 d-inline-flex align-items-center gap-1 {{ $isUpcoming ? 'text-secondary' : 'text-primary' }}" style="font-size: 0.72rem;">
                <span>{{ $ctaLabel }}</span>
                <i class="bi bi-arrow-right"></i>
              </div>
            </a>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  <!-- Ringkasan Logbook Terkini -->
  <div class="card shadow-sm border-light-subtle bg-white">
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
