@extends('layouts.notion')

@section('title', 'Detail Kelompok TA - ' . $batchTa->nama)
@section('breadcrumb', 'Daftar TA / ' . $batchTa->nama . ' / Detail Kelompok TA')

@push('styles')
<style>
  .ta-stepper {
    display: flex;
    align-items: flex-start;
    width: 100%;
    padding: 12px 0 4px;
  }

  .ta-step {
    flex: 1 1 0;
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 0 12px;
  }

  .ta-step::before,
  .ta-step::after {
    content: '';
    position: absolute;
    top: 13px;
    height: 2px;
    background-color: #e5e7eb;
    z-index: 1;
  }

  .ta-step::before {
    left: 0;
    right: 50%;
  }

  .ta-step::after {
    left: 50%;
    right: 0;
  }

  .ta-step:first-child::before,
  .ta-step:last-child::after {
    display: none;
  }

  .ta-step.line-left-active::before,
  .ta-step.line-right-active::after {
    background-color: #4f46e5;
  }

  .ta-step-node {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 12px;
    background-color: #ffffff;
  }

  .ta-step-node::after {
    content: '';
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: block;
  }

  .ta-step-node.is-completed {
    background-color: #4f46e5;
    border: 2px solid #4f46e5;
  }

  .ta-step-node.is-completed::after {
    background-color: #ffffff;
  }

  .ta-step-node.is-active {
    background-color: #ffffff;
    border: 2px solid #4f46e5;
    box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.16);
  }

  .ta-step-node.is-active::after {
    background-color: #4f46e5;
  }

  .ta-step-node.is-failed {
    background-color: #ffffff;
    border: 2px solid #dc2626;
    box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.14);
  }

  .ta-step-node.is-failed::after {
    background-color: #dc2626;
  }

  .ta-step-node.is-upcoming {
    background-color: #ffffff;
    border: 1.5px solid #e2e8f0;
  }

  .ta-step-node.is-upcoming::after {
    background-color: #cbd5e1;
  }

  .ta-step-title {
    font-size: 0.9rem;
    font-weight: 600;
    color: #111827;
    margin-bottom: 4px;
    line-height: 1.3;
  }

  .ta-step-title.is-upcoming {
    color: #9ca3af;
  }

  .ta-step-desc {
    font-size: 0.78rem;
    color: #6b7280;
    line-height: 1.45;
    max-width: 210px;
  }

  .ta-step-desc.is-upcoming {
    color: #9ca3af;
  }

  @media (max-width: 767.98px) {
    .ta-stepper {
      flex-direction: column;
      gap: 0;
    }

    .ta-step {
      flex-direction: row;
      align-items: flex-start;
      text-align: left;
      width: 100%;
      padding: 0 0 22px 0;
      gap: 14px;
    }

    .ta-step:last-child {
      padding-bottom: 0;
    }

    .ta-step::before,
    .ta-step::after {
      left: 13px;
      right: auto;
      width: 2px;
      height: auto;
    }

    .ta-step::before {
      top: 0;
      bottom: calc(100% - 14px);
    }

    .ta-step::after {
      top: 14px;
      bottom: 0;
    }

    .ta-step-node {
      margin-bottom: 0;
      flex-shrink: 0;
    }

    .ta-step-desc {
      max-width: none;
    }
  }
</style>
@endpush

@section('content')
<div class="d-flex flex-column gap-4">

  <!-- Header Ruang TA -->
  @include('batch-ta.partials.workspace-header', [
      'batchTa' => $batchTa,
      'activePage' => 'monitoring',
      'heading' => 'Detail Progres & Logbook Kelompok TA',
      'subtitle' => 'Tinjau capaian tahap formal dan riwayat logbook bimbingan kelompok pada ruang <strong>' . e($batchTa->nama) . '</strong>.',
  ])

  <!-- Baris Navigasi Kembali & Status Akses Pembimbing -->
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
    <a href="{{ route('koordinator.batch-ta.monitoring.index', $batchTa) }}"
       class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5 align-self-start">
      <i class="bi bi-arrow-left"></i>
      <span>Kembali ke Monitoring Kelompok TA</span>
    </a>

    <div class="d-flex flex-wrap align-items-center gap-2">
      @if ($isPembimbingKelompok)
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1.5 d-inline-flex align-items-center gap-1">
          <i class="bi bi-person-check-fill"></i>
          <span>Bimbingan Anda</span>
        </span>
        <a href="{{ route('logbook.index') }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-journal-check"></i>
          <span>Evaluasi di Logbook Bimbingan</span>
        </a>
        <a href="{{ route('ujian.index') }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-mortarboard"></i>
          <span>Kelola Form Siap Maju</span>
        </a>
      @else
        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1.5 d-inline-flex align-items-center gap-1">
          <i class="bi bi-eye"></i>
          <span>Hanya Lihat (Bukan Bimbingan Anda)</span>
        </span>
      @endif
    </div>
  </div>

  @if (! $isPembimbingKelompok)
    <div class="alert alert-light border border-secondary-subtle d-flex align-items-start gap-2.5 mb-0 py-2.5 px-3" role="alert">
      <i class="bi bi-eye text-secondary fs-6 flex-shrink-0 mt-0.5"></i>
      <div class="small text-secondary">
        <strong class="text-dark">Mode Hanya Lihat (View-Only):</strong>
        Anda bukan dosen pembimbing kelompok Tugas Akhir ini, sehingga hanya dapat melihat tahapan progres TA kelompok ini.
      </div>
    </div>
  @endif

  <!-- Identitas Kelompok & Tim Pembimbing -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-body p-3 p-md-4">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        <span class="badge bg-light text-dark border">{{ $tugasAkhir->prodi }}</span>
        <span class="badge bg-light text-dark border">TA {{ $tugasAkhir->tahun_ajaran }}</span>
        <span class="badge {{ (int) ($tugasAkhir->attempt ?? 1) === 2 ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-light text-dark border' }}">
          Batch {{ (int) ($tugasAkhir->attempt ?? 1) }}
        </span>
        @if ($tugasAkhir->status === 'selesai')
          <span class="badge bg-success-subtle text-success border border-success-subtle">
            Selesai
          </span>
        @else
          <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle text-uppercase">
            {{ str_replace('_', ' ', $tugasAkhir->status) }}
          </span>
        @endif
      </div>

      <h2 class="h5 fw-bold text-dark mb-3">{{ $tugasAkhir->judul }}</h2>

      <div class="row g-3 pt-3 border-top">
        <div class="col-12 col-lg-6">
          <span class="text-secondary text-uppercase fw-semibold d-block mb-1.5" style="font-size: 11px; letter-spacing: 0.4px;">
            Anggota Kelompok ({{ $members->count() }} Mahasiswa)
          </span>
          <div class="d-flex flex-wrap gap-1.5">
            @foreach ($members as $member)
              <span class="badge bg-light text-dark border fw-normal py-1.5 px-2">
                <span class="fw-semibold">{{ $member->user->name ?? '-' }}</span>
                <span class="text-secondary">({{ $member->nim }})</span>
              </span>
            @endforeach
          </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
          <span class="text-secondary text-uppercase fw-semibold d-block mb-1" style="font-size: 11px; letter-spacing: 0.4px;">
            Dosen Pembimbing 1
          </span>
          <p class="fw-semibold text-dark small mb-0">{{ $tugasAkhir->pembimbing1->user->name ?? '-' }}</p>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
          <span class="text-secondary text-uppercase fw-semibold d-block mb-1" style="font-size: 11px; letter-spacing: 0.4px;">
            Dosen Pembimbing 2
          </span>
          <p class="fw-semibold text-dark small mb-0">{{ $tugasAkhir->pembimbing2->user->name ?? '-' }}</p>
        </div>
      </div>
    </div>
  </div>

  <!-- Progres 4 Tahap Formal TA -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-header bg-white py-3">
      <h3 class="h6 fw-bold text-dark mb-0">Progres Tahap Tugas Akhir</h3>
      <p class="text-secondary small mb-0">Status pelaksanaan tahap formal dari Seminar Proposal hingga Sidang Akhir.</p>
    </div>
    <div class="card-body p-3 p-md-4">
      <div class="ta-stepper" role="list" aria-label="Tahapan Progres Tugas Akhir">
        @foreach ($formalStages as $index => $stage)
          @php
            $prevState = $index > 0 ? $formalStages[$index - 1]->state : null;
            $nextState = $index < $formalStages->count() - 1 ? $formalStages[$index + 1]->state : null;
            $lineLeftActive = $index > 0 && ($stage->state !== 'upcoming' || $prevState === 'completed');
            $lineRightActive = $index < $formalStages->count() - 1 && ($stage->state === 'completed' || ($nextState !== null && $nextState !== 'upcoming'));
            $isUpcoming = $stage->state === 'upcoming';
          @endphp
          <div class="ta-step {{ $lineLeftActive ? 'line-left-active' : '' }} {{ $lineRightActive ? 'line-right-active' : '' }}" role="listitem">
            <div class="ta-step-node is-{{ $stage->state }}" aria-hidden="true"></div>
            <div class="ta-step-content">
              <div class="ta-step-title {{ $isUpcoming ? 'is-upcoming' : '' }}">
                {{ $stage->label }}
              </div>
              <div class="ta-step-desc {{ $isUpcoming ? 'is-upcoming' : '' }}">
                {{ $stage->detail_text }}
              </div>
              @if ($isPembimbingKelompok && $stage->ujian)
                <div class="small text-secondary mt-1" style="font-size: 0.72rem;">
                  Persetujuan Dospem: {{ ucwords(str_replace('_', ' ', $stage->ujian->status_persetujuan_pembimbing ?? 'menunggu')) }}
                </div>
              @endif
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  @if ($isPembimbingKelompok)
  <!-- Riwayat Logbook Bimbingan (Khusus Dosen Pembimbing Kelompok) -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-header bg-white py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
      <div>
        <h3 class="h6 fw-bold text-dark mb-0">Riwayat Logbook Bimbingan</h3>
        <p class="text-secondary small mb-0">Catatan aktivitas bimbingan dan evaluasi pembimbing kelompok ini.</p>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-1.5 flex-shrink-0">
        <span class="badge bg-light text-dark border">{{ $logbookStats['total'] }} Total Sesi</span>
        <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $logbookStats['disetujui'] }} Disetujui</span>
        @if ($logbookStats['menunggu'] > 0)
          <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">{{ $logbookStats['menunggu'] }} Menunggu</span>
        @endif
        @if ($logbookStats['revisi'] > 0)
          <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ $logbookStats['revisi'] }} Revisi</span>
        @endif
      </div>
    </div>

    @if ($tugasAkhir->logbooks->isEmpty())
      <div class="card-body py-5 text-center">
        <div class="mx-auto mb-2 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
          <i class="bi bi-journal-text text-secondary fs-5"></i>
        </div>
        <p class="fw-semibold text-dark small mb-1">Belum ada catatan logbook bimbingan</p>
        <p class="text-secondary small mb-0">Logbook yang diisi mahasiswa akan tampil otomatis di sini.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Tanggal</th>
              <th class="py-2.5 px-3">Bab / Progres</th>
              <th class="py-2.5 px-3">Kegiatan &amp; Kendala</th>
              <th class="py-2.5 px-3">Status</th>
              <th class="py-2.5 px-3">Catatan Pembimbing</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($tugasAkhir->logbooks as $log)
              @php
                $babList = is_array($log->bab_progresses) && count($log->bab_progresses) > 0
                    ? $log->bab_progresses
                    : ($log->bab_progress ? [$log->bab_progress] : []);

                $statusBadge = match ($log->status_verifikasi) {
                    'disetujui' => ['label' => 'Disetujui', 'class' => 'bg-success-subtle text-success border border-success-subtle'],
                    'revisi' => ['label' => 'Perlu Revisi', 'class' => 'bg-danger-subtle text-danger border border-danger-subtle'],
                    default => ['label' => 'Menunggu', 'class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
                };
              @endphp
              <tr>
                <td class="px-3 py-2.5 text-nowrap text-dark fw-medium">
                  {{ $log->tanggal ? $log->tanggal->translatedFormat('d M Y') : '-' }}
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  @forelse ($babList as $bab)
                    <span class="badge bg-light text-dark border fw-normal">{{ $bab }}</span>
                  @empty
                    <span class="text-secondary">-</span>
                  @endforelse
                </td>
                <td class="px-3 py-2.5" style="min-width: 240px; max-width: 380px;">
                  <p class="text-dark mb-0">{{ $log->deskripsi_kegiatan }}</p>
                  @if ($log->kendala)
                    <span class="text-secondary small d-block mt-1">Kendala: {{ $log->kendala }}</span>
                  @endif
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <span class="badge {{ $statusBadge['class'] }}">{{ $statusBadge['label'] }}</span>
                </td>
                <td class="px-3 py-2.5" style="min-width: 180px; max-width: 280px;">
                  @if ($log->catatan_dosen)
                    <p class="text-dark mb-0">{{ $log->catatan_dosen }}</p>
                    @if ($log->verifiedBy?->user)
                      <span class="text-secondary small d-block">{{ $log->verifiedBy->user->name }}</span>
                    @endif
                  @else
                    <span class="text-secondary fst-italic">Belum ada catatan</span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
  @endif

</div>
@endsection
