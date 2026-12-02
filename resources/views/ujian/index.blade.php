@extends('layouts.notion')

@section('title', 'Manajemen Seminar TA')
@section('breadcrumb', 'Seminar TA')

@section('content')
<div class="d-flex flex-column gap-3" x-data="{ 
  activeTab: '{{ auth()->user()->isBaak() ? 'baak' : (auth()->user()->isKoordinator() ? 'koordinator' : (auth()->user()->isMahasiswa() ? 'mahasiswa' : (auth()->user()->isDosen() ? 'pembimbing' : 'ta'))) }}',
  currentDosenId: {{ auth()->user()->dosenProfile?->id ?? 'null' }},
  selectedUjian: null,
  verifyModalOpen: false,
  scheduleModalOpen: false,
  isPembimbingSelected() {
    const ta = this.selectedUjian?.tugas_akhir;
    if (!ta || !this.currentDosenId) return false;
    return Number(ta.dosen_pembimbing_1_id) === Number(this.currentDosenId)
      || Number(ta.dosen_pembimbing_2_id) === Number(this.currentDosenId);
  },
  openVerify(item) {
    this.selectedUjian = item;
    this.verifyModalOpen = true;
  },
  openSchedule(item) {
    this.selectedUjian = item;
    this.scheduleModalOpen = true;
  }
}">

  <!-- Header Halaman Akademik -->
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 pb-3 border-bottom">
    <div>
      <h1 class="h4 fw-bold text-dark mb-1">Alur Pendaftaran & Manajemen Seminar TA</h1>
      <p class="text-secondary small mb-0">Kolaborasi terintegrasi: Mahasiswa TA (Form Siap Maju) &rarr; Dosen Pembimbing (Persetujuan Form) &amp; Koordinator TA (Verifikasi Berkas) &rarr; BAAK (Jadwal, Penguji & Fasilitas Ruangan).</p>
    </div>

    <!-- Tab Switcher ala Bootstrap Nav Pills -->
    <div class="nav nav-pills bg-light p-1 rounded border gap-1 flex-nowrap" style="font-size: 0.8125rem;">
      @if (auth()->user()->isMahasiswa())
      <button @click="activeTab = 'mahasiswa'" :class="activeTab === 'mahasiswa' ? 'active bg-white text-dark shadow-sm fw-semibold' : 'text-secondary'" class="nav-link py-1.5 px-3 border-0 d-inline-flex align-items-center gap-1.5 text-nowrap">
        <i class="bi bi-send"></i>
        <span>Pendaftaran Ujian</span>
      </button>
      @endif
      @if (!auth()->user()->isMahasiswa())
        @if (auth()->user()->isKoordinator())
        <button @click="activeTab = 'koordinator'" :class="activeTab === 'koordinator' ? 'active bg-white text-dark shadow-sm fw-semibold' : 'text-secondary'" class="nav-link py-1.5 px-3 border-0 d-inline-flex align-items-center gap-1.5 text-nowrap">
          <i class="bi bi-file-earmark-check"></i>
          <span>Verifikasi Berkas</span>
        </button>
        @elseif (auth()->user()->isDosen())
        <button @click="activeTab = 'pembimbing'" :class="activeTab === 'pembimbing' ? 'active bg-white text-dark shadow-sm fw-semibold' : 'text-secondary'" class="nav-link py-1.5 px-3 border-0 d-inline-flex align-items-center gap-1.5 text-nowrap">
          <i class="bi bi-person-check"></i>
          <span>Persetujuan Pembimbing</span>
        </button>
        @endif
        @if (auth()->user()->isBaak())
        <button @click="activeTab = 'baak'" :class="activeTab === 'baak' ? 'active bg-white text-dark shadow-sm fw-semibold' : 'text-secondary'" class="nav-link py-1.5 px-3 border-0 d-inline-flex align-items-center gap-1.5 text-nowrap">
          <i class="bi bi-calendar-event"></i>
          <span>Penjadwalan &amp; Ruangan</span>
        </button>
        @endif
        <button @click="activeTab = 'ta'" :class="activeTab === 'ta' ? 'active bg-white text-dark shadow-sm fw-semibold' : 'text-secondary'" class="nav-link py-1.5 px-3 border-0 d-inline-flex align-items-center gap-1.5 text-nowrap">
          <i class="bi bi-eye"></i>
          <span>Monitoring Jadwal &amp; Status</span>
        </button>
      @endif
    </div>
  </div>

  <!-- ================================================================= -->
  <!-- TAB 1: MAHASISWA TA -->
  <!-- ================================================================= -->
  <div x-show="activeTab === 'mahasiswa'" x-cloak>
    <div class="d-flex flex-column gap-3">
    
    <!-- Status Alur Verifikasi Terkini -->
    @if ($myUjian)
      <div class="card shadow-sm border-light-subtle">
        <div class="card-body p-3 p-md-4">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
              <h2 class="h6 fw-bold text-dark mb-0">Status Pendaftaran Ujian Terkini</h2>
              <p class="text-secondary small mb-0">Jenis Ujian: <strong class="text-dark">{{ $myUjian->jenis_ujian_label }}</strong></p>
            </div>
            <div>
              @if ($myUjian->status_dokumen === 'berkas_lengkap')
                <span class="badge bg-success-subtle text-success border border-success-subtle">Berkas Lengkap & Valid</span>
              @elseif ($myUjian->status_dokumen === 'berkas_kurang')
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Berkas Kurang / Perlu Perbaikan</span>
              @else
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Menunggu Verifikasi</span>
              @endif
              <span class="badge bg-light text-dark border">Batch {{ $myUjian->batch_pengajuan }}</span>
            </div>
          </div>

          <div class="alert {{ $myUjian->status_persetujuan_pembimbing === 'diizinkan' ? 'alert-success' : ($myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan' ? 'alert-danger' : 'alert-warning') }} py-2 small mb-3">
            <strong>Form Siap Maju:</strong>
            @if ($myUjian->status_persetujuan_pembimbing === 'diizinkan')
              Diizinkan pembimbing dan siap dilanjutkan ke proses penjadwalan.
            @elseif ($myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan')
              Belum diizinkan pembimbing. Silakan tindak lanjuti feedback dan ajukan ulang
              @if ($myUjian->pengajuan_ulang_setelah)
                setelah {{ $myUjian->pengajuan_ulang_setelah->format('d M Y H:i') }}.
              @endif
            @else
              Menunggu pemeriksaan Koordinator TA atas persetujuan pembimbing.
            @endif
            @if ($myUjian->catatan_persetujuan_pembimbing)
              <div class="mt-1"><strong>Feedback:</strong> {{ $myUjian->catatan_persetujuan_pembimbing }}</div>
            @endif
          </div>

          <div class="row g-2 text-center" style="font-size: 0.75rem;">
            <!-- Step 1 -->
            <div class="col-12 col-sm-6 col-md-3">
              <div class="p-3 rounded border border-success-subtle bg-success-subtle/40 h-100 text-start">
                <span class="text-success fw-bold text-uppercase d-block" style="font-size: 0.65rem;">Langkah 1</span>
                <p class="fw-bold text-dark mb-1">Pengajuan Berkas</p>
                <span class="text-success small fw-medium"><i class="bi bi-check-circle-fill me-0.5"></i> Diajukan Mahasiswa</span>
              </div>
            </div>

            <!-- Step 2 -->
            <div class="col-12 col-sm-6 col-md-3">
              @php
                $isLengkap = ($myUjian->status_dokumen === 'berkas_lengkap');
                $isKurang = ($myUjian->status_dokumen === 'berkas_kurang');
              @endphp
              <div class="p-3 rounded border {{ $isLengkap ? 'border-success-subtle bg-success-subtle/40' : ($isKurang ? 'border-danger-subtle bg-danger-subtle/40' : 'border-warning-subtle bg-warning-subtle/40') }} h-100 text-start">
                <span class="{{ $isLengkap ? 'text-success' : ($isKurang ? 'text-danger' : 'text-warning-emphasis') }} fw-bold text-uppercase d-block" style="font-size: 0.65rem;">Langkah 2</span>
                <p class="fw-bold text-dark mb-1">Verifikasi Berkas</p>
                <span class="{{ $isLengkap ? 'text-success' : ($isKurang ? 'text-danger' : 'text-warning-emphasis') }} small fw-medium">
                  @if ($isLengkap)
                    <i class="bi bi-check-circle-fill me-0.5"></i> Berkas Lengkap & Valid
                  @elseif ($isKurang)
                    <i class="bi bi-x-circle-fill me-0.5"></i> Berkas Kurang / Perlu Perbaikan
                  @else
                    <i class="bi bi-clock-history me-0.5"></i> Menunggu Verifikasi Koordinator TA
                  @endif
                </span>
              </div>
            </div>

            <!-- Step 3 -->
            <div class="col-12 col-sm-6 col-md-3">
              @php
                $siapPenjadwalan = $myUjian->status_dokumen === 'berkas_lengkap'
                  && $myUjian->status_persetujuan_pembimbing === 'diizinkan';
              @endphp
              <div class="p-3 rounded border {{ $myUjian->tanggal_ujian ? 'border-success-subtle bg-success-subtle/40' : ($siapPenjadwalan ? 'border-light-subtle bg-light' : 'border-warning-subtle bg-warning-subtle/40') }} h-100 text-start">
                <span class="{{ $myUjian->tanggal_ujian ? 'text-success' : ($siapPenjadwalan ? 'text-secondary' : 'text-warning-emphasis') }} fw-bold text-uppercase d-block" style="font-size: 0.65rem;">Langkah 3</span>
                <p class="fw-bold text-dark mb-1">Tanggal & Penguji</p>
                <span class="{{ $myUjian->tanggal_ujian ? 'text-success' : ($siapPenjadwalan ? 'text-secondary' : 'text-warning-emphasis') }} small fw-medium">
                  {{ $myUjian->tanggal_ujian ? $myUjian->tanggal_ujian->format('d M Y') . ' (BAAK)' : ($siapPenjadwalan ? 'Menunggu BAAK' : 'Menunggu verifikasi Koordinator TA') }}
                </span>
                @if ($myUjian->penguji1 || $myUjian->penguji2)
                  <div class="mt-2 pt-2 border-top text-secondary small" style="font-size: 0.7rem;">
                    <div><strong>P1:</strong> {{ $myUjian->penguji1->user->name ?? '-' }}</div>
                    <div><strong>P2:</strong> {{ $myUjian->penguji2->user->name ?? '-' }}</div>
                  </div>
                @endif
              </div>
            </div>

            <!-- Step 4 -->
            <div class="col-12 col-sm-6 col-md-3">
              <div class="p-3 rounded border {{ $myUjian->ruangan ? 'border-success-subtle bg-success-subtle/40' : 'border-light-subtle bg-light' }} h-100 text-start">
                <span class="{{ $myUjian->ruangan ? 'text-success' : 'text-secondary' }} fw-bold text-uppercase d-block" style="font-size: 0.65rem;">Langkah 4</span>
                <p class="fw-bold text-dark mb-1">Ruang & Fasilitas</p>
                <span class="{{ $myUjian->ruangan ? 'text-success' : 'text-secondary' }} small fw-medium">
                  {{ $myUjian->ruangan ?? 'Menunggu BAAK' }}
                </span>
                @if ($myUjian->jam_mulai && $myUjian->jam_selesai)
                  <p class="text-secondary small mt-1 mb-0" style="font-size: 0.7rem;">{{ substr($myUjian->jam_mulai, 0, 5) }} - {{ substr($myUjian->jam_selesai, 0, 5) }} WIB</p>
                @endif
                @if ($myUjian->link_zoom)
                  <div class="mt-1">
                    <a href="{{ $myUjian->link_zoom }}" target="_blank" class="small text-primary text-decoration-none fw-semibold">
                      <i class="bi bi-camera-video me-0.5"></i> Tautan Zoom
                    </a>
                  </div>
                @endif
              </div>
            </div>
          </div>

          <!-- Callout Catatan Verifikasi Koordinator TA -->
          @if ($myUjian->catatan_verifikasi_ta)
            <div class="mt-3">
              @if ($myUjian->status_dokumen === 'berkas_kurang')
                <div class="alert alert-danger d-flex align-items-start gap-2.5 mb-0 shadow-xs border-danger-subtle" role="alert">
                  <i class="bi bi-exclamation-triangle-fill fs-5 text-danger shrink-0 mt-0.5"></i>
                  <div class="w-100">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-1">
                      <strong class="text-danger small">Catatan Verifikasi Koordinator TA</strong>
                      @if ($myUjian->verifiedByTa)
                        <span class="text-secondary small">
                          Diverifikasi oleh: <strong class="text-dark">{{ $myUjian->verifiedByTa->name }}</strong>
                        </span>
                      @endif
                    </div>
                    <p class="small text-dark mb-2 lh-base" style="white-space: pre-line;">{{ $myUjian->catatan_verifikasi_ta }}</p>
                    <div class="small text-danger-emphasis fst-italic border-top border-danger-subtle pt-1.5" style="font-size: 0.75rem;">
                      <i class="bi bi-info-circle me-1"></i> Silakan lengkapi / perbaiki berkas persyaratan sesuai catatan di atas, kemudian kirim ulang pendaftaran melalui formulir di bawah.
                    </div>
                  </div>
                </div>
              @elseif ($myUjian->status_dokumen === 'berkas_lengkap')
                <div class="alert alert-success d-flex align-items-start gap-2.5 mb-0 shadow-xs border-success-subtle" role="alert">
                  <i class="bi bi-check-circle-fill fs-5 text-success shrink-0 mt-0.5"></i>
                  <div class="w-100">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-1">
                      <strong class="text-success small">Catatan Verifikasi Koordinator TA</strong>
                      @if ($myUjian->verifiedByTa)
                        <span class="text-secondary small">
                          Diverifikasi oleh: <strong class="text-dark">{{ $myUjian->verifiedByTa->name }}</strong>
                        </span>
                      @endif
                    </div>
                    <p class="small text-dark mb-0 lh-base" style="white-space: pre-line;">{{ $myUjian->catatan_verifikasi_ta }}</p>
                  </div>
                </div>
              @else
                <div class="alert alert-info d-flex align-items-start gap-2.5 mb-0 shadow-xs border-info-subtle" role="alert">
                  <i class="bi bi-info-circle-fill fs-5 text-primary shrink-0 mt-0.5"></i>
                  <div class="w-100">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-1">
                      <strong class="text-primary small">Catatan Koordinator TA</strong>
                      @if ($myUjian->verifiedByTa)
                        <span class="text-secondary small">
                          Oleh: <strong class="text-dark">{{ $myUjian->verifiedByTa->name }}</strong>
                        </span>
                      @endif
                    </div>
                    <p class="small text-dark mb-0 lh-base" style="white-space: pre-line;">{{ $myUjian->catatan_verifikasi_ta }}</p>
                  </div>
                </div>
              @endif
            </div>
          @elseif ($myUjian->status_dokumen === 'berkas_kurang')
            <div class="mt-3">
              <div class="alert alert-danger d-flex align-items-start gap-2.5 mb-0 shadow-xs border-danger-subtle" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5 text-danger shrink-0 mt-0.5"></i>
                <div class="w-100">
                  <strong class="text-danger small d-block mb-1">Berkas Dinyatakan Kurang / Perlu Perbaikan</strong>
                  <p class="small text-dark mb-2">Koordinator TA menyatakan berkas persyaratan belum lengkap atau perlu perbaikan. Silakan periksa kembali kelengkapan naskah dan dokumen, lalu kirim ulang melalui formulir pendaftaran di bawah.</p>
                  @if ($myUjian->verifiedByTa)
                    <span class="text-secondary small">
                      Diverifikasi oleh: <strong class="text-dark">{{ $myUjian->verifiedByTa->name }}</strong>
                    </span>
                  @endif
                </div>
              </div>
            </div>
          @endif
        </div>
      </div>
    @endif

    <!-- Formulir Pendaftaran Ujian Baru / Kirim Ulang -->
    @if ($myTugasAkhir)
      <div class="card shadow-sm border-light-subtle">
        <div class="card-header bg-white py-3">
          <h2 class="h6 fw-bold text-dark mb-0">
            @if ($isSemproFlow)
              @if ($myUjian && $myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan')
                Formulir Pengajuan Ulang Proposal Formal Sempro · Batch {{ $myUjian->batch_pengajuan + 1 }}
              @elseif ($myUjian && $myUjian->status_dokumen === 'berkas_kurang')
                Formulir Perbaikan Berkas Proposal Formal Sempro
              @else
                Formulir Proposal Formal (Sempro)
              @endif
            @elseif ($isTa1Flow)
              @if ($myUjian && $myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan')
                Formulir Pengajuan Ulang Laporan TA 1 · Batch {{ $myUjian->batch_pengajuan + 1 }}
              @elseif ($myUjian && $myUjian->status_dokumen === 'berkas_kurang')
                Formulir Perbaikan Berkas Laporan TA 1
              @else
                Formulir Laporan TA 1
              @endif
            @elseif ($isSemhasFlow)
              @if ($myUjian && $myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan')
                Formulir Pengajuan Ulang Naskah Semhas · Batch {{ $myUjian->batch_pengajuan + 1 }}
              @elseif ($myUjian && $myUjian->status_dokumen === 'berkas_kurang')
                Formulir Perbaikan Berkas Naskah Semhas
              @else
                Formulir Naskah Seminar Hasil (Semhas)
              @endif
            @else
              @if ($myUjian && $myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan')
                Formulir Pengajuan Ulang Form Siap Maju · Batch {{ $myUjian->batch_pengajuan + 1 }}
              @elseif ($myUjian && $myUjian->status_dokumen === 'berkas_kurang')
                Formulir Pendaftaran Ulang / Revisi Berkas Ujian TA
              @else
                Formulir Pendaftaran Ujian Tugas Akhir FITE
              @endif
            @endif
          </h2>
          <p class="text-secondary small mb-0">
            @if ($isSemproFlow)
              @if ($myUjian && $myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan')
                Unggah ulang Proposal Formal Sempro beserta bundel persyaratan yang telah diperbaiki. Pengajuan ulang dibuka setelah masa jeda 1 minggu.
              @elseif ($myUjian && $myUjian->status_dokumen === 'berkas_kurang')
                Unggah ulang Proposal Formal Sempro dan berkas pendukung sesuai catatan evaluasi Koordinator TA.
              @else
                Unggah Proposal Formal untuk Seminar Proposal. Dokumen akan disimpan pada pengajuan ujian Sempro yang sudah ada.
              @endif
            @elseif ($isTa1Flow)
              @if ($myUjian && $myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan')
                Unggah ulang Laporan TA 1 dan berkas persyaratan yang telah diperbaiki. Pengajuan ulang dibuka setelah masa jeda 1 minggu.
              @elseif ($myUjian && $myUjian->status_dokumen === 'berkas_kurang')
                Unggah ulang Laporan TA 1 beserta berkas pendukung sesuai catatan evaluasi Koordinator TA.
              @else
                Unggah Laporan TA 1 melalui pendaftaran Seminar TA 1. Berkas akan disimpan pada pengajuan ujian TA 1.
              @endif
            @elseif ($isSemhasFlow)
              @if ($myUjian && $myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan')
                Unggah ulang Naskah Semhas beserta berkas persyaratan yang telah diperbaiki. Pengajuan ulang dibuka setelah masa jeda 1 minggu.
              @elseif ($myUjian && $myUjian->status_dokumen === 'berkas_kurang')
                Unggah ulang Naskah Semhas dan berkas pendukung sesuai catatan evaluasi Koordinator TA.
              @else
                Unggah Naskah Seminar Hasil melalui pengajuan Semhas yang ada.
              @endif
            @else
              @if ($myUjian && $myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan')
                Unggah kembali bundel persyaratan dengan Form Siap Maju yang telah diperbaiki sesuai feedback pembimbing. Pengajuan ulang dibuka setelah masa jeda 1 minggu.
              @elseif ($myUjian && $myUjian->status_dokumen === 'berkas_kurang')
                Unggah berkas bundel yang telah diperbaiki sesuai catatan evaluasi Koordinator TA.
              @else
                Pilih tahapan ujian resmi dan unggah bundel naskah serta berkas persyaratan.
              @endif
            @endif
          </p>
        </div>

        <div class="card-body p-3 p-md-4">
          <form action="{{ route('ujian.store') }}" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-3" style="font-size: 0.8125rem;">
            @csrf
            <input type="hidden" name="tugas_akhir_id" value="{{ $myTugasAkhir->id }}">

            <div class="row g-3">
              <div class="col-12 col-md-6">
                @if ($isSemproFlow)
                  <label class="form-label fw-semibold text-secondary small mb-1">Tahap Ujian</label>
                  <input type="hidden" name="jenis_ujian" value="{{ \App\Models\UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL }}">
                  <div class="form-control form-control-sm bg-light">Seminar Proposal (Sempro)</div>
                @elseif ($isTa1Flow)
                  <label class="form-label fw-semibold text-secondary small mb-1">Tahap Ujian</label>
                  <input type="hidden" name="jenis_ujian" value="{{ \App\Models\UjianTa::JENIS_UJIAN_TA_1 }}">
                  <div class="form-control form-control-sm bg-light">Seminar TA 1</div>
                @elseif ($isSemhasFlow)
                  <label class="form-label fw-semibold text-secondary small mb-1">Tahap Ujian</label>
                  <input type="hidden" name="jenis_ujian" value="{{ \App\Models\UjianTa::JENIS_UJIAN_SEMHAS }}">
                  <div class="form-control form-control-sm bg-light">Seminar Hasil (Semhas)</div>
                @else
                  <label class="form-label fw-semibold text-secondary small mb-1">Pilih Tahap Ujian Resmi</label>
                  <select name="jenis_ujian" required class="form-select form-select-sm">
                    <option value="seminar_proposal" {{ ($myUjian && $myUjian->jenis_ujian === 'seminar_proposal') ? 'selected' : '' }}>1. Seminar Proposal (BAB 1–3)</option>
                    <option value="seminar_ta_1" {{ (!$myUjian || $myUjian->jenis_ujian === 'seminar_ta_1') ? 'selected' : '' }}>2. Seminar TA 1</option>
                    <option value="seminar_hasil" {{ ($myUjian && $myUjian->jenis_ujian === 'seminar_hasil') ? 'selected' : '' }}>3. Seminar Hasil</option>
                    <option value="seminar_skripsi" {{ ($myUjian && $myUjian->jenis_ujian === 'seminar_skripsi') ? 'selected' : '' }}>4. Seminar Tugas Akhir / Skripsi</option>
                  </select>
                @endif
              </div>

              <div class="col-12 col-md-6">
                <label class="form-label fw-semibold text-secondary small mb-1">Judul Tugas Akhir Terdaftar</label>
                <input type="text" readonly value="{{ $myTugasAkhir->judul }}" class="form-control form-control-sm bg-light text-secondary">
                @if ($myTugasAkhir->anggota && $myTugasAkhir->anggota->isNotEmpty())
                  <div class="mt-1 small text-secondary">
                    Kelompok: <strong class="text-dark">{{ $myTugasAkhir->anggota->pluck('user.name')->implode(', ') }}</strong> ({{ $myTugasAkhir->jumlahAnggota() }} Mahasiswa)
                  </div>
                @endif
              </div>
            </div>

            <div>
              <label class="form-label fw-semibold text-secondary small mb-1">
                @if ($isSemproFlow)
                  Unggah Proposal Formal Sempro beserta berkas persyaratan (PDF/ZIP/RAR, maks 35MB)
                @elseif ($isTa1Flow)
                  Unggah Laporan TA 1 beserta berkas persyaratan (PDF/ZIP/RAR, maks 35MB)
                @elseif ($isSemhasFlow)
                  Unggah Naskah Seminar Hasil beserta berkas persyaratan (PDF/ZIP/RAR, maks 35MB)
                @else
                  Unggah Bundel Persyaratan (Naskah, Form Siap Maju yang disetujui pembimbing, Bukti Logbook - PDF/ZIP, maks 35MB)
                @endif
              </label>
              <input type="file" name="file_persyaratan" required accept=".pdf,.zip,.rar" class="form-control form-control-sm">
            </div>

            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="konfirmasi_persetujuan_pembimbing" value="1" id="konfirmasi_persetujuan_pembimbing" required>
              <label class="form-check-label small text-secondary" for="konfirmasi_persetujuan_pembimbing">
                Saya menyertakan Form Siap Maju dengan persetujuan pembimbing dalam bundel persyaratan.
              </label>
            </div>

            <div class="d-flex justify-content-end pt-2">
              <button type="submit" @disabled($myUjian && $myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan' && $myUjian->pengajuan_ulang_setelah?->isFuture()) class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
                <i class="bi bi-send"></i>
                <span>
                  @if ($myUjian && $myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan')
                    @if ($isSemproFlow)
                      Kirim Ulang Proposal Formal Sempro
                    @elseif ($isTa1Flow)
                      Kirim Ulang Laporan TA 1
                    @elseif ($isSemhasFlow)
                      Kirim Ulang Naskah Semhas
                    @else
                      Kirim Ulang Form Siap Maju
                    @endif
                  @elseif ($myUjian && $myUjian->status_dokumen === 'berkas_kurang')
                    @if ($isSemproFlow)
                      Kirim Ulang Proposal Formal Sempro
                    @elseif ($isTa1Flow)
                      Kirim Ulang Laporan TA 1
                    @elseif ($isSemhasFlow)
                      Kirim Ulang Naskah Semhas
                    @else
                      Kirim Ulang Pendaftaran Ujian
                    @endif
                  @elseif ($isSemproFlow)
                    Kirim Proposal Formal ke Koordinator TA
                  @elseif ($isTa1Flow)
                    Kirim Laporan TA 1 ke Koordinator TA
                  @elseif ($isSemhasFlow)
                    Kirim Naskah Semhas ke Koordinator TA
                  @else
                    Kirim Pendaftaran Ujian ke Koordinator TA
                  @endif
                </span>
              </button>
            </div>
            @if ($myUjian && $myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan' && $myUjian->pengajuan_ulang_setelah?->isFuture())
              <p class="text-secondary small text-end mb-0">
                Pengajuan ulang dibuka {{ $myUjian->pengajuan_ulang_setelah->format('d M Y H:i') }}.
              </p>
            @endif
          </form>
        </div>
      </div>
    @endif

    </div>
  </div>

  @if (!auth()->user()->isMahasiswa() && isset($allUjian))
  <!-- ================================================================= -->
  <!-- TAB 2: KOORDINATOR TA (VERIFIKASI BERKAS PENDAFTARAN) -->
  <!-- ================================================================= -->
  @if (auth()->user()->isKoordinator())
  <div x-show="activeTab === 'koordinator'" x-cloak>
    <div class="d-flex flex-column gap-3">
    <div class="card shadow-sm border-light-subtle">
      <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold text-dark mb-0">Verifikasi Berkas Pendaftaran Ujian (Wewenang Koordinator TA)</h2>
        <p class="text-secondary small mb-0">Koordinator TA memeriksa Form Siap Maju berdasarkan persetujuan pembimbing serta kelengkapan berkas sebelum diteruskan ke BAAK.</p>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Mahasiswa & NIM</th>
              <th class="py-2.5 px-3">Jenis Ujian</th>
              <th class="py-2.5 px-3">Bundel Berkas</th>
              <th class="py-2.5 px-3">Form Siap Maju / Status Dokumen</th>
              <th class="py-2.5 px-3 text-end">Aksi Koordinator</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($allUjian as $item)
              @php
                $isRowPembimbing = isset($currentDosenProfileId) && $currentDosenProfileId && in_array(
                    (int) $currentDosenProfileId,
                    [(int) $item->tugasAkhir->dosen_pembimbing_1_id, (int) $item->tugasAkhir->dosen_pembimbing_2_id],
                    true
                );
              @endphp
              <tr class="{{ $item->status_dokumen === 'menunggu_verifikasi' ? 'table-warning' : '' }}">
                <td class="px-3 py-3">
                  @if ($item->tugasAkhir->anggota && $item->tugasAkhir->anggota->isNotEmpty())
                    <div class="d-flex flex-column gap-1">
                      <div class="d-flex flex-wrap gap-1">
                        @foreach ($item->tugasAkhir->anggota as $member)
                          <span class="badge bg-light text-dark border">
                            <span class="fw-semibold">{{ $member->user->name ?? '-' }}</span>
                            <span class="text-secondary">({{ $member->nim }})</span>
                          </span>
                        @endforeach
                      </div>
                      <span class="text-secondary small">{{ $item->tugasAkhir->prodi ?? '-' }} · {{ $item->tugasAkhir->jumlahAnggota() }} Mahasiswa</span>
                    </div>
                  @else
                    <p class="fw-bold text-dark mb-0">{{ $item->tugasAkhir->mahasiswa->user->name ?? '-' }}</p>
                    <p class="text-secondary small mb-0">{{ $item->tugasAkhir->mahasiswa->nim ?? '-' }} · {{ $item->tugasAkhir->prodi ?? '-' }}</p>
                  @endif
                  <div class="d-flex flex-wrap align-items-center gap-1.5 mt-1.5">
                    <span class="badge {{ $isRowPembimbing ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-light text-secondary border' }}" style="font-size: 0.6875rem;">
                      {{ $isRowPembimbing ? 'Peran Anda: Koordinator & Pembimbing' : 'Peran Anda: Koordinator TA' }}
                    </span>
                    <span class="text-secondary small">
                      Pembimbing: {{ $item->tugasAkhir->pembimbing1->user->name ?? '-' }}@if ($item->tugasAkhir->pembimbing2), {{ $item->tugasAkhir->pembimbing2->user->name }}@endif
                    </span>
                  </div>
                </td>
                <td class="px-3 py-3 text-nowrap">
                  <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $item->jenis_ujian_label }}</span>
                </td>
                <td class="px-3 py-3 text-nowrap">
                  <a href="{{ asset('storage/' . $item->file_persyaratan) }}" target="_blank" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1">
                    <i class="bi bi-file-earmark-arrow-down text-primary"></i>
                    <span>Unduh Berkas</span>
                  </a>
                </td>
                <td class="px-3 py-3 text-nowrap">
                  @if ($item->status_dokumen === 'berkas_lengkap')
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Lengkap & Valid</span>
                  @elseif ($item->status_dokumen === 'berkas_kurang')
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Kurang Lengkap</span>
                  @else
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Menunggu Verifikasi</span>
                  @endif

                  @if ($item->catatan_verifikasi_ta)
                    <div class="text-secondary small mt-1 text-truncate" style="max-width: 200px;" title="{{ $item->catatan_verifikasi_ta }}">
                      <i class="bi bi-chat-left-text me-1"></i>{{ $item->catatan_verifikasi_ta }}
                    </div>
                  @endif
                  <div class="small mt-1">
                    <span class="badge {{ $item->status_persetujuan_pembimbing === 'diizinkan' ? 'bg-success-subtle text-success' : ($item->status_persetujuan_pembimbing === 'tidak_diizinkan' ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning-emphasis') }}">
                      {{ $item->status_persetujuan_pembimbing === 'diizinkan' ? 'Siap dijadwalkan' : ($item->status_persetujuan_pembimbing === 'tidak_diizinkan' ? 'Belum diizinkan' : 'Menunggu izin pembimbing') }}
                    </span>
                    <span class="text-secondary">Batch {{ $item->batch_pengajuan }}</span>
                  </div>
                  @if ($item->catatan_persetujuan_pembimbing)
                    <div class="text-secondary small mt-1 text-truncate" style="max-width: 200px;" title="{{ $item->catatan_persetujuan_pembimbing }}">
                      <i class="bi bi-chat-left-text me-1"></i>{{ $item->catatan_persetujuan_pembimbing }}
                    </div>
                  @endif
                </td>
                <td class="px-3 py-3 text-end text-nowrap">
                  @if (auth()->user()->isKoordinator())
                    <button @click="openVerify({{ $item->toJson() }})" class="btn btn-dark btn-sm">
                      Verifikasi Dokumen
                    </button>
                  @else
                    <span class="text-secondary small fst-italic">Khusus Koordinator TA</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="py-4 text-center text-secondary">Belum ada antrean berkas ujian.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
    </div>
  </div>
  @elseif (auth()->user()->isDosen())
  <!-- ================================================================= -->
  <!-- TAB 2B: DOSEN PEMBIMBING (PERSETUJUAN FORM SIAP MAJU) -->
  <!-- ================================================================= -->
  <div x-show="activeTab === 'pembimbing'" x-cloak>
    <div class="d-flex flex-column gap-3">
      <div class="card shadow-sm border-light-subtle">
        <div class="card-header bg-white py-3">
          <h2 class="h6 fw-bold text-dark mb-0">Persetujuan Form Siap Maju (Dosen Pembimbing)</h2>
          <p class="text-secondary small mb-0">Berikan izin atau catatan revisi Form Siap Maju untuk mahasiswa bimbingan Anda sebelum penjadwalan BAAK.</p>
        </div>

        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
            <thead class="table-light">
              <tr>
                <th class="py-2.5 px-3">Mahasiswa &amp; NIM</th>
                <th class="py-2.5 px-3">Jenis Ujian</th>
                <th class="py-2.5 px-3">Bundel Berkas</th>
                <th class="py-2.5 px-3">Status Form Siap Maju</th>
                <th class="py-2.5 px-3 text-end">Aksi Pembimbing</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($allUjian as $item)
                <tr class="{{ $item->status_persetujuan_pembimbing === 'menunggu_verifikasi' ? 'table-warning' : '' }}">
                  <td class="px-3 py-3">
                    @if ($item->tugasAkhir->anggota && $item->tugasAkhir->anggota->isNotEmpty())
                      <div class="d-flex flex-column gap-1">
                        <div class="d-flex flex-wrap gap-1">
                          @foreach ($item->tugasAkhir->anggota as $member)
                            <span class="badge bg-light text-dark border">
                              <span class="fw-semibold">{{ $member->user->name ?? '-' }}</span>
                              <span class="text-secondary">({{ $member->nim }})</span>
                            </span>
                          @endforeach
                        </div>
                        <span class="text-secondary small">{{ $item->tugasAkhir->prodi ?? '-' }} · {{ $item->tugasAkhir->jumlahAnggota() }} Mahasiswa</span>
                      </div>
                    @else
                      <p class="fw-bold text-dark mb-0">{{ $item->tugasAkhir->mahasiswa->user->name ?? '-' }}</p>
                      <p class="text-secondary small mb-0">{{ $item->tugasAkhir->mahasiswa->nim ?? '-' }}</p>
                    @endif
                  </td>
                  <td class="px-3 py-3 text-nowrap">
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $item->jenis_ujian_label }}</span>
                  </td>
                  <td class="px-3 py-3 text-nowrap">
                    <a href="{{ asset('storage/' . $item->file_persyaratan) }}" target="_blank" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1">
                      <i class="bi bi-file-earmark-arrow-down text-primary"></i>
                      <span>Unduh Berkas</span>
                    </a>
                  </td>
                  <td class="px-3 py-3 text-nowrap">
                    <span class="badge {{ $item->status_persetujuan_pembimbing === 'diizinkan' ? 'bg-success-subtle text-success' : ($item->status_persetujuan_pembimbing === 'tidak_diizinkan' ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning-emphasis') }}">
                      {{ $item->status_persetujuan_pembimbing === 'diizinkan' ? 'Diizinkan Pembimbing' : ($item->status_persetujuan_pembimbing === 'tidak_diizinkan' ? 'Tidak Diizinkan' : 'Menunggu izin pembimbing') }}
                    </span>
                    @if ($item->catatan_persetujuan_pembimbing)
                      <div class="text-secondary small mt-1 text-truncate" style="max-width: 220px;" title="{{ $item->catatan_persetujuan_pembimbing }}">
                        <i class="bi bi-chat-left-text me-1"></i>{{ $item->catatan_persetujuan_pembimbing }}
                      </div>
                    @endif
                  </td>
                  <td class="px-3 py-3 text-end text-nowrap">
                    <button @click="openVerify({{ $item->toJson() }})" class="btn btn-dark btn-sm">
                      Proses Persetujuan
                    </button>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="py-4 text-center text-secondary">Belum ada pengajuan ujian dari mahasiswa bimbingan Anda.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  @endif

  <!-- ================================================================= -->
  <!-- TAB 3: BAAK (JADWAL, 2 PENGUJI & FASILITAS RUANGAN) -->
  <!-- ================================================================= -->
  @if (auth()->user()->isBaak())
  <div x-show="activeTab === 'baak'" x-cloak>
    <div class="d-flex flex-column gap-3">
    <div class="card shadow-sm border-light-subtle">
      <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold text-dark mb-0">Penetapan Tanggal, Tim Penguji & Fasilitas Ruangan (BAAK IT Del)</h2>
        <p class="text-secondary small mb-0">BAAK menetapkan tanggal pelaksanaan ujian, menunjuk 2 Dosen Penguji, alokasi ruang sidang, dan link Zoom.</p>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Mahasiswa & Jenis Ujian</th>
              <th class="py-2.5 px-3">Tgl Ujian</th>
              <th class="py-2.5 px-3">Tim Dosen Penguji</th>
              <th class="py-2.5 px-3">Ruangan & Jam</th>
              <th class="py-2.5 px-3">Link Zoom</th>
              <th class="py-2.5 px-3 text-end">Aksi BAAK</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($allUjian->where('status_dokumen', 'berkas_lengkap')->where('status_persetujuan_pembimbing', 'diizinkan') as $item)
              @php
                $needsBaakSetup = ! $item->tanggal_ujian || ! $item->dosen_penguji_1_id || ! $item->dosen_penguji_2_id || ! $item->ruangan;
              @endphp
              <tr class="{{ $needsBaakSetup ? 'table-warning' : '' }}">
                <td class="px-3 py-3">
                  @if ($item->tugasAkhir->anggota && $item->tugasAkhir->anggota->isNotEmpty())
                    <div class="d-flex flex-column gap-1">
                      <div class="d-flex flex-wrap gap-1">
                        @foreach ($item->tugasAkhir->anggota as $member)
                          <span class="badge bg-light text-dark border">
                            <span class="fw-semibold">{{ $member->user->name ?? '-' }}</span>
                            <span class="text-secondary">({{ $member->nim }})</span>
                          </span>
                        @endforeach
                      </div>
                      <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle align-self-start">{{ $item->jenis_ujian_label }}</span>
                    </div>
                  @else
                    <p class="fw-bold text-dark mb-0">{{ $item->tugasAkhir->mahasiswa->user->name ?? '-' }}</p>
                    <p class="text-secondary small mb-0">{{ $item->tugasAkhir->mahasiswa->nim ?? '-' }}</p>
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle mt-1">{{ $item->jenis_ujian_label }}</span>
                  @endif
                </td>
                <td class="px-3 py-3 text-nowrap">
                  @if ($item->tanggal_ujian)
                    <span class="fw-bold text-dark">{{ $item->tanggal_ujian->format('d M Y') }}</span>
                  @else
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Belum Ditetapkan</span>
                  @endif
                </td>
                <td class="px-3 py-3 text-nowrap">
                  @if ($item->penguji1 && $item->penguji2)
                    <div class="small">
                      <div><strong class="text-secondary">P1:</strong> <span class="text-dark">{{ $item->penguji1->user->name }}</span></div>
                      <div><strong class="text-secondary">P2:</strong> <span class="text-dark">{{ $item->penguji2->user->name }}</span></div>
                    </div>
                  @else
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Wajib 2 Penguji</span>
                  @endif
                </td>
                <td class="px-3 py-3 text-nowrap">
                  @if ($item->ruangan)
                    <p class="fw-semibold text-dark mb-0">{{ $item->ruangan }}</p>
                    <p class="text-secondary small mb-0">{{ $item->jam_mulai ? substr($item->jam_mulai, 0, 5) . ' - ' . substr($item->jam_selesai, 0, 5) . ' WIB' : '-' }}</p>
                  @else
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Siap Dijadwalkan</span>
                  @endif
                </td>
                <td class="px-3 py-3 text-nowrap">
                  @if ($item->link_zoom)
                    <a href="{{ $item->link_zoom }}" target="_blank" class="small text-primary text-decoration-none fw-semibold">
                      <i class="bi bi-camera-video me-1"></i>Buka Zoom
                    </a>
                  @else
                    <span class="text-secondary small">-</span>
                  @endif
                </td>
                <td class="px-3 py-3 text-end text-nowrap">
                  @if (auth()->user()->isBaak())
                    <button @click="openSchedule({{ $item->toJson() }})" class="btn btn-dark btn-sm">
                      {{ $needsBaakSetup ? 'Atur Jadwal & Penguji' : 'Ubah Fasilitas' }}
                    </button>
                  @else
                    <span class="text-secondary small fst-italic">Khusus BAAK</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="py-4 text-center text-secondary">Belum ada berkas berstatus lengkap yang siap dialokasikan oleh BAAK.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
    </div>
  </div>
  @endif

  <!-- ================================================================= -->
  <!-- TAB 4: TEACHING ASSISTANT / PANTAUAN STAF (READ-ONLY) -->
  <!-- ================================================================= -->
  <div x-show="activeTab === 'ta'" x-cloak>
    <div class="d-flex flex-column gap-3">
    <div class="card shadow-sm border-light-subtle">
      <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold text-dark mb-0">Monitoring Jadwal &amp; Status Seminar TA</h2>
        <p class="text-secondary small mb-0">Daftar status verifikasi berkas, tanggal pelaksanaan, dan ruangan seminar seluruh mahasiswa FITE (Read-only).</p>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Mahasiswa & NIM</th>
              <th class="py-2.5 px-3">Jenis Ujian</th>
              <th class="py-2.5 px-3">Status Siap Maju & Berkas</th>
              <th class="py-2.5 px-3">Tanggal Pelaksanaan</th>
              <th class="py-2.5 px-3">Ruangan Ujian</th>
              <th class="py-2.5 px-3 text-end">Status Ujian</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($allUjian as $item)
              <tr>
                <td class="px-3 py-3">
                  @if ($item->tugasAkhir->anggota && $item->tugasAkhir->anggota->isNotEmpty())
                    <div class="d-flex flex-column gap-1">
                      <div class="d-flex flex-wrap gap-1">
                        @foreach ($item->tugasAkhir->anggota as $member)
                          <span class="badge bg-light text-dark border">
                            <span class="fw-semibold">{{ $member->user->name ?? '-' }}</span>
                            <span class="text-secondary">({{ $member->nim }})</span>
                          </span>
                        @endforeach
                      </div>
                      <span class="text-secondary small">{{ $item->tugasAkhir->prodi ?? '-' }} · {{ $item->tugasAkhir->jumlahAnggota() }} Mahasiswa</span>
                    </div>
                  @else
                    <p class="fw-bold text-dark mb-0">{{ $item->tugasAkhir->mahasiswa->user->name ?? '-' }}</p>
                    <p class="text-secondary small mb-0">{{ $item->tugasAkhir->mahasiswa->nim ?? '-' }}</p>
                  @endif
                </td>
                <td class="px-3 py-3 text-nowrap">
                  <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $item->jenis_ujian_label }}</span>
                </td>
                <td class="px-3 py-3 text-nowrap">
                  @if ($item->status_dokumen === 'berkas_lengkap')
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Lengkap & Valid</span>
                  @elseif ($item->status_dokumen === 'berkas_kurang')
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Kurang Lengkap</span>
                  @else
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Menunggu Verifikasi</span>
                  @endif
                  <div class="small mt-1">
                    <span class="badge {{ $item->status_persetujuan_pembimbing === 'diizinkan' ? 'bg-success-subtle text-success' : ($item->status_persetujuan_pembimbing === 'tidak_diizinkan' ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning-emphasis') }}">
                      {{ $item->status_persetujuan_pembimbing === 'diizinkan' ? 'Form Siap Maju diizinkan' : ($item->status_persetujuan_pembimbing === 'tidak_diizinkan' ? 'Belum diizinkan' : 'Menunggu izin') }}
                    </span>
                    <span class="text-secondary">Batch {{ $item->batch_pengajuan }}</span>
                  </div>

                  @if ($item->catatan_verifikasi_ta)
                    <div class="text-secondary small mt-1 text-truncate" style="max-width: 200px;" title="{{ $item->catatan_verifikasi_ta }}">
                      <i class="bi bi-chat-left-text me-1"></i>{{ $item->catatan_verifikasi_ta }}
                    </div>
                  @endif
                </td>
                <td class="px-3 py-3 text-nowrap">
                  {{ $item->tanggal_ujian ? $item->tanggal_ujian->format('d M Y') : '-' }}
                </td>
                <td class="px-3 py-3 text-nowrap">
                  {{ $item->ruangan ?? '-' }}
                </td>
                <td class="px-3 py-3 text-end text-nowrap">
                  <span class="badge bg-light text-dark border text-capitalize">{{ $item->status_ujian }}</span>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="py-4 text-center text-secondary">Belum ada data pendaftaran ujian.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
    </div>
  </div>
  @endif

  @if (auth()->user()->isKoordinator() || auth()->user()->isDosen())
  <!-- MODAL: VERIFIKASI DOKUMEN & PERSETUJUAN PEMBIMBING -->
  <div x-show="verifyModalOpen" x-cloak class="modal-backdrop-custom">
    <div class="modal-dialog modal-dialog-centered w-100 mx-3" style="max-width: 520px;" @click.away="verifyModalOpen = false">
      <div class="modal-content bg-white shadow-lg border-0 rounded-3">
        
        <div class="modal-header border-bottom py-3 px-4">
          <div>
            <h5 class="modal-title fs-6 fw-bold text-dark mb-0">
              <template x-if="isPembimbingSelected() && {{ auth()->user()->isKoordinator() ? 'true' : 'false' }}">
                <span>Verifikasi Berkas &amp; Persetujuan Pembimbing</span>
              </template>
              <template x-if="!isPembimbingSelected() && {{ auth()->user()->isKoordinator() ? 'true' : 'false' }}">
                <span>Verifikasi Berkas Ujian (Koordinator TA)</span>
              </template>
              <template x-if="{{ auth()->user()->isKoordinator() ? 'false' : 'true' }}">
                <span>Persetujuan Form Siap Maju (Pembimbing)</span>
              </template>
            </h5>
            <p class="text-secondary small mb-0">
              <span x-show="!isPembimbingSelected()">Anda hanya berperan sebagai Koordinator TA pada tim ini.</span>
              <span x-show="isPembimbingSelected() && {{ auth()->user()->isKoordinator() ? 'true' : 'false' }}">Anda berperan sebagai Koordinator TA sekaligus Dosen Pembimbing tim ini.</span>
              <span x-show="isPembimbingSelected() && {{ auth()->user()->isKoordinator() ? 'false' : 'true' }}">Wewenang Dosen Pembimbing untuk menyetujui Form Siap Maju.</span>
            </p>
          </div>
          <button type="button" class="btn-close" @click="verifyModalOpen = false"></button>
        </div>

        <template x-if="selectedUjian">
          <form :action="'/ujian/' + selectedUjian.id + '/verifikasi'" method="POST">
            @csrf
            @method('PATCH')

            <div class="modal-body p-4 d-flex flex-column gap-3" style="font-size: 0.8125rem; max-height: 75vh; overflow-y: auto;">
              <!-- Keputusan Form Siap Maju: editable HANYA jika user adalah Dosen Pembimbing tim ini -->
              <template x-if="isPembimbingSelected()">
                <div class="d-flex flex-column gap-3">
                  <div>
                    <label class="form-label fw-semibold text-secondary small mb-2">Keputusan Form Siap Maju (Persetujuan Pembimbing)</label>
                    <div class="d-flex gap-2">
                      <label class="btn btn-outline-success btn-sm flex-fill d-flex align-items-center justify-content-center gap-2 py-2 cursor-pointer">
                        <input type="radio" name="status_persetujuan_pembimbing" value="diizinkan" :checked="selectedUjian?.status_persetujuan_pembimbing !== 'tidak_diizinkan'" class="form-check-input mt-0">
                        <span class="fw-semibold">Diizinkan</span>
                      </label>
                      <label class="btn btn-outline-danger btn-sm flex-fill d-flex align-items-center justify-content-center gap-2 py-2 cursor-pointer">
                        <input type="radio" name="status_persetujuan_pembimbing" value="tidak_diizinkan" :checked="selectedUjian?.status_persetujuan_pembimbing === 'tidak_diizinkan'" class="form-check-input mt-0">
                        <span class="fw-semibold">Tidak Diizinkan</span>
                      </label>
                    </div>
                  </div>

                  <div>
                    <label class="form-label fw-semibold text-secondary small mb-1">Feedback Pembimbing / Catatan Form Siap Maju</label>
                    <textarea name="catatan_persetujuan_pembimbing" rows="3" placeholder="Wajib diisi jika form belum diizinkan; jelaskan feedback dan perbaikan yang diperlukan..." class="form-control form-control-sm" :value="selectedUjian?.catatan_persetujuan_pembimbing ?? ''"></textarea>
                    <div class="form-text">Jika tidak diizinkan, mahasiswa dapat mengajukan ulang setelah 1 minggu.</div>
                  </div>
                </div>
              </template>

              <!-- Read-only jika Koordinator BUKAN Dosen Pembimbing tim ini -->
              <template x-if="!isPembimbingSelected()">
                <div class="p-3 rounded border bg-light d-flex flex-column gap-1.5">
                  <div class="d-flex align-items-center justify-content-between gap-2">
                    <span class="fw-semibold text-dark small">Keputusan Form Siap Maju (Persetujuan Pembimbing)</span>
                    <span class="badge"
                          :class="selectedUjian?.status_persetujuan_pembimbing === 'diizinkan'
                            ? 'bg-success-subtle text-success border border-success-subtle'
                            : (selectedUjian?.status_persetujuan_pembimbing === 'tidak_diizinkan'
                              ? 'bg-danger-subtle text-danger border border-danger-subtle'
                              : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle')"
                          x-text="selectedUjian?.status_persetujuan_pembimbing === 'diizinkan'
                            ? 'Diizinkan Pembimbing'
                            : (selectedUjian?.status_persetujuan_pembimbing === 'tidak_diizinkan'
                              ? 'Tidak Diizinkan'
                              : 'Menunggu izin pembimbing')">
                    </span>
                  </div>
                  <div class="text-secondary small">
                    Pembimbing tim:
                    <strong class="text-dark" x-text="selectedUjian?.tugas_akhir?.pembimbing1?.user?.name || '-'"></strong><template x-if="selectedUjian?.tugas_akhir?.pembimbing2?.user?.name"><span> &amp; <strong class="text-dark" x-text="selectedUjian.tugas_akhir.pembimbing2.user.name"></strong></span></template>
                  </div>
                  <template x-if="selectedUjian?.catatan_persetujuan_pembimbing">
                    <div class="text-secondary small border-top pt-1.5 mt-1">
                      <strong class="text-dark">Catatan Pembimbing:</strong>
                      <span x-text="selectedUjian.catatan_persetujuan_pembimbing"></span>
                    </div>
                  </template>
                  <div class="text-secondary small fst-italic mt-0.5">
                    <i class="bi bi-lock me-1"></i>Keputusan Form Siap Maju hanya dapat diisi oleh Dosen Pembimbing tim ini.
                  </div>
                </div>
              </template>

              @if (auth()->user()->isKoordinator())
              <div>
                <label class="form-label fw-semibold text-secondary small mb-2">Keputusan Kelengkapan Berkas</label>
                <div class="d-flex gap-2">
                  <label class="btn btn-outline-success btn-sm flex-fill d-flex align-items-center justify-content-center gap-2 py-2 cursor-pointer">
                    <input type="radio" name="status_dokumen" value="berkas_lengkap" :checked="selectedUjian?.status_dokumen !== 'berkas_kurang'" class="form-check-input mt-0">
                    <span class="fw-semibold">Lengkap & Valid</span>
                  </label>
                  <label class="btn btn-outline-danger btn-sm flex-fill d-flex align-items-center justify-content-center gap-2 py-2 cursor-pointer">
                    <input type="radio" name="status_dokumen" value="berkas_kurang" :checked="selectedUjian?.status_dokumen === 'berkas_kurang'" class="form-check-input mt-0">
                    <span class="fw-semibold">Kurang Lengkap</span>
                  </label>
                </div>
              </div>

              <div>
                <label class="form-label fw-semibold text-secondary small mb-1">Catatan Tambahan Koordinator TA</label>
                <textarea name="catatan_verifikasi_ta" rows="3" placeholder="Tuliskan catatan evaluasi atau kekurangan berkas untuk mahasiswa..." class="form-control form-control-sm" :value="selectedUjian?.catatan_verifikasi_ta ?? ''"></textarea>
              </div>
              @endif
            </div>

            <div class="modal-footer border-top py-2 px-4 d-flex justify-content-end gap-2">
              <button type="button" @click="verifyModalOpen = false" class="btn btn-outline-secondary btn-sm">Batal</button>
              <button type="submit" class="btn btn-dark btn-sm">Simpan Verifikasi</button>
            </div>
          </form>
        </template>

      </div>
    </div>
  </div>
  @endif

  @if (auth()->user()->isBaak())
  <!-- MODAL: ATUR TANGGAL, 2 PENGUJI & FASILITAS (BAAK) -->
  <div x-show="scheduleModalOpen" x-cloak class="modal-backdrop-custom">
    <div class="modal-dialog modal-dialog-centered w-100 mx-3" style="max-width: 540px;" @click.away="scheduleModalOpen = false">
      <div class="modal-content bg-white shadow-lg border-0 rounded-3">
        
        <div class="modal-header border-bottom py-3 px-4">
          <div>
            <h5 class="modal-title fs-6 fw-bold text-dark mb-0">Penetapan Jadwal, Penguji & Fasilitas (BAAK IT Del)</h5>
            <p class="text-secondary small mb-0">BAAK menetapkan tanggal pelaksanaan, 2 dosen penguji berbeda, ruang sidang, dan Zoom</p>
          </div>
          <button type="button" class="btn-close" @click="scheduleModalOpen = false"></button>
        </div>

        <template x-if="selectedUjian">
          <form :action="'/ujian/' + selectedUjian.id + '/jadwal'" method="POST">
            @csrf
            @method('PATCH')

            <div class="modal-body p-4 d-flex flex-column gap-3" style="font-size: 0.8125rem;">
              <div>
                <label class="form-label fw-semibold text-secondary small mb-1">Tanggal Pelaksanaan Ujian <span class="text-danger">*</span></label>
                <input type="date" name="tanggal_ujian" :value="selectedUjian?.tanggal_ujian ? selectedUjian.tanggal_ujian.substring(0, 10) : ''" required class="form-control form-control-sm">
              </div>

              <div class="row g-2">
                <div class="col-6">
                  <label class="form-label fw-semibold text-secondary small mb-1">Dosen Penguji 1 <span class="text-danger">*</span></label>
                  <select name="dosen_penguji_1_id" required class="form-select form-select-sm">
                    <option value="" disabled :selected="!selectedUjian?.dosen_penguji_1_id">-- Pilih Dosen Penguji 1 --</option>
                    @foreach (($dosenList ?? []) as $d)
                      <option value="{{ $d->id }}" :selected="selectedUjian?.dosen_penguji_1_id == {{ $d->id }}">{{ $d->user->name }} ({{ $d->kode_dosen ?? $d->nidn }})</option>
                    @endforeach
                  </select>
                </div>

                <div class="col-6">
                  <label class="form-label fw-semibold text-secondary small mb-1">Dosen Penguji 2 <span class="text-danger">* (Berbeda)</span></label>
                  <select name="dosen_penguji_2_id" required class="form-select form-select-sm">
                    <option value="" disabled :selected="!selectedUjian?.dosen_penguji_2_id">-- Pilih Dosen Penguji 2 --</option>
                    @foreach (($dosenList ?? []) as $d)
                      <option value="{{ $d->id }}" :selected="selectedUjian?.dosen_penguji_2_id == {{ $d->id }}">{{ $d->user->name }} ({{ $d->kode_dosen ?? $d->nidn }})</option>
                    @endforeach
                  </select>
                </div>
              </div>

              <div>
                <label class="form-label fw-semibold text-secondary small mb-1">Ruangan Ujian / Sidang FITE <span class="text-danger">*</span></label>
                <select name="ruangan" required class="form-select form-select-sm">
                  <option value="Ruang Sidang FITE GD 514" :selected="selectedUjian?.ruangan === 'Ruang Sidang FITE GD 514'">Ruang Sidang FITE GD 514</option>
                  <option value="Lab Komputer GD 512" :selected="selectedUjian?.ruangan === 'Lab Komputer GD 512'">Lab Komputer GD 512</option>
                  <option value="Ruang Rapat FITE GD 510" :selected="selectedUjian?.ruangan === 'Ruang Rapat FITE GD 510'">Ruang Rapat FITE GD 510</option>
                </select>
              </div>

              <div class="row g-2">
                <div class="col-6">
                  <label class="form-label fw-semibold text-secondary small mb-1">Jam Mulai <span class="text-danger">*</span></label>
                  <input type="time" name="jam_mulai" :value="selectedUjian?.jam_mulai ? selectedUjian.jam_mulai.substring(0, 5) : '09:00'" required class="form-control form-control-sm">
                </div>
                <div class="col-6">
                  <label class="form-label fw-semibold text-secondary small mb-1">Jam Selesai <span class="text-danger">*</span></label>
                  <input type="time" name="jam_selesai" :value="selectedUjian?.jam_selesai ? selectedUjian.jam_selesai.substring(0, 5) : '11:00'" required class="form-control form-control-sm">
                </div>
              </div>

              <div>
                <label class="form-label fw-semibold text-secondary small mb-1">Link Zoom Meeting (Daring / Hybrid)</label>
                <input type="url" name="link_zoom" :value="selectedUjian?.link_zoom ?? 'https://zoom.us/j/itdel-sidang-fite1'" class="form-control form-control-sm">
              </div>
            </div>

            <div class="modal-footer border-top py-2 px-4 d-flex justify-content-end gap-2">
              <button type="button" @click="scheduleModalOpen = false" class="btn btn-outline-secondary btn-sm">Batal</button>
              <button type="submit" class="btn btn-dark btn-sm">Simpan Jadwal & Fasilitas</button>
            </div>
          </form>
        </template>

      </div>
    </div>
  </div>
  @endif

</div>
@endsection
