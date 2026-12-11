@extends('layouts.notion')

@section('title', 'Monitoring Kelompok TA')
@section('breadcrumb', 'Monitoring Kelompok TA')

@section('content')
<div class="d-flex flex-column gap-3">

  <!-- Header Halaman Akademik -->
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 pb-3 border-bottom">
    <div>
      <h1 class="h4 fw-bold text-dark mb-1">Monitoring Kelompok Tugas Akhir FITE</h1>
      <p class="text-secondary small mb-0">Kelompok dan Dosen Pembimbing terbentuk otomatis saat Proposal Topik diterima oleh dosen pemilik topik.</p>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2 shrink-0">
      <a href="{{ route('koordinator.batch-ta.index') }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5">
        <i class="bi bi-collection"></i>
        <span>Daftar TA</span>
      </a>
      <a href="{{ route('koordinator.batch2.index') }}" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1.5">
        <i class="bi bi-arrow-repeat"></i>
        <span>Batch 2</span>
      </a>
      <a href="{{ route('koordinator.batch-ta.create') }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
        <i class="bi bi-plus-lg"></i>
        <span>New TA</span>
      </a>
      <a href="{{ route('ujian.index') }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5">
        <i class="bi bi-mortarboard"></i>
        <span>Kelola Jadwal Ujian ({{ $siapJadwalCount }})</span>
      </a>
    </div>
  </div>

  <div class="alert alert-light border border-light-subtle d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-0" role="alert">
    <div class="d-flex align-items-center gap-2 small">
      <i class="bi bi-info-circle text-primary fs-6 shrink-0"></i>
      <span class="text-secondary">
        Monitoring kelompok per periode akademik beserta status mahasiswa enrolled kini tersedia langsung di dalam masing-masing <strong class="text-dark">Ruang &amp; Periode TA</strong>.
      </span>
    </div>
    <a href="{{ route('koordinator.batch-ta.index') }}" class="btn btn-sm btn-outline-dark shrink-0">
      Buka Ruang &amp; Periode TA
    </a>
  </div>

  <!-- Metrik Ringkas Koordinator TA -->
  <div class="row g-3">
    <div class="col-6 col-md-3">
      <div class="card shadow-sm border-light-subtle h-100 p-3 bg-white">
        <div class="d-flex align-items-center justify-content-between text-secondary mb-1">
          <span class="small">Kelompok TA Aktif</span>
          <i class="bi bi-folder2-open"></i>
        </div>
        <p class="h3 fw-bold text-dark mt-1 mb-0">{{ $totalTaAktif }}</p>
        <span class="text-secondary small">Kelompok bimbingan berjalan</span>
      </div>
    </div>

    <div class="col-6 col-md-3">
      <div class="card shadow-sm {{ $belumEntryCount > 0 ? 'border-warning-subtle bg-warning-subtle/30' : 'border-light-subtle bg-white' }} h-100 p-3">
        <div class="d-flex align-items-center justify-content-between {{ $belumEntryCount > 0 ? 'text-warning-emphasis' : 'text-secondary' }} mb-1">
          <span class="small">Belum Ajukan Proposal Topik</span>
          <i class="bi bi-person-exclamation"></i>
        </div>
        <p class="h3 fw-bold {{ $belumEntryCount > 0 ? 'text-warning-emphasis' : 'text-dark' }} mt-1 mb-0">{{ $belumEntryCount }}</p>
        <span class="{{ $belumEntryCount > 0 ? 'text-warning-emphasis' : 'text-secondary' }} small">Mahasiswa belum entry topik</span>
      </div>
    </div>

    <div class="col-6 col-md-3">
      <div class="card shadow-sm {{ $menungguReviewCount > 0 ? 'border-primary-subtle bg-primary-subtle/20' : 'border-light-subtle bg-white' }} h-100 p-3">
        <div class="d-flex align-items-center justify-content-between {{ $menungguReviewCount > 0 ? 'text-primary' : 'text-secondary' }} mb-1">
          <span class="small">Menunggu Review Dospem</span>
          <i class="bi bi-hourglass-split"></i>
        </div>
        <p class="h3 fw-bold {{ $menungguReviewCount > 0 ? 'text-primary' : 'text-dark' }} mt-1 mb-0">{{ $menungguReviewCount }}</p>
        <span class="text-secondary small">Sudah ajukan Proposal Topik</span>
      </div>
    </div>

    <div class="col-6 col-md-3">
      <div class="card shadow-sm border-success-subtle h-100 p-3 bg-success-subtle/30">
        <div class="d-flex align-items-center justify-content-between text-success-emphasis mb-1">
          <span class="small">Siap Dijadwalkan</span>
          <i class="bi bi-check-circle"></i>
        </div>
        <p class="h3 fw-bold text-success mt-1 mb-0">{{ $siapJadwalCount }}</p>
        <a href="{{ route('ujian.index') }}" class="small fw-semibold text-success text-decoration-none d-inline-flex align-items-center gap-1 mt-1">
          <span>Lihat Seminar TA</span>
          <i class="bi bi-arrow-right"></i>
        </a>
      </div>
    </div>
  </div>

  @if ($belumEntryMhs->isNotEmpty())
    <div class="alert alert-warning d-flex align-items-start gap-2 mb-0 shadow-sm border-warning-subtle" role="alert">
      <i class="bi bi-exclamation-triangle-fill fs-5 mt-0.5"></i>
      <div class="small">
        <strong class="d-block">Belum Mengajukan Proposal Topik ({{ $belumEntryMhs->count() }} Mahasiswa)</strong>
        <span>Mahasiswa TA berikut belum memilih topik atau mengajukan Proposal Topik sama sekali:</span>
        <div class="d-flex flex-wrap gap-1.5 mt-1.5">
          @foreach ($belumEntryMhs as $mhs)
            <span class="badge bg-white text-dark border border-warning-subtle">
              <span class="fw-semibold">{{ $mhs->user->name ?? '-' }}</span>
              <span class="text-secondary">({{ $mhs->nim }})</span>
            </span>
          @endforeach
        </div>
      </div>
    </div>
  @endif

  @if ($menungguReviewMhs->isNotEmpty())
    <div class="alert alert-info d-flex align-items-start gap-2 mb-0 shadow-sm border-info-subtle" role="alert">
      <i class="bi bi-info-circle-fill fs-5 mt-0.5"></i>
      <div class="small">
        <strong class="d-block">Menunggu Keputusan Calon Dosen Pembimbing ({{ $menungguReviewMhs->count() }} Mahasiswa)</strong>
        <span>Mahasiswa berikut sudah mengajukan Proposal Topik dan akan otomatis masuk tabel kelompok TA setelah di-Accept oleh dosen pemilik topik:</span>
        <div class="d-flex flex-wrap gap-1.5 mt-1.5">
          @foreach ($menungguReviewMhs as $mhs)
            <span class="badge bg-white text-dark border border-info-subtle">
              <span class="fw-semibold">{{ $mhs->user->name ?? '-' }}</span>
              <span class="text-secondary">({{ $mhs->nim }})</span>
            </span>
          @endforeach
        </div>
      </div>
    </div>
  @endif

  <!-- Tabel Rekapitulasi Kelompok Tugas Akhir Aktif -->
  <div class="card shadow-sm border-light-subtle">
    <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
      <div>
        <h2 class="h6 fw-bold text-dark mb-0">Rekapitulasi Kelompok Tugas Akhir Aktif</h2>
        <p class="text-secondary small mb-0">Daftar kelompok, judul TA, dan dosen pembimbing hasil persetujuan Proposal Topik.</p>
      </div>

      <form method="GET" action="{{ route('koordinator.index') }}" class="d-flex align-items-center gap-2">
        <select name="prodi" onchange="this.form.submit()" class="form-select form-select-sm" style="width: auto; font-size: 0.8125rem;">
          <option value="">Semua Program Studi</option>
          <option value="S1 Informatika" {{ request('prodi') === 'S1 Informatika' ? 'selected' : '' }}>S1 Informatika</option>
          <option value="S1 Sistem Informasi" {{ request('prodi') === 'S1 Sistem Informasi' ? 'selected' : '' }}>S1 Sistem Informasi</option>
          <option value="S1 Teknik Elektro" {{ request('prodi') === 'S1 Teknik Elektro' ? 'selected' : '' }}>S1 Teknik Elektro</option>
        </select>
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
        <thead class="table-light">
          <tr>
            <th class="py-2.5 px-3">Kelompok Mahasiswa &amp; NIM</th>
            <th class="py-2.5 px-3">Judul Tugas Akhir</th>
            <th class="py-2.5 px-3">Dosen Pembimbing 1</th>
            <th class="py-2.5 px-3">Dosen Pembimbing 2</th>
            <th class="py-2.5 px-3">Logbook</th>
            <th class="py-2.5 px-3">Status Tahap</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($tugasAkhirList as $ta)
            <tr>
              <td class="px-3 py-3">
                @if ($ta->anggota && $ta->anggota->isNotEmpty())
                  <div class="d-flex flex-column gap-1">
                    <div class="d-flex flex-wrap gap-1">
                      @foreach ($ta->anggota as $member)
                        <span class="badge bg-light text-dark border">
                          <span class="fw-semibold">{{ $member->user->name ?? '-' }}</span>
                          <span class="text-secondary">({{ $member->nim }})</span>
                        </span>
                      @endforeach
                    </div>
                    <span class="text-secondary small">{{ $ta->prodi }} · {{ $ta->jumlahAnggota() }} Mahasiswa</span>
                  </div>
                @else
                  <p class="fw-bold text-dark mb-0">{{ $ta->mahasiswa->user->name ?? '-' }}</p>
                  <p class="text-secondary small mb-0">{{ $ta->mahasiswa->nim ?? '-' }} · {{ $ta->prodi }}</p>
                @endif
              </td>
              <td class="px-3 py-3" style="max-width: 280px;">
                <p class="fw-medium text-dark mb-0 line-clamp-2">{{ $ta->judul }}</p>
              </td>
              <td class="px-3 py-3 text-nowrap">
                <span class="fw-medium text-dark">{{ $ta->pembimbing1->user->name ?? 'Belum Ditetapkan' }}</span>
              </td>
              <td class="px-3 py-3 text-nowrap">
                <span class="text-secondary">{{ $ta->pembimbing2->user->name ?? '-' }}</span>
              </td>
              <td class="px-3 py-3 text-nowrap">
                <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $ta->logbooks->count() }} Sesi</span>
              </td>
              <td class="px-3 py-3 text-nowrap">
                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle text-uppercase">{{ str_replace('_', ' ', $ta->status) }}</span>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="py-4 text-center text-secondary">Belum ada kelompok Tugas Akhir aktif.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($tugasAkhirList->hasPages())
      <div class="card-footer bg-light p-3">
        {{ $tugasAkhirList->links() }}
      </div>
    @endif
  </div>

</div>
@endsection
