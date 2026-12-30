@extends('layouts.app')

@section('title', 'Monitoring Kelompok TA - ' . $batchTa->nama)
@section('breadcrumb', 'Daftar TA / ' . $batchTa->nama . ' / Monitoring Kelompok TA')

@section('content')
@php
  $canManage = $batchTa->isManagedBy(auth()->user());
@endphp
<div class="d-flex flex-column gap-4">

  <!-- Header Kontekstual Ruang TA -->
  @component('batch-ta.partials.workspace-header', [
      'batchTa' => $batchTa,
      'activePage' => 'monitoring',
      'heading' => 'Monitoring Kelompok Tugas Akhir',
      'subtitle' => 'Pantau peserta enrolled, pengajuan Proposal Topik, kelompok bimbingan aktif, serta kesiapan ujian khusus ruang <strong>' . e($batchTa->nama) . '</strong>. Kelompok dan dosen pembimbing terbentuk otomatis saat Proposal Topik diterima oleh calon dosen pembimbing.',
  ])
    @slot('contextActions')
      @if ($canManage)
        <a href="{{ route('koordinator.batch2.index', ['batch_ta_id' => $batchTa->id]) }}"
           class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-arrow-repeat"></i>
          <span>Batch 2</span>
          @if ($gagalBatch1Count > 0)
            <span class="badge bg-danger rounded-pill">{{ $gagalBatch1Count }}</span>
          @endif
        </a>
      @endif

      <a href="{{ route('koordinator.batch-ta.ujian.index', $batchTa) }}"
         class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
        <i class="bi bi-file-earmark-check"></i>
        <span>Seminar &amp; Sidang TA ({{ $pendingUjianCount ?? 0 }})</span>
      </a>
    @endslot
  @endcomponent

  <!-- 5 Kartu Metrik Scoped -->
  <div class="row g-3">
    <div class="col-6 col-md-4 col-xl">
      <div class="card shadow-sm border-light-subtle h-100 p-3 bg-white">
        <span class="text-secondary small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Mahasiswa Enrolled
        </span>
        <p class="h4 fw-bold text-dark mb-0">{{ $totalEnrolled }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Peserta terdaftar di ruang ini</span>
      </div>
    </div>

    <div class="col-6 col-md-4 col-xl">
      <div class="card shadow-sm border-light-subtle h-100 p-3 bg-white">
        <span class="text-secondary small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Kelompok TA Aktif
        </span>
        <p class="h4 fw-bold text-dark mb-0">{{ $totalTaAktif }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Bimbingan berjalan di periode ini</span>
      </div>
    </div>

    <div class="col-6 col-md-4 col-xl">
      <div class="card shadow-sm {{ $belumEntryCount > 0 ? 'border-warning-subtle bg-warning-subtle/30' : 'border-light-subtle bg-white' }} h-100 p-3">
        <span class="{{ $belumEntryCount > 0 ? 'text-warning-emphasis' : 'text-secondary' }} small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Belum Ajukan Proposal Topik
        </span>
        <p class="h4 fw-bold {{ $belumEntryCount > 0 ? 'text-warning-emphasis' : 'text-dark' }} mb-0">{{ $belumEntryCount }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Enrolled yang belum entry topik</span>
      </div>
    </div>

    <div class="col-6 col-md-6 col-xl">
      <div class="card shadow-sm {{ $menungguReviewCount > 0 ? 'border-primary-subtle bg-primary-subtle/20' : 'border-light-subtle bg-white' }} h-100 p-3">
        <span class="{{ $menungguReviewCount > 0 ? 'text-primary' : 'text-secondary' }} small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Menunggu Review Dospem
        </span>
        <p class="h4 fw-bold {{ $menungguReviewCount > 0 ? 'text-primary' : 'text-dark' }} mb-0">{{ $menungguReviewCount }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Proposal Topik sedang diseleksi</span>
      </div>
    </div>

    <div class="col-12 col-md-6 col-xl">
      <div class="card shadow-sm border-success-subtle h-100 p-3 bg-white">
        <span class="text-success-emphasis small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Siap Dijadwalkan
        </span>
        <p class="h4 fw-bold text-success mb-0">{{ $siapJadwalCount }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Ujian berkas lengkap &amp; siap jadwal</span>
      </div>
    </div>
  </div>

  <!-- Catatan Mode Arsip jika Ruang Ditutup & Kosong Enrollment -->
  @if (! $batchTa->isBuka() && $totalEnrolled === 0)
    <div class="alert alert-secondary border border-secondary-subtle d-flex align-items-start gap-2.5 mb-0" role="alert">
      <i class="bi bi-archive fs-5 shrink-0 mt-0.5"></i>
      <div class="small">
        <strong class="d-block text-dark">Mode Arsip Periode Lalu ({{ $batchTa->tahun_ajaran }})</strong>
        <span>Ruang TA ini berstatus ditutup tanpa data pendaftaran baru; daftar di bawah menampilkan arsip kelompok Tugas Akhir periode {{ $batchTa->tahun_ajaran }}.</span>
      </div>
    </div>
  @endif

  @php
    $pendingCoSupervisorApprovals = $pendingCoSupervisorApprovals ?? collect();
  @endphp
  @if ($canManage && $pendingCoSupervisorApprovals->isNotEmpty())
    <div class="card shadow-sm border-warning-subtle bg-white">
      <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold text-dark mb-0">Penetapan Usulan Pembimbing 2 ({{ $pendingCoSupervisorApprovals->count() }})</h2>
        <p class="text-secondary small mb-0">Calon Pembimbing 2 telah menyatakan bersedia. Tetapkan atau tolak usulan dari Pembimbing 1.</p>
      </div>
      <div class="list-group list-group-flush">
        @foreach ($pendingCoSupervisorApprovals as $inv)
          <div class="list-group-item px-3 py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="small">
              <p class="fw-semibold text-dark mb-0.5">{{ $inv->tugasAkhir->judul ?? '-' }}</p>
              <span class="text-secondary">
                Diusulkan oleh <strong class="text-dark">{{ $inv->invitedBy?->user?->name ?? '-' }}</strong>
                &rarr; Calon Pembimbing 2: <strong class="text-dark">{{ $inv->invitedDosen?->user?->name ?? '-' }}</strong>
                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle ms-1">Bersedia</span>
              </span>
              @if ($inv->catatan)
                <span class="d-block text-secondary fst-italic mt-0.5">"{{ $inv->catatan }}"</span>
              @endif
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
              <form method="POST" action="{{ route('koordinator.pembimbing-invitations.decide', $inv) }}" class="m-0">
                @csrf
                @method('PATCH')
                <input type="hidden" name="keputusan" value="diterima">
                <button type="submit" class="btn btn-dark btn-sm">Tetapkan</button>
              </form>
              <form method="POST" action="{{ route('koordinator.pembimbing-invitations.decide', $inv) }}" class="m-0">
                @csrf
                @method('PATCH')
                <input type="hidden" name="keputusan" value="ditolak">
                <button type="submit" class="btn btn-outline-danger btn-sm">Tolak</button>
              </form>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  @endif

  <!-- Tabel Rekapitulasi Kelompok Tugas Akhir Aktif (Scoped ke $batchTa) -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-header bg-white py-3">
      <div class="d-flex flex-column gap-3">
        <div>
          <h2 class="h6 fw-bold text-dark mb-0">Rekapitulasi Kelompok Tugas Akhir Aktif ({{ $batchTa->nama }})</h2>
        </div>

        <form method="GET" action="{{ route('koordinator.batch-ta.monitoring.index', $batchTa) }}" class="d-flex flex-wrap align-items-center gap-2">
          <select name="prodi" class="form-select form-select-sm pe-4" style="width: auto; min-width: 150px;">
            <option value="">Semua Prodi</option>
            @foreach (['S1 Informatika', 'S1 Sistem Informasi', 'S1 Teknik Elektro'] as $prodiOpt)
              <option value="{{ $prodiOpt }}" @selected($selectedProdi === $prodiOpt)>{{ $prodiOpt }}</option>
            @endforeach
          </select>

          <select name="status" class="form-select form-select-sm pe-4" style="width: auto; min-width: 190px;">
            <option value="">Semua Status / Tahap</option>
            @foreach ([
                'proposal' => 'Proposal',
                'pengerjaan' => 'Pengerjaan',
                'sempro' => 'Sempro',
                'seminar_ta' => 'Seminar TA',
                'sidang_akhir' => 'Sidang Akhir',
                'selesai' => 'Selesai',
                'revisi' => 'Revisi',
            ] as $statusVal => $statusLabel)
              <option value="{{ $statusVal }}" @selected($selectedStatus === $statusVal)>{{ $statusLabel }}</option>
            @endforeach
          </select>

          <div class="input-group input-group-sm" style="width: 260px; max-width: 100%;">
            <span class="input-group-text bg-white text-secondary">
              <i class="bi bi-search"></i>
            </span>
            <input type="text"
                   name="search"
                   value="{{ $search }}"
                   class="form-control"
                   placeholder="Cari judul, mahasiswa, dosen...">
          </div>

          <button type="submit" class="btn btn-sm btn-outline-dark">Filter</button>

          @if ($selectedProdi !== '' || $selectedStatus !== '' || $search !== '')
            <a href="{{ route('koordinator.batch-ta.monitoring.index', $batchTa) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
          @endif
        </form>
      </div>
    </div>

    @if ($tugasAkhirList->isEmpty())
      <div class="card-body py-5 text-center">
        <div class="mx-auto mb-3 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
          <i class="bi bi-people fs-4 text-secondary"></i>
        </div>
        <h3 class="h6 fw-bold text-dark mb-1">Belum Ada Kelompok TA Ditemukan</h3>
        <p class="text-secondary small mb-0">
          @if ($selectedProdi !== '' || $selectedStatus !== '' || $search !== '')
            Tidak ada kelompok TA yang sesuai dengan filter atau kata kunci pencarian pada ruang ini.
          @else
            Kelompok bimbingan resmi pada ruang {{ $batchTa->nama }} akan muncul otomatis setelah calon dosen pembimbing menyetujui Proposal Topik mahasiswa.
          @endif
        </p>
      </div>
    @else
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Mahasiswa</th>
              <th class="py-2.5 px-3">Judul Tugas Akhir</th>
              <th class="py-2.5 px-3">Dosen Pembimbing</th>
              <th class="py-2.5 px-3">Status</th>
              <th class="py-2.5 px-3 text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($tugasAkhirList as $ta)
              @php
                $members = ($ta->anggota && $ta->anggota->isNotEmpty()
                    ? $ta->anggota
                    : ($ta->mahasiswa ? collect([$ta->mahasiswa]) : collect()))->values();
                $supervisors = collect([
                    $ta->pembimbing1?->user?->name,
                    $ta->pembimbing2?->user?->name,
                ])->filter()->values();
                $statusDisplay = match ($ta->status) {
                    'selesai' => ['label' => 'Selesai', 'class' => 'bg-success-subtle text-success border border-success-subtle'],
                    'sidang_akhir' => ['label' => 'Sidang Akhir', 'class' => 'bg-primary-subtle text-primary border border-primary-subtle'],
                    'seminar_ta' => ['label' => 'Seminar TA', 'class' => 'bg-info-subtle text-info-emphasis border border-info-subtle'],
                    'sempro' => ['label' => 'Sempro', 'class' => 'bg-info-subtle text-info-emphasis border border-info-subtle'],
                    'revisi' => ['label' => 'Revisi', 'class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
                    'pengerjaan' => ['label' => 'Pengerjaan', 'class' => 'bg-light text-dark border'],
                    default => ['label' => ucwords(str_replace('_', ' ', $ta->status)), 'class' => 'bg-light text-secondary border'],
                };
              @endphp
              <tr>
                <td class="px-3 py-2.5 text-nowrap">
                  <div class="d-flex flex-column gap-1">
                    @foreach ($members as $member)
                      <div>
                        <span class="font-monospace text-secondary me-1">{{ $member->nim }}</span>
                        <span class="text-dark fw-medium">{{ $member->user->name ?? '-' }}</span>
                      </div>
                    @endforeach
                  </div>
                </td>

                <td class="px-3 py-2.5" style="min-width: 260px; max-width: 380px;">
                  <a href="{{ route('koordinator.batch-ta.monitoring.show', ['batchTa' => $batchTa->id, 'tugasAkhir' => $ta->id]) }}"
                     class="fw-semibold text-decoration-none d-block"
                     style="color: #0f4c81;">
                    {{ $ta->judul }}
                  </a>
                </td>

                <td class="px-3 py-2.5 text-nowrap">
                  <div class="d-flex flex-column gap-1">
                    @forelse ($supervisors as $supervisor)
                      <span class="text-dark fw-medium">{{ $supervisor }}</span>
                    @empty
                      <span class="text-secondary">-</span>
                    @endforelse
                  </div>
                </td>

                <td class="px-3 py-2.5 text-nowrap">
                  <span class="badge {{ $statusDisplay['class'] }} fw-medium">
                    {{ $statusDisplay['label'] }}
                  </span>
                </td>
                <td class="px-3 py-2.5 text-end text-nowrap">
                  <a href="{{ route('koordinator.batch-ta.monitoring.show', ['batchTa' => $batchTa->id, 'tugasAkhir' => $ta->id]) }}"
                     class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center justify-content-center"
                     style="width: 30px; height: 30px; padding: 0;"
                     title="View Detail"
                     aria-label="View Detail">
                    <i class="bi bi-eye"></i>
                  </a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      @if ($tugasAkhirList->hasPages())
        <div class="card-footer bg-white py-2.5 px-3 border-top">
          {{ $tugasAkhirList->links() }}
        </div>
      @endif
    @endif
  </div>

</div>
@endsection
