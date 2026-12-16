@extends('layouts.notion')

@section('title', 'Detail Kelompok TA - ' . $batchTa->nama)
@section('breadcrumb', 'Daftar TA / ' . $batchTa->nama . ' / Detail Kelompok TA')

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
        Anda bukan dosen pembimbing kelompok Tugas Akhir ini, sehingga halaman ini hanya menampilkan progres tahap TA dan riwayat logbook bimbingan tanpa tombol aksi evaluasi pembimbing.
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
        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle text-uppercase">
          {{ str_replace('_', ' ', $tugasAkhir->status) }}
        </span>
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
    <div class="card-body p-3">
      <div class="row g-3">
        @foreach ($formalStages as $stage)
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="border rounded-3 p-3 h-100 d-flex flex-column gap-2 bg-white">
              <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="fw-bold text-dark">{{ $stage->label }}</span>
                <span class="badge {{ $stage->badge_class }}" style="font-size: 11px;">{{ $stage->status_label }}</span>
              </div>
              <span class="text-secondary small">{{ $stage->subtitle }}</span>

              @if ($stage->ujian)
                <div class="mt-auto pt-2 border-top small text-secondary d-flex flex-column gap-1">
                  <div>
                    <span class="text-dark fw-medium">Berkas:</span>
                    {{ ucwords(str_replace('_', ' ', $stage->ujian->status_dokumen ?? '-')) }}
                  </div>
                  <div>
                    <span class="text-dark fw-medium">Persetujuan Dospem:</span>
                    {{ ucwords(str_replace('_', ' ', $stage->ujian->status_persetujuan_pembimbing ?? 'menunggu')) }}
                  </div>
                  @if ($stage->ujian->tanggal_ujian)
                    <div>
                      <span class="text-dark fw-medium">Jadwal:</span>
                      {{ $stage->ujian->tanggal_ujian->translatedFormat('d M Y') }}
                      @if ($stage->ujian->ruangan)
                        &middot; {{ $stage->ujian->ruangan }}
                      @endif
                    </div>
                  @endif
                </div>
              @else
                <div class="mt-auto pt-2 border-top small text-secondary fst-italic">
                  Belum ada pengajuan pada tahap ini.
                </div>
              @endif
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  <!-- Riwayat Logbook Bimbingan -->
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

</div>
@endsection
