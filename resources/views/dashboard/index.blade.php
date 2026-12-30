@extends('layouts.app')

@section('title', 'Dashboard Utama')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="d-flex flex-column gap-4">

  <!-- Header Halaman Akademik / Ruang TA Mahasiswa -->
  @if ($user->isMahasiswa() && $tugasAkhir && $tugasAkhir->batchTa)
    @include('batch-ta.partials.student-course-header', ['batchTa' => $tugasAkhir->batchTa, 'activeStudentTab' => 'ringkasan'])
  @else
    <div class="pb-3 mb-1 border-bottom">
      <h1 class="h3 fw-bold mb-1" style="color: #1F2937; letter-spacing: 0.04em;">
        ATLAS
      </h1>
      <p class="small mb-0" style="color: #5B6B7F;">
        Academic Thesis Logbook &amp; Archive System · FITE Institut Teknologi Del
      </p>
    </div>
  @endif

  <!-- ================================================================= -->
  <!-- KONDISI 2: MAHASISWA TA AKTIF -->
  <!-- ================================================================= -->
  @if ($user->isMahasiswaTa() && $mahasiswaProfile)

    <!-- Header Card Judul TA -->
    @if ($tugasAkhir)
      <div class="card shadow-sm border-light-subtle mb-4">
        <div class="card-body p-3 p-md-4">
          <div class="d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-3">
            <div>
              <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $tugasAkhir->prodi }}</span>
                <span class="badge bg-success-subtle text-success border border-success-subtle">TA Aktif · TA {{ $tugasAkhir->tahun_ajaran }}</span>
                @if ($tugasAkhir->batchTa)
                  <span class="badge bg-light text-dark border">{{ $tugasAkhir->batchTa->nama }}</span>
                @endif
                <span class="small text-secondary">NIM: {{ $mahasiswaProfile->nim }}</span>
              </div>
              <h2 class="h5 fw-bold text-dark lh-sm mb-2">
                {{ $tugasAkhir->judul }}
              </h2>
              <div class="d-flex flex-wrap align-items-center gap-3 text-secondary small mb-3">
                <div>Pembimbing 1: <strong class="text-dark">{{ $tugasAkhir->pembimbing1->user->name ?? '-' }}</strong></div>
                <span>·</span>
                <div>Pembimbing 2: <strong class="text-dark">{{ $tugasAkhir->pembimbing2->user->name ?? '-' }}</strong></div>
                <span>·</span>
                <div>Total Logbook: <span class="badge bg-light text-dark border">{{ $logbooks->count() }} Sesi Terdata</span></div>
              </div>

              @php
                $members = $tugasAkhir->anggota && $tugasAkhir->anggota->isNotEmpty()
                  ? $tugasAkhir->anggota
                  : ($tugasAkhir->mahasiswa ? collect([$tugasAkhir->mahasiswa]) : collect());
                $countMhs = $members->count();
              @endphp
              @if ($countMhs > 0)
                <div class="pt-3 border-top">
                  <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="small fw-semibold text-secondary">
                      Kelompok Tugas Akhir · {{ $countMhs }} Mahasiswa
                    </span>
                  </div>
                  <div class="d-flex flex-wrap align-items-center gap-2">
                    @foreach ($members as $member)
                      @php
                        $isCurrentUser = auth()->check() && (auth()->id() === $member->user_id);
                      @endphp
                      <div class="badge {{ $isCurrentUser ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-light text-dark border' }} py-1.5 px-2.5 d-inline-flex align-items-center gap-1.5 fw-normal" style="font-size: 0.8125rem;">
                        <i class="bi bi-person-fill text-secondary"></i>
                        <span class="fw-semibold">{{ $member->user->name ?? '-' }}</span>
                        <span class="text-secondary small">({{ $member->nim }})</span>
                        @if ($isCurrentUser)
                          <span class="badge bg-primary text-white ms-1" style="font-size: 0.65rem;">Anda</span>
                        @endif
                      </div>
                    @endforeach
                  </div>
                </div>
              @endif
            </div>

            <div class="d-flex align-items-center gap-2 shrink-0">
              <a href="{{ route('bimbingan.index') }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5">
                <i class="bi bi-calendar-check"></i> Ajukan Bimbingan
              </a>
              <a href="{{ route('logbook.index') }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
                <i class="bi bi-journal-text"></i> Isi Logbook
              </a>
            </div>
          </div>
        </div>
      </div>

      @include('dashboard.partials.pre-ta-shell')
    @else
      @include('dashboard.partials.batch-list', ['batchTaTerbuka' => $batchTaTerbuka, 'batchTaDiikuti' => $batchTaDiikuti])

      @if ($batchTaDiikuti->isEmpty())
        <div class="alert alert-light border border-light-subtle d-flex align-items-start gap-2.5 mb-4" role="alert">
          <i class="bi bi-key text-primary fs-5 flex-shrink-0 mt-0.5"></i>
          <div class="small text-secondary">
            <strong class="d-block text-dark mb-1">Cara Memulai Tugas Akhir (Enrollment Ruang TA)</strong>
            <span>Klik kartu ruang TA pada bagian <strong>Ruang yang dibuka</strong> di atas, lalu masukkan <strong>Enrollment Key</strong> yang dibagikan Koordinator TA. Setelah terdaftar, seluruh menu pelaksanaan TA (<strong>Topik &amp; Proposal Topik</strong>, <strong>Logbook Bimbingan</strong>, <strong>Janji Bimbingan</strong>, dan <strong>Seminar &amp; Ujian TA</strong>) akan otomatis terbuka di dalam kartu ruang tersebut.</span>
          </div>
        </div>
      @endif
    @endif

  @elseif ($user->isMahasiswa())
    <div class="card">
      <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div class="d-flex align-items-start gap-3">
          <div class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0"
               style="width: 44px; height: 44px;">
            <i class="bi bi-info-circle fs-5"></i>
          </div>
          <div>
            <h2 class="h6 fw-bold text-dark mb-1">Akses Ruang Tugas Akhir Belum Dibuka</h2>
            @if ($mahasiswaProfile)
              @php
                $nonTaAngkatan = $mahasiswaProfile->resolvedAngkatan();
                $nonTaTingkat = $mahasiswaProfile->tingkatLabel();
              @endphp
              <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-light text-dark border">NIM: {{ $mahasiswaProfile->nim }}</span>
                @if ($nonTaAngkatan)
                  <span class="badge bg-light text-dark border">Angkatan {{ $nonTaAngkatan }}</span>
                @endif
                @if ($nonTaTingkat)
                  <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $nonTaTingkat }}</span>
                @endif
              </div>
            @endif
            <p class="text-secondary small mb-0">
              Akun Anda belum terdaftar sebagai peserta Tugas Akhir aktif (khusus mahasiswa Tingkat 4 yang telah memenuhi prasyarat TA). Daftar ruang TA yang sedang dibuka hanya ditampilkan untuk mahasiswa TA pada program studi yang sesuai.
            </p>
          </div>
        </div>
        <a href="{{ route('arsip.index') }}" class="btn btn-outline-dark btn-sm flex-shrink-0">
          <i class="bi bi-archive"></i>
          <span>Pustaka Arsip TA</span>
        </a>
      </div>
    </div>
  @endif

  <!-- ================================================================= -->
  <!-- KONDISI 3: DOSEN PEMBIMBING -->
  <!-- ================================================================= -->
  @if ($user->isDosen())
    
    <!-- Quick Stats Cards Dosen -->
    <div class="row g-3 mb-4">
      <div class="col-12 col-md-4">
        <div class="card shadow-sm border-light-subtle h-100 p-3 bg-white">
          <div class="d-flex align-items-center justify-content-between text-secondary mb-1">
            <span class="small">Mahasiswa Bimbingan</span>
            <i class="bi bi-people text-secondary"></i>
          </div>
          <p class="h4 fw-bold text-dark mt-1 mb-0">{{ $mahasiswaBimbingan->count() }}</p>
          <span class="text-secondary small">FITE IT Del</span>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="card shadow-sm border-warning-subtle h-100 p-3 bg-warning-subtle/30">
          <div class="d-flex align-items-center justify-content-between text-warning-emphasis mb-1">
            <span class="small">Menunggu Evaluasi</span>
            <i class="bi bi-hourglass-split"></i>
          </div>
          <p class="h4 fw-bold text-warning-emphasis mt-1 mb-0">{{ $pendingReviewsCount }}</p>
          <span class="text-warning-emphasis small">Entri logbook baru</span>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="card shadow-sm border-success-subtle h-100 p-3 bg-success-subtle/30">
          <div class="d-flex align-items-center justify-content-between text-success-emphasis mb-1">
            <span class="small">Pertemuan Minggu Ini</span>
            <i class="bi bi-calendar-check"></i>
          </div>
          <p class="h4 fw-bold text-success mt-1 mb-0">{{ $upcomingMeetingsCount }}</p>
          <span class="text-success small">Asistensi terjadwal</span>
        </div>
      </div>
    </div>

    @if ($user->isKoordinator())
      <!-- Panel Ringkas Koordinator TA -->
      <div class="card shadow-sm border-light-subtle mb-4">
        <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
          <div class="d-flex align-items-center gap-2">
            <div class="w-8 h-8 rounded-circle bg-dark text-white d-flex align-items-center justify-content-center shrink-0">
              <i class="bi bi-diagram-3"></i>
            </div>
            <div>
              <h3 class="h6 fw-bold text-dark mb-0">Ringkasan Operasional Koordinator TA</h3>
              <p class="text-secondary small mb-0">Monitoring kelompok Tugas Akhir, pengajuan Proposal Topik, dan kesiapan seminar FITE</p>
            </div>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('koordinator.batch-ta.index') }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1">
              <i class="bi bi-collection"></i>
              <span>Daftar TA</span>
            </a>
            <a href="{{ route('koordinator.batch-ta.create') }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1">
              <i class="bi bi-plus-lg"></i>
              <span>New TA</span>
            </a>
            <a href="{{ route('koordinator.batch-ta.index') }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1">
              <span>Ruang TA</span>
              <i class="bi bi-arrow-right"></i>
            </a>
          </div>
        </div>

        <div class="card-body p-3 p-md-4">
          <div class="row g-3">
            <div class="col-12 col-md-6">
              <div class="card h-100 border border-light-subtle bg-light shadow-xs d-flex flex-column">
                <div class="card-body d-flex flex-column flex-grow-1 p-3">
                  <span class="text-uppercase text-muted small fw-semibold d-block mb-1">Belum Mengajukan Proposal Topik</span>
                  <div class="d-flex align-items-baseline gap-1 mb-1">
                    <span class="h3 fw-bold text-dark mb-0">{{ $belumEntryCount }}</span>
                    <span class="text-muted small">Mahasiswa</span>
                  </div>
                  <span class="text-secondary small">{{ $menungguReviewProposalCount }} proposal sedang menunggu review dosen pembimbing</span>
                  <div class="mt-auto pt-3">
                    <a href="{{ route('koordinator.batch-ta.index') }}" class="btn btn-dark btn-sm d-inline-flex align-items-center justify-content-center gap-1.5 w-100">
                      <span>Ruang TA</span>
                      <i class="bi bi-arrow-right"></i>
                    </a>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-12 col-md-6">
              <div class="card h-100 border border-light-subtle bg-light shadow-xs d-flex flex-column">
                <div class="card-body d-flex flex-column flex-grow-1 p-3">
                  <span class="text-uppercase text-muted small fw-semibold d-block mb-1">Ujian Siap Dijadwalkan (Berkas Lengkap)</span>
                  <div class="d-flex align-items-baseline gap-1 mb-2">
                    <span class="h3 fw-bold text-success mb-0">{{ $unassignedExamsCount }}</span>
                    <span class="text-muted small">Pengajuan</span>
                  </div>
                  <div class="mt-auto pt-3">
                    <a href="{{ route('koordinator.batch-ta.index') }}" class="btn btn-primary btn-sm d-inline-flex align-items-center justify-content-center gap-1.5 w-100">
                      <span>Seminar &amp; Sidang</span>
                      <i class="bi bi-arrow-right"></i>
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endif

    <!-- Tabel Mahasiswa Bimbingan -->
    <div class="card shadow-sm border-light-subtle mb-4">
      <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
        <div>
          <h3 class="h6 fw-bold text-dark mb-0">Daftar Mahasiswa Bimbingan Anda</h3>
          <p class="text-secondary small mb-0">Kelola evaluasi draf naskah, lampiran revisi, dan persetujuan bimbingan.</p>
        </div>
        <a href="{{ route('logbook.index') }}" class="small fw-semibold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
          <span>Tinjau Semua Logbook</span>
          <i class="bi bi-arrow-right"></i>
        </a>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Mahasiswa & NIM</th>
              <th class="py-2.5 px-3">Judul Tugas Akhir</th>
              <th class="py-2.5 px-3">Tahap Bab</th>
              <th class="py-2.5 px-3">Logbook Terakhir</th>
              <th class="py-2.5 px-3 text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($mahasiswaBimbingan as $ta)
              <tr>
                <td class="px-3 py-3">
                  @php
                    $dosenMembers = $ta->anggota && $ta->anggota->isNotEmpty()
                      ? $ta->anggota
                      : ($ta->mahasiswa ? collect([$ta->mahasiswa]) : collect());
                  @endphp
                  @if ($dosenMembers->isNotEmpty())
                    <div class="d-flex flex-column gap-1">
                      <div class="d-flex flex-wrap gap-1.5">
                        @foreach ($dosenMembers as $member)
                          <span class="badge bg-light text-dark border">
                            <span class="fw-semibold">{{ $member->user->name ?? '-' }}</span>
                            <span class="text-secondary">({{ $member->nim }})</span>
                          </span>
                        @endforeach
                      </div>
                      <span class="text-secondary small">{{ $ta->prodi }} · {{ $dosenMembers->count() }} mahasiswa</span>
                    </div>
                  @else
                    <span class="fw-bold text-dark">-</span>
                    <span class="text-secondary small d-block">{{ $ta->prodi }}</span>
                  @endif
                </td>
                <td class="px-3 py-3" style="max-width: 300px;">
                  <p class="fw-medium text-dark mb-0 line-clamp-2">{{ $ta->judul }}</p>
                </td>
                <td class="px-3 py-3">
                  <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle text-uppercase">{{ $ta->status }}</span>
                </td>
                <td class="px-3 py-3 text-secondary">
                  @if ($ta->logbooks->isNotEmpty())
                    <span class="fw-medium text-dark d-block">{{ $ta->logbooks->first()->tanggal->format('d M Y') }}</span>
                    <span class="small">{{ implode(', ', $ta->logbooks->first()->bab_progresses ?: [$ta->logbooks->first()->bab_progress]) }}</span>
                  @else
                    <span class="small">Belum ada entri</span>
                  @endif
                </td>
                <td class="px-3 py-3 text-end">
                  <a href="{{ route('logbook.index') }}" class="btn btn-outline-primary btn-sm">
                    Evaluasi
                  </a>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="py-4 text-center text-secondary">
                  Belum ada mahasiswa yang dialokasikan ke bimbingan Anda.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

  @endif

  <!-- ================================================================= -->
  <!-- KONDISI 4A: BAAK (RINGKASAN PENJADWALAN RUANGAN & ZOOM) -->
  <!-- ================================================================= -->
  @if ($user->isBaak())
    <div class="row g-3">
      <div class="col-12 col-md-4">
        <div class="card h-100 p-3 {{ ($baakPerluRuangCount ?? 0) > 0 ? 'border-warning-subtle' : '' }}">
          <div class="d-flex align-items-center justify-content-between text-secondary mb-2">
            <span class="small fw-semibold text-uppercase" style="font-size: 0.7rem;">Perlu Plot Ruangan</span>
            <i class="bi bi-building fs-5 {{ ($baakPerluRuangCount ?? 0) > 0 ? 'text-warning-emphasis' : '' }}"></i>
          </div>
          <p class="h3 fw-bold mb-1 {{ ($baakPerluRuangCount ?? 0) > 0 ? 'text-warning-emphasis' : 'text-dark' }}">{{ $baakPerluRuangCount ?? 0 }}</p>
          <p class="text-secondary small mb-0" style="font-size: 0.78rem;">Siap diplot ruang sidang &amp; tautan Zoom</p>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="card h-100 p-3">
          <div class="d-flex align-items-center justify-content-between text-secondary mb-2">
            <span class="small fw-semibold text-uppercase" style="font-size: 0.7rem;">Seminar Mendatang</span>
            <i class="bi bi-calendar-event fs-5"></i>
          </div>
          <p class="h3 fw-bold text-dark mb-1">{{ $baakMendatangCount ?? 0 }}</p>
          <p class="text-secondary small mb-0" style="font-size: 0.78rem;">Jadwal aktif dari hari ini ke depan</p>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="card h-100 p-3">
          <div class="d-flex align-items-center justify-content-between text-secondary mb-2">
            <span class="small fw-semibold text-uppercase" style="font-size: 0.7rem;">Total Terjadwal</span>
            <i class="bi bi-calendar-check fs-5 text-success"></i>
          </div>
          <p class="h3 fw-bold text-dark mb-1">{{ $baakTotalTerjadwalCount ?? 0 }}</p>
          <p class="text-secondary small mb-0" style="font-size: 0.78rem;">Seluruh seminar yang telah dialokasikan ruang</p>
        </div>
      </div>
    </div>

    <div class="row g-3">
      <!-- Kolom Kiri: Jadwal Seminar & Sidang Mendatang -->
      <div class="col-12 col-lg-7">
        <div class="card h-100">
          <div class="card-header d-flex align-items-center justify-content-between gap-2">
            <div>
              <h2 class="h6 fw-bold text-dark mb-0">Jadwal Seminar &amp; Sidang Mendatang</h2>
              <p class="text-secondary small mb-0">Ringkasan pemakaian ruang sidang dan jadwal terdekat.</p>
            </div>
            <a href="{{ route('ujian.index') }}"
               class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5 flex-shrink-0"
               style="height: 34px;">
              <span>Lihat Semua</span>
            </a>
          </div>

          <div class="card-body p-0">
            @forelse (($baakUpcomingExams ?? collect()) as $exam)
              @php
                $examTa = $exam->tugasAkhir;
                $examMembers = $examTa && $examTa->anggota->isNotEmpty() ? $examTa->anggota : ($examTa?->mahasiswa ? collect([$examTa->mahasiswa]) : collect());
                $examLead = $examMembers->first()?->user?->name ?? 'Mahasiswa';
                $examGroupLabel = $examMembers->count() > 1 ? "{$examLead} dkk" : $examLead;
                $stagePillClass = match ($exam->jenis_ujian) {
                    \App\Models\UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL => 'background:#e1e8fc;color:#1e40af;',
                    \App\Models\UjianTa::JENIS_UJIAN_TA_1 => 'background:#fbedcd;color:#92400e;',
                    \App\Models\UjianTa::JENIS_UJIAN_SEMHAS => 'background:#fadbd3;color:#9a3412;',
                    \App\Models\UjianTa::JENIS_UJIAN_SIDANG_AKHIR => 'background:#d3f4e3;color:#065f46;',
                    default => 'background:#f3f4f6;color:#374151;',
                };
                $jamLabel = ($exam->jam_mulai && $exam->jam_selesai)
                    ? substr((string) $exam->jam_mulai, 0, 5) . ' - ' . substr((string) $exam->jam_selesai, 0, 5)
                    : 'Jam belum diatur';
              @endphp
              <div class="px-3 px-md-4 py-3 d-flex align-items-center gap-3 {{ ! $loop->last ? 'border-bottom' : '' }}" style="border-color: #f1f5f9 !important;">
                <div class="rounded-3 bg-light border text-center flex-shrink-0 py-1.5 px-2" style="width: 58px;">
                  <div class="fw-bold text-dark lh-1" style="font-size: 1rem;">{{ $exam->tanggal_ujian?->format('d') }}</div>
                  <div class="text-secondary text-uppercase mt-0.5" style="font-size: 0.65rem;">{{ $exam->tanggal_ujian?->format('M') }}</div>
                </div>
                <div class="min-w-0 flex-grow-1">
                  <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                    <span class="badge rounded-pill fw-semibold px-2 py-1" style="font-size: 0.68rem; {{ $stagePillClass }}">{{ $exam->jenis_ujian_label }}</span>
                  </div>
                  <div class="fw-semibold text-dark text-truncate" style="font-size: 0.85rem;">{{ $examGroupLabel }}</div>
                  <div class="text-secondary small text-truncate">
                    <i class="bi bi-geo-alt me-1"></i>{{ $exam->ruangan ?: ($exam->link_zoom ? 'Online (Zoom)' : 'Menunggu ruangan') }} &middot; {{ $jamLabel }}
                  </div>
                </div>
              </div>
            @empty
              <div class="py-5 px-3 text-center text-secondary small">
                <i class="bi bi-calendar3 fs-3 d-block mb-2 opacity-50"></i>
                Belum ada jadwal seminar mendatang.
              </div>
            @endforelse
          </div>
        </div>
      </div>

      <!-- Kolom Kanan: Antrean Plot Ruangan & Zoom -->
      <div class="col-12 col-lg-5">
        <div class="card h-100">
          <div class="card-header d-flex align-items-center justify-content-between gap-2">
            <div>
              <h2 class="h6 fw-bold text-dark mb-0">Antrean Plot Ruangan &amp; Zoom</h2>
              <p class="text-secondary small mb-0">Pengajuan siap dijadwalkan ruang sidang.</p>
            </div>
            <a href="{{ route('ujian.index') }}"
               class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5 flex-shrink-0"
               style="height: 34px;">
              <span>Atur Jadwal</span>
            </a>
          </div>

          <div class="card-body p-0">
            @forelse (($baakActionQueue ?? collect()) as $queueItem)
              @php
                $qTa = $queueItem->tugasAkhir;
                $qMembers = $qTa && $qTa->anggota->isNotEmpty() ? $qTa->anggota : ($qTa?->mahasiswa ? collect([$qTa->mahasiswa]) : collect());
                $qLead = $qMembers->first()?->user?->name ?? 'Mahasiswa';
                $qGroupLabel = $qMembers->count() > 1 ? "{$qLead} dkk" : $qLead;
              @endphp
              <div class="px-3 px-md-4 py-3 d-flex align-items-center justify-content-between gap-2 {{ ! $loop->last ? 'border-bottom' : '' }}" style="border-color: #f1f5f9 !important;">
                <div class="min-w-0">
                  <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.68rem;">Perlu Ruangan</span>
                  </div>
                  <div class="fw-semibold text-dark text-truncate" style="font-size: 0.84rem;">{{ $qGroupLabel }}</div>
                  <div class="text-secondary small text-truncate">{{ $queueItem->jenis_ujian_label }}</div>
                </div>

                <div class="flex-shrink-0">
                  <a href="{{ route('ujian.index') }}" class="btn btn-outline-dark btn-sm text-nowrap d-inline-flex align-items-center" style="height: 34px;">Atur Jadwal</a>
                </div>
              </div>
            @empty
              <div class="py-5 px-3 text-center text-secondary small">
                <i class="bi bi-check-circle fs-3 d-block mb-2 text-success opacity-75"></i>
                Semua jadwal seminar sudah memiliki ruangan dan tautan.
              </div>
            @endforelse
          </div>
        </div>
      </div>
    </div>
  @endif

  <!-- ================================================================= -->
  <!-- KONDISI 4B: TEACHING ASSISTANT (CLEAR PERPUSTAKAAN & ARSIP) -->
  <!-- ================================================================= -->
  @if ($user->isTA())
    <div class="row g-3">
      <div class="col-12 col-md-4">
        <div class="card h-100 p-3 {{ ($taPendingClearCount ?? 0) > 0 ? 'border-warning-subtle' : '' }}">
          <div class="d-flex align-items-center justify-content-between text-secondary mb-2">
            <span class="small fw-semibold text-uppercase" style="font-size: 0.7rem;">Menunggu Clear Perpustakaan</span>
            <i class="bi bi-patch-check fs-5 {{ ($taPendingClearCount ?? 0) > 0 ? 'text-warning-emphasis' : '' }}"></i>
          </div>
          <p class="h3 fw-bold mb-1 {{ ($taPendingClearCount ?? 0) > 0 ? 'text-warning-emphasis' : 'text-dark' }}">{{ $taPendingClearCount ?? 0 }}</p>
          <p class="text-secondary small mb-0" style="font-size: 0.78rem;">TA lulus final menunggu verifikasi bebas pinjam</p>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="card h-100 p-3 {{ ($taSiapArsipCount ?? 0) > 0 ? 'border-success-subtle' : '' }}">
          <div class="d-flex align-items-center justify-content-between text-secondary mb-2">
            <span class="small fw-semibold text-uppercase" style="font-size: 0.7rem;">Siap Diarsipkan</span>
            <i class="bi bi-cloud-arrow-up fs-5 {{ ($taSiapArsipCount ?? 0) > 0 ? 'text-success' : '' }}"></i>
          </div>
          <p class="h3 fw-bold mb-1 {{ ($taSiapArsipCount ?? 0) > 0 ? 'text-success' : 'text-dark' }}">{{ $taSiapArsipCount ?? 0 }}</p>
          <p class="text-secondary small mb-0" style="font-size: 0.78rem;">Sudah Clear Perpustakaan, belum diterbitkan</p>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="card h-100 p-3">
          <div class="d-flex align-items-center justify-content-between text-secondary mb-2">
            <span class="small fw-semibold text-uppercase" style="font-size: 0.7rem;">Total Arsip Digital</span>
            <i class="bi bi-archive fs-5"></i>
          </div>
          <p class="h3 fw-bold text-dark mb-1">{{ $totalArsipCount }}</p>
          <p class="text-secondary small mb-0" style="font-size: 0.78rem;">Naskah skripsi terbit di Pustaka Arsip TA</p>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header d-flex align-items-center justify-content-between gap-2">
        <div>
          <h2 class="h6 fw-bold text-dark mb-0">Antrean Verifikasi Clear &amp; Final Perpustakaan</h2>
          <p class="text-secondary small mb-0">Tugas Akhir lulus final yang menunggu konfirmasi sebelum dipublikasikan ke arsip.</p>
        </div>
        <a href="{{ route('arsip.index') }}"
           class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5 flex-shrink-0"
           style="height: 34px;">
          <span>Buka Pustaka</span>
        </a>
      </div>
      <div class="card-body p-0">
        @forelse (($taPendingClearList ?? collect()) as $clearTa)
          @php
            $clearMembers = $clearTa->anggota->isNotEmpty()
                ? $clearTa->anggota->map(fn ($m) => $m->user?->name)->filter()->implode(', ')
                : ($clearTa->mahasiswa?->user?->name ?? 'Mahasiswa');
          @endphp
          <div class="px-3 px-md-4 py-3 d-flex align-items-center justify-content-between gap-3 {{ ! $loop->last ? 'border-bottom' : '' }}" style="border-color: #f1f5f9 !important;">
            <div class="min-w-0">
              <div class="fw-semibold text-dark text-truncate" style="font-size: 0.85rem;">{{ $clearTa->judul }}</div>
              <div class="text-secondary small">{{ $clearMembers }} &middot; {{ $clearTa->prodi }}</div>
            </div>
            <a href="{{ route('arsip.index') }}" class="btn btn-outline-dark btn-sm flex-shrink-0 d-inline-flex align-items-center" style="height: 34px;">Kelola</a>
          </div>
        @empty
          <div class="py-5 px-3 text-center text-secondary small">
            <i class="bi bi-check-circle fs-3 d-block mb-2 text-success opacity-75"></i>
            Tidak ada antrean verifikasi Clear Perpustakaan saat ini.
          </div>
        @endforelse
      </div>
    </div>
  @endif

</div>
@endsection
