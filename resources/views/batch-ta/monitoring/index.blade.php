@extends('layouts.notion')

@section('title', 'Monitoring Kelompok TA - ' . $batchTa->nama)
@section('breadcrumb', 'Daftar TA / ' . $batchTa->nama . ' / Monitoring Kelompok TA')

@section('content')
@php
  $badge = $batchTa->statusBadge;
@endphp

<div class="d-flex flex-column gap-4">

  <!-- Header Kontekstual Ruang TA -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-body p-3 p-md-4">
      <div class="d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-3">
        <div>
          <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="badge bg-light text-dark border fw-semibold">{{ $batchTa->nama }}</span>
            <span class="badge bg-light text-secondary border">Tahun Ajaran {{ $batchTa->tahun_ajaran }}</span>
            <span class="badge {{ $badge['class'] }} d-inline-flex align-items-center gap-1">
              <i class="bi {{ $badge['icon'] }}"></i>
              <span>{{ $badge['label'] }}</span>
            </span>
          </div>
          <h1 class="h4 fw-bold text-dark mb-1">Monitoring Kelompok Tugas Akhir</h1>
          <p class="text-secondary small mb-0">
            Pantau peserta enrolled, pengajuan Proposal Topik, kelompok bimbingan aktif, serta kesiapan ujian khusus ruang <strong>{{ $batchTa->nama }}</strong>. Kelompok dan dosen pembimbing terbentuk otomatis saat Proposal Topik diterima oleh calon dosen pembimbing.
          </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2 shrink-0">
          <a href="{{ route('koordinator.batch-ta.show', $batchTa) }}"
             class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Ruang TA</span>
          </a>

          <a href="{{ route('koordinator.batch-ta.topik.index', $batchTa) }}"
             class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-lightbulb"></i>
            <span>Kelola Topik &amp; Dospem</span>
          </a>

          <a href="{{ route('koordinator.batch2.index', ['batch_ta_id' => $batchTa->id]) }}"
             class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-arrow-repeat"></i>
            <span>Batch 2</span>
            @if ($gagalBatch1Count > 0)
              <span class="badge bg-danger rounded-pill">{{ $gagalBatch1Count }}</span>
            @endif
          </a>

          <a href="{{ route('ujian.index') }}"
             class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-mortarboard"></i>
            <span>Kelola Jadwal Ujian ({{ $siapJadwalCount }})</span>
          </a>
        </div>
      </div>
    </div>
  </div>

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

  <!-- Callout 1: Mahasiswa Enrolled yang Belum Mengajukan Proposal Topik -->
  @if ($belumEntryMhs->isNotEmpty())
    <div class="alert alert-warning border border-warning-subtle d-flex align-items-start gap-2.5 mb-0" role="alert">
      <i class="bi bi-exclamation-triangle-fill fs-5 shrink-0 mt-0.5"></i>
      <div class="w-100">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
          <strong class="text-dark">Belum Mengajukan Proposal Topik ({{ $belumEntryMhs->count() }} Mahasiswa Enrolled)</strong>
        </div>
        <p class="small text-secondary mb-2">
          Mahasiswa TA berikut sudah melakukan enrollment pada ruang <strong>{{ $batchTa->nama }}</strong>, tetapi belum mengajukan Proposal Topik atau belum tergabung ke kelompok mana pun:
        </p>
        <div class="d-flex flex-wrap gap-1.5">
          @foreach ($belumEntryMhs as $mhs)
            <span class="badge bg-white text-dark border border-warning-subtle fw-normal">
              <span class="fw-semibold">{{ $mhs->user->name ?? '-' }}</span>
              <span class="text-secondary">({{ $mhs->nim }})</span>
            </span>
          @endforeach
        </div>
      </div>
    </div>
  @endif

  <!-- Callout 2: Mahasiswa Enrolled yang Menunggu Keputusan Calon Dosen Pembimbing -->
  @if ($menungguReviewMhs->isNotEmpty())
    <div class="alert alert-info border border-info-subtle d-flex align-items-start gap-2.5 mb-0" role="alert">
      <i class="bi bi-hourglass-split fs-5 shrink-0 mt-0.5"></i>
      <div class="w-100">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
          <strong class="text-dark">Menunggu Keputusan Calon Dosen Pembimbing ({{ $menungguReviewMhs->count() }} Mahasiswa Enrolled)</strong>
        </div>
        <p class="small text-secondary mb-2">
          Mahasiswa berikut sudah mengajukan Proposal Topik di ruang <strong>{{ $batchTa->nama }}</strong> dan sedang menunggu keputusan Accept / Reject dari calon dosen pembimbing:
        </p>
        <div class="d-flex flex-wrap gap-1.5">
          @foreach ($menungguReviewMhs as $mhs)
            <span class="badge bg-white text-dark border border-info-subtle fw-normal">
              <span class="fw-semibold">{{ $mhs->user->name ?? '-' }}</span>
              <span class="text-secondary">({{ $mhs->nim }})</span>
            </span>
          @endforeach
        </div>
      </div>
    </div>
  @endif

  <!-- Tabel Rekapitulasi Kelompok Tugas Akhir Aktif (Scoped ke $batchTa) -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-header bg-white py-3">
      <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
        <div>
          <h2 class="h6 fw-bold text-dark mb-0">Rekapitulasi Kelompok Tugas Akhir Aktif ({{ $batchTa->nama }})</h2>
          <p class="text-secondary small mb-0">Menampilkan kelompok TA, pembimbing resmi, aktivitas logbook, serta tahap ujian di periode ini.</p>
        </div>

        <form method="GET" action="{{ route('koordinator.batch-ta.monitoring.index', $batchTa) }}" class="d-flex flex-wrap align-items-center gap-2">
          <select name="prodi" class="form-select form-select-sm" style="width: auto;">
            <option value="">Semua Prodi</option>
            @foreach (['S1 Informatika', 'S1 Sistem Informasi', 'S1 Teknik Elektro'] as $prodiOpt)
              <option value="{{ $prodiOpt }}" @selected($selectedProdi === $prodiOpt)>{{ $prodiOpt }}</option>
            @endforeach
          </select>

          <select name="status" class="form-select form-select-sm" style="width: auto;">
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

          <div class="input-group input-group-sm" style="width: 230px;">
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
              <th class="py-2.5 px-3">Kelompok Mahasiswa &amp; NIM</th>
              <th class="py-2.5 px-3">Judul Tugas Akhir</th>
              <th class="py-2.5 px-3">Dosen Pembimbing 1</th>
              <th class="py-2.5 px-3">Dosen Pembimbing 2</th>
              <th class="py-2.5 px-3">Logbook</th>
              <th class="py-2.5 px-3">Attempt</th>
              <th class="py-2.5 px-3">Status Tahap</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($tugasAkhirList as $ta)
              @php
                $members = $ta->anggota && $ta->anggota->isNotEmpty()
                    ? $ta->anggota
                    : ($ta->mahasiswa ? collect([$ta->mahasiswa]) : collect());
              @endphp
              <tr>
                <td class="px-3 py-2.5">
                  <div class="d-flex flex-wrap gap-1 mb-1">
                    @foreach ($members as $member)
                      <span class="badge bg-light text-dark border">
                        <span class="fw-semibold">{{ $member->user->name ?? '-' }}</span>
                        <span class="text-secondary">({{ $member->nim }})</span>
                      </span>
                    @endforeach
                  </div>
                  <span class="text-secondary small">{{ $ta->prodi }} · {{ $members->count() }} Mahasiswa</span>
                </td>
                <td class="px-3 py-2.5" style="max-width: 300px;">
                  <p class="fw-medium text-dark mb-0">{{ $ta->judul }}</p>
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <span class="fw-medium text-dark">{{ $ta->pembimbing1->user->name ?? '-' }}</span>
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <span class="text-secondary">{{ $ta->pembimbing2->user->name ?? '-' }}</span>
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $ta->logbooks->count() }} Sesi</span>
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <span class="badge {{ (int) ($ta->attempt ?? 1) === 2 ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-light text-dark border' }}">
                    Batch {{ (int) ($ta->attempt ?? 1) }}
                  </span>
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle text-uppercase">
                    {{ str_replace('_', ' ', $ta->status) }}
                  </span>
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
