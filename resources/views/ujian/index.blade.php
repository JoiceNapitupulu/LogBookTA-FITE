@extends('layouts.app')

@section('title', 'Manajemen Seminar TA')
@section('breadcrumb', 'Seminar TA')

@section('content')
<div class="d-flex flex-column gap-3"
     @ujian-calendar-action.window="handleCalendarAction($event.detail)"
     x-data="{ 
  activeTab: '{{ auth()->user()->isBaak() ? 'baak' : (auth()->user()->isMahasiswa() ? 'mahasiswa' : (auth()->user()->isDosen() ? 'pembimbing' : 'ta')) }}',
  viewMode: 'table',
  currentDosenId: {{ auth()->user()->dosenProfile?->id ?? 'null' }},
  selectedUjian: null,
  verifyModalOpen: false,
  scheduleModalOpen: false,
  resultModalOpen: false,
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
  },
  openResult(item) {
    this.selectedUjian = item;
    this.resultModalOpen = true;
  },
  handleCalendarAction(ev) {
    if (!ev || !ev.action) return;
    if (ev.action.type === 'schedule') {
      this.openSchedule(ev.action.payload);
    } else if (ev.action.type === 'result') {
      this.openResult(ev.action.payload);
    }
  },
  goToRegistrationForm() {
    this.activeTab = 'mahasiswa';
    this.$nextTick(() => {
      const registrationForm = document.getElementById('formulir-pendaftaran-ujian');
      if (registrationForm) {
        registrationForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  }
}">

  @if (auth()->user()->isMahasiswa())
    @include('batch-ta.partials.student-course-header', ['activeStudentTab' => 'ujian'])
  @endif

  <!-- Header Halaman Akademik -->
  <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 pb-3 border-bottom">
    <div class="min-w-0">
      <h1 class="h4 fw-bold text-dark mb-1">Alur Pendaftaran & Manajemen Seminar TA</h1>
      <p class="text-secondary small mb-0">
        @if (auth()->user()->isMahasiswa())
          Daftarkan ujian Tugas Akhir dan pantau status persetujuan serta kelengkapan berkas.
        @elseif (auth()->user()->isDosen())
          Kelola persetujuan Form Siap Maju mahasiswa bimbingan serta pantau proses penjadwalan seminar dan ujian Tugas Akhir.
        @elseif (auth()->user()->isBaak())
          Atur jadwal, jam pelaksanaan, ruangan, dan tautan Zoom untuk ujian Tugas Akhir yang siap dijadwalkan.
        @else
          Pantau jadwal dan status pelaksanaan seminar serta ujian Tugas Akhir.
        @endif
      </p>
    </div>

    <!-- Tab Switcher ala Bootstrap Nav Pills -->
    @if (!auth()->user()->isBaak())
    <div class="nav nav-pills bg-light p-1 rounded border gap-1 flex-nowrap flex-shrink-0 align-self-start align-self-lg-center" style="font-size: 0.8125rem; max-width: 100%; overflow-x: auto;">
      @if (auth()->user()->isMahasiswa())
      <button type="button" @click="goToRegistrationForm()" :class="activeTab === 'mahasiswa' ? 'active bg-white text-dark shadow-sm fw-semibold' : 'text-secondary'" class="nav-link py-1.5 px-3 border-0 d-inline-flex align-items-center gap-1.5 text-nowrap">
        <i class="bi bi-send"></i>
        <span>Pendaftaran Ujian</span>
      </button>
      @endif
      @if (!auth()->user()->isMahasiswa())
        @if (auth()->user()->isDosen())
        <button type="button" @click="activeTab = 'pembimbing'" :class="activeTab === 'pembimbing' ? 'active bg-white text-dark shadow-sm fw-semibold' : 'text-secondary'" class="nav-link py-1.5 px-3 border-0 d-inline-flex align-items-center gap-1.5 text-nowrap">
          <i class="bi bi-person-check"></i>
          <span>Persetujuan Pembimbing</span>
        </button>
        @endif
        <button type="button" @click="activeTab = 'ta'" :class="activeTab === 'ta' ? 'active bg-white text-dark shadow-sm fw-semibold' : 'text-secondary'" class="nav-link py-1.5 px-3 border-0 d-inline-flex align-items-center gap-1.5 text-nowrap">
          <i class="bi bi-eye"></i>
          <span>Monitoring Jadwal &amp; Status</span>
        </button>
      @endif
    </div>
    @endif
  </div>

  @if (auth()->user()->isKoordinator())
    <div class="alert alert-light border border-primary-subtle d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-0" role="alert">
      <div class="d-flex align-items-start gap-2 small">
        <i class="bi bi-info-circle-fill text-primary fs-6 flex-shrink-0 mt-0.5"></i>
        <span class="text-secondary">
          Gunakan tab <strong class="text-dark">Persetujuan Pembimbing</strong> untuk menyetujui Form Siap Maju bimbingan Anda, atau tab <strong class="text-dark">Monitoring Jadwal &amp; Status</strong> untuk menetapkan berita acara hasil ujian. Untuk memantau Form Siap Maju yang telah disetujui pembimbing dan menetapkan 2 Dosen Penguji tetap, buka menu <strong class="text-dark">Ruang &amp; Periode TA</strong>.
        </span>
      </div>
      <a href="{{ route('koordinator.batch-ta.index') }}" class="btn btn-dark btn-sm flex-shrink-0">
        <i class="bi bi-collection"></i>
        <span>Ruang TA</span>
      </a>
    </div>
  @endif

  <!-- ================================================================= -->
  <!-- TAB 1: MAHASISWA TA -->
  <!-- ================================================================= -->
  <div x-show="activeTab === 'mahasiswa'" x-cloak>
    <div class="d-flex flex-column gap-3">
    
    <!-- Status Alur Verifikasi & Riwayat Pendaftaran Ujian (Collapsible) -->
    @php
      $ujianItems = ($myUjianList ?? collect())->isNotEmpty()
          ? $myUjianList
          : collect([$myUjian])->filter()->values();
      $defaultOpenIds = $ujianItems
          ->filter(fn ($u) => $u->status_ujian !== 'lulus' || $u->status_revisi === 'menunggu_revisi')
          ->pluck('id')
          ->map(fn ($id) => (int) $id)
          ->values()
          ->all();
      if ($defaultOpenIds === [] && $ujianItems->isNotEmpty()) {
          $defaultOpenIds = [(int) $ujianItems->first()->id];
      }
    @endphp
    @if ($ujianItems->isNotEmpty())
      <div class="d-flex flex-column gap-3"
           x-data="{
             openIds: @js($defaultOpenIds),
             isOpen(id) { return this.openIds.includes(Number(id)); },
             toggle(id) {
               id = Number(id);
               if (this.isOpen(id)) {
                 this.openIds = this.openIds.filter(item => item !== id);
               } else {
                 this.openIds.push(id);
               }
             }
           }">
        @foreach ($ujianItems as $ujianItem)
          <div class="ecourse-section-card">
            <div class="px-3 px-md-4 py-3 d-flex align-items-center justify-content-between gap-2">
              <div class="d-flex align-items-center gap-2.5 min-w-0">
                <button
                  type="button"
                  class="ecourse-section-toggle"
                  :class="{ 'is-collapsed': !isOpen({{ $ujianItem->id }}) }"
                  :aria-expanded="isOpen({{ $ujianItem->id }}) ? 'true' : 'false'"
                  aria-controls="ujian-card-{{ $ujianItem->id }}"
                  aria-label="Toggle {{ $ujianItem->jenis_ujian_label }}"
                  @click="toggle({{ $ujianItem->id }})">
                  <i class="bi bi-chevron-down"></i>
                </button>
                <div class="d-flex flex-wrap align-items-center gap-2 min-w-0">
                  <h2 class="h6 fw-bold text-dark mb-0" style="cursor: pointer;" @click="toggle({{ $ujianItem->id }})">
                    {{ $ujianItem->jenis_ujian_label }}
                  </h2>
                  @if ($ujianItem->status_ujian === 'lulus')
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Hasil: {{ $ujianItem->hasil_ujian_label }}</span>
                    @if ($ujianItem->nilai_angka !== null || $ujianItem->nilai_huruf)
                      <span class="badge bg-dark text-white">Nilai: {{ $ujianItem->nilai_angka !== null ? number_format($ujianItem->nilai_angka, 1) : '' }} {{ $ujianItem->nilai_huruf ? '(' . $ujianItem->nilai_huruf . ')' : '' }}</span>
                    @endif
                    @if ($ujianItem->is_hasil_terkunci)
                      <span class="badge bg-light text-secondary border"><i class="bi bi-lock-fill me-1"></i>Terkunci</span>
                    @endif
                  @elseif ($ujianItem->status_ujian === 'revisi')
                    <span class="badge {{ $ujianItem->tingkat_revisi === 'mayor' ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}">Hasil: {{ $ujianItem->hasil_ujian_label }}</span>
                  @elseif ($ujianItem->status_ujian === 'tidak_lulus')
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Hasil: {{ $ujianItem->hasil_ujian_label }}</span>
                  @elseif ($ujianItem->status_persetujuan_pembimbing === 'diizinkan')
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Diizinkan Pembimbing</span>
                  @elseif ($ujianItem->status_persetujuan_pembimbing === 'tidak_diizinkan')
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Belum Diizinkan Pembimbing</span>
                  @else
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Menunggu Persetujuan Pembimbing</span>
                  @endif
                </div>
              </div>
            </div>

            <div id="ujian-card-{{ $ujianItem->id }}"
                 class="ecourse-section-body"
                 :class="{ 'is-collapsed': !isOpen({{ $ujianItem->id }}) }">
              <div class="px-3 px-md-4 pb-3 pt-1">
                <div class="alert {{ $ujianItem->status_persetujuan_pembimbing === 'diizinkan' ? 'alert-success' : ($ujianItem->status_persetujuan_pembimbing === 'tidak_diizinkan' ? 'alert-danger' : 'alert-warning') }} py-2 small mb-3">
                  <strong>Form Siap Maju:</strong>
                  @if ($ujianItem->status_persetujuan_pembimbing === 'diizinkan')
                    Diizinkan pembimbing dan siap dilanjutkan ke proses penjadwalan.
                  @elseif ($ujianItem->status_persetujuan_pembimbing === 'tidak_diizinkan')
                    Belum diizinkan pembimbing. Silakan tindak lanjuti feedback dan ajukan ulang
                    @if ($ujianItem->pengajuan_ulang_setelah)
                      setelah {{ $ujianItem->pengajuan_ulang_setelah->format('d M Y H:i') }}.
                    @endif
                  @else
                    Menunggu pemeriksaan Dosen Pembimbing atas persetujuan siap maju.
                  @endif
                  @if ($ujianItem->catatan_persetujuan_pembimbing)
                    <div class="mt-1"><strong>Feedback:</strong> {{ $ujianItem->catatan_persetujuan_pembimbing }}</div>
                  @endif
                </div>

                <div class="row g-2 text-center" style="font-size: 0.75rem;">
                  <!-- Step 1 -->
                  <div class="col-12 col-sm-6 col-md-3">
                    @php
                      $isAllowed = ($ujianItem->status_persetujuan_pembimbing === 'diizinkan');
                      $isDenied = ($ujianItem->status_persetujuan_pembimbing === 'tidak_diizinkan');
                    @endphp
                    <div class="p-3 rounded border {{ $isAllowed ? 'border-success-subtle bg-success-subtle/40' : ($isDenied ? 'border-danger-subtle bg-danger-subtle/40' : 'border-warning-subtle bg-warning-subtle/40') }} h-100 text-start">
                      <span class="{{ $isAllowed ? 'text-success' : ($isDenied ? 'text-danger' : 'text-warning-emphasis') }} fw-bold text-uppercase d-block" style="font-size: 0.65rem;">Langkah 1</span>
                      <p class="fw-bold text-dark mb-1">Form Siap Maju (Pembimbing)</p>
                      <span class="{{ $isAllowed ? 'text-success' : ($isDenied ? 'text-danger' : 'text-warning-emphasis') }} small fw-medium">
                        @if ($isAllowed)
                          <i class="bi bi-check-circle-fill me-0.5"></i> Diizinkan Pembimbing
                        @elseif ($isDenied)
                          <i class="bi bi-x-circle-fill me-0.5"></i> Belum Diizinkan
                        @else
                          <i class="bi bi-clock-history me-0.5"></i> Menunggu Persetujuan Pembimbing
                        @endif
                      </span>
                    </div>
                  </div>

                  <!-- Step 2 -->
                  <div class="col-12 col-sm-6 col-md-3">
                    @php
                      $hasTwoExaminers = ($ujianItem->dosen_penguji_1_id && $ujianItem->dosen_penguji_2_id);
                    @endphp
                    <div class="p-3 rounded border {{ $hasTwoExaminers ? 'border-success-subtle bg-success-subtle/40' : ($isAllowed ? 'border-warning-subtle bg-warning-subtle/40' : 'border-light-subtle bg-light') }} h-100 text-start">
                      <span class="{{ $hasTwoExaminers ? 'text-success' : ($isAllowed ? 'text-warning-emphasis' : 'text-secondary') }} fw-bold text-uppercase d-block" style="font-size: 0.65rem;">Langkah 2</span>
                      <p class="fw-bold text-dark mb-1">Dewan Penguji (Koordinator TA)</p>
                      <span class="{{ $hasTwoExaminers ? 'text-success' : ($isAllowed ? 'text-warning-emphasis' : 'text-secondary') }} small fw-medium">
                        @if ($hasTwoExaminers)
                          <i class="bi bi-check-circle-fill me-0.5"></i> 2 Penguji Tetap
                        @elseif ($isAllowed)
                          <i class="bi bi-clock-history me-0.5"></i> Menunggu Penetapan Koordinator TA
                        @else
                          Menunggu ACC Pembimbing
                        @endif
                      </span>
                      @if ($ujianItem->penguji1 || $ujianItem->penguji2)
                        <div class="mt-2 pt-2 border-top text-secondary small" style="font-size: 0.7rem;">
                          <div><strong>P1:</strong> {{ $ujianItem->penguji1->user->name ?? '-' }}</div>
                          <div><strong>P2:</strong> {{ $ujianItem->penguji2->user->name ?? '-' }}</div>
                        </div>
                      @endif
                    </div>
                  </div>

                  <!-- Step 3 -->
                  <div class="col-12 col-sm-6 col-md-3">
                    @php
                      $siapPenjadwalan = $isAllowed && $hasTwoExaminers;
                    @endphp
                    <div class="p-3 rounded border {{ $ujianItem->tanggal_ujian ? 'border-success-subtle bg-success-subtle/40' : ($siapPenjadwalan ? 'border-light-subtle bg-light' : 'border-light-subtle bg-light') }} h-100 text-start">
                      <span class="{{ $ujianItem->tanggal_ujian ? 'text-success' : 'text-secondary' }} fw-bold text-uppercase d-block" style="font-size: 0.65rem;">Langkah 3</span>
                      <p class="fw-bold text-dark mb-1">Jadwal Ujian (BAAK)</p>
                      <span class="{{ $ujianItem->tanggal_ujian ? 'text-success' : 'text-secondary' }} small fw-medium">
                        {{ $ujianItem->tanggal_ujian ? $ujianItem->tanggal_ujian->format('d M Y') . ' (BAAK)' : ($siapPenjadwalan ? 'Menunggu BAAK' : 'Menunggu penguji tetap') }}
                      </span>
                      @if ($ujianItem->jam_mulai && $ujianItem->jam_selesai)
                        <p class="text-secondary small mt-1 mb-0" style="font-size: 0.7rem;">{{ substr($ujianItem->jam_mulai, 0, 5) }} - {{ substr($ujianItem->jam_selesai, 0, 5) }} WIB</p>
                      @endif
                    </div>
                  </div>

                  <!-- Step 4 -->
                  <div class="col-12 col-sm-6 col-md-3">
                    <div class="p-3 rounded border {{ $ujianItem->ruangan ? 'border-success-subtle bg-success-subtle/40' : 'border-light-subtle bg-light' }} h-100 text-start">
                      <span class="{{ $ujianItem->ruangan ? 'text-success' : 'text-secondary' }} fw-bold text-uppercase d-block" style="font-size: 0.65rem;">Langkah 4</span>
                      <p class="fw-bold text-dark mb-1">Ruang &amp; Fasilitas (BAAK)</p>
                      <span class="{{ $ujianItem->ruangan ? 'text-success' : 'text-secondary' }} small fw-medium">
                        {{ $ujianItem->ruangan ?? 'Menunggu BAAK' }}
                      </span>
                      @if ($ujianItem->link_zoom)
                        <div class="mt-1">
                          <a href="{{ $ujianItem->link_zoom }}" target="_blank" class="small text-primary text-decoration-none fw-semibold">
                            <i class="bi bi-camera-video me-0.5"></i> Tautan Zoom
                          </a>
                        </div>
                      @endif
                    </div>
                  </div>
                </div>

                <!-- Berkas Terkirim -->
                <div class="mt-3 pt-2 border-top d-flex flex-wrap align-items-center gap-2 small">
                  <span class="text-secondary fw-semibold">Berkas Terkirim:</span>
                  @if ($ujianItem->file_persyaratan)
                    <a href="{{ route('ujian.berkas', [$ujianItem, 'naskah']) }}" target="_blank" class="btn btn-outline-dark btn-sm py-0.5 px-2">
                      <i class="bi bi-file-earmark-pdf text-danger me-1"></i>Naskah Utama
                    </a>
                  @endif
                  @if ($ujianItem->link_artefak)
                    <a href="{{ $ujianItem->link_artefak }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm py-0.5 px-2">
                      <i class="bi bi-folder2-open me-1"></i>Folder Artefak
                    </a>
                  @endif
                  @if ($ujianItem->file_bukti_plagiarisme)
                    <a href="{{ route('ujian.berkas', [$ujianItem, 'plagiarisme']) }}" target="_blank" class="btn btn-outline-secondary btn-sm py-0.5 px-2">
                      <i class="bi bi-shield-check me-1"></i>Bukti Similarity / AI
                    </a>
                  @endif
                </div>

                <!-- Callout Catatan Verifikasi / Hasil Sidang -->
                @if ($ujianItem->catatan_verifikasi_ta)
                  <div class="mt-3">
                    @if ($ujianItem->status_dokumen === 'berkas_kurang')
                      <div class="alert alert-danger d-flex align-items-start gap-2.5 mb-0 shadow-xs border-danger-subtle" role="alert">
                        <i class="bi bi-exclamation-triangle-fill fs-5 text-danger shrink-0 mt-0.5"></i>
                        <div class="w-100">
                          <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-1">
                            <strong class="text-danger small">Catatan Verifikasi Koordinator TA</strong>
                            @if ($ujianItem->verifiedByTa)
                              <span class="text-secondary small">
                                Diverifikasi oleh: <strong class="text-dark">{{ $ujianItem->verifiedByTa->name }}</strong>
                              </span>
                            @endif
                          </div>
                          <p class="small text-dark mb-2 lh-base" style="white-space: pre-line;">{{ $ujianItem->catatan_verifikasi_ta }}</p>
                          <div class="small text-danger-emphasis fst-italic border-top border-danger-subtle pt-1.5" style="font-size: 0.75rem;">
                            <i class="bi bi-info-circle me-1"></i> Silakan lengkapi / perbaiki berkas persyaratan sesuai catatan di atas, kemudian kirim ulang pendaftaran melalui formulir di bawah.
                          </div>
                        </div>
                      </div>
                    @elseif ($ujianItem->status_dokumen === 'berkas_lengkap')
                      <div class="alert alert-success d-flex align-items-start gap-2.5 mb-0 shadow-xs border-success-subtle" role="alert">
                        <i class="bi bi-check-circle-fill fs-5 text-success shrink-0 mt-0.5"></i>
                        <div class="w-100">
                          <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-1">
                            <strong class="text-success small">Catatan Verifikasi &amp; Berita Acara Sidang</strong>
                            @if ($ujianItem->verifiedByTa)
                              <span class="text-secondary small">
                                Diverifikasi oleh: <strong class="text-dark">{{ $ujianItem->verifiedByTa->name }}</strong>
                              </span>
                            @endif
                          </div>
                          <p class="small text-dark mb-0 lh-base" style="white-space: pre-line;">{{ $ujianItem->catatan_verifikasi_ta }}</p>
                        </div>
                      </div>
                    @else
                      <div class="alert alert-info d-flex align-items-start gap-2.5 mb-0 shadow-xs border-info-subtle" role="alert">
                        <i class="bi bi-info-circle-fill fs-5 text-primary shrink-0 mt-0.5"></i>
                        <div class="w-100">
                          <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-1">
                            <strong class="text-primary small">Catatan Koordinator TA</strong>
                            @if ($ujianItem->verifiedByTa)
                              <span class="text-secondary small">
                                Oleh: <strong class="text-dark">{{ $ujianItem->verifiedByTa->name }}</strong>
                              </span>
                            @endif
                          </div>
                          <p class="small text-dark mb-0 lh-base" style="white-space: pre-line;">{{ $ujianItem->catatan_verifikasi_ta }}</p>
                        </div>
                      </div>
                    @endif
                  </div>
                @elseif ($ujianItem->status_dokumen === 'berkas_kurang')
                  <div class="mt-3">
                    <div class="alert alert-danger d-flex align-items-start gap-2.5 mb-0 shadow-xs border-danger-subtle" role="alert">
                      <i class="bi bi-exclamation-triangle-fill fs-5 text-danger shrink-0 mt-0.5"></i>
                      <div class="w-100">
                        <strong class="text-danger small d-block mb-1">Berkas Dinyatakan Kurang / Perlu Perbaikan</strong>
                        <p class="small text-dark mb-2">Koordinator TA menyatakan berkas persyaratan belum lengkap atau perlu perbaikan. Silakan periksa kembali kelengkapan naskah dan dokumen, lalu kirim ulang melalui formulir pendaftaran di bawah.</p>
                        @if ($ujianItem->verifiedByTa)
                          <span class="text-secondary small">
                            Diverifikasi oleh: <strong class="text-dark">{{ $ujianItem->verifiedByTa->name }}</strong>
                          </span>
                        @endif
                      </div>
                    </div>
                  </div>
                @endif
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @endif

    @if ($myUjian && $myUjian->status_revisi === 'menunggu_revisi')
      @php
        $revBadge = fn (string $st) => match ($st) {
            'disetujui' => ['label' => 'Disetujui', 'class' => 'bg-success-subtle text-success border border-success-subtle'],
            'perlu_perbaikan' => ['label' => 'Perlu Perbaikan', 'class' => 'bg-danger-subtle text-danger border border-danger-subtle'],
            default => ['label' => 'Menunggu', 'class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
        };
        $bP1 = $revBadge((string) ($myUjian->acc_revisi_penguji_1 ?? 'menunggu'));
        $bP2 = $revBadge((string) ($myUjian->acc_revisi_penguji_2 ?? 'menunggu'));
        $bPemb = $revBadge((string) ($myUjian->acc_revisi_pembimbing ?? 'menunggu'));
        $needsResubmit = ! ($myUjian->file_revisi_mahasiswa || $myUjian->link_revisi_mahasiswa) || $myUjian->hasRevisionRejectedByAnyParty();
      @endphp
      <div class="card border-warning-subtle shadow-sm">
        <div class="card-body p-3">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
            <h2 class="h6 fw-bold text-dark mb-0">Revisi Pasca-{{ $myUjian->jenis_ujian_label }}</h2>
            <span class="badge {{ $myUjian->tingkat_revisi === 'mayor' ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}">
              {{ $myUjian->tingkat_revisi === 'mayor' ? 'Perbaikan Mayor' : 'Perbaikan Minor' }}
            </span>
          </div>
          <p class="small text-secondary mb-2">{{ $myUjian->catatan_revisi_penguji }}</p>

          <div class="d-flex flex-wrap gap-2 mb-2 small">
            <span class="badge {{ $bP1['class'] }}">Penguji 1: {{ $bP1['label'] }}</span>
            <span class="badge {{ $bP2['class'] }}">Penguji 2: {{ $bP2['label'] }}</span>
            <span class="badge {{ $bPemb['class'] }}">Pembimbing: {{ $bPemb['label'] }}</span>
          </div>

          @if ($myUjian->hasRevisionRejectedByAnyParty())
            <div class="alert alert-danger py-2 px-3 small mb-2">
              <strong class="d-block">Terdapat permintaan perbaikan ulang:</strong>
              @if ($myUjian->catatan_revisi_penguji_1 && $myUjian->acc_revisi_penguji_1 === 'perlu_perbaikan')
                <div><strong>Penguji 1:</strong> {{ $myUjian->catatan_revisi_penguji_1 }}</div>
              @endif
              @if ($myUjian->catatan_revisi_penguji_2 && $myUjian->acc_revisi_penguji_2 === 'perlu_perbaikan')
                <div><strong>Penguji 2:</strong> {{ $myUjian->catatan_revisi_penguji_2 }}</div>
              @endif
              @if ($myUjian->catatan_revisi_pembimbing && $myUjian->acc_revisi_pembimbing === 'perlu_perbaikan')
                <div><strong>Pembimbing:</strong> {{ $myUjian->catatan_revisi_pembimbing }}</div>
              @endif
            </div>
          @endif

          @if (! $needsResubmit)
            <div class="d-flex flex-wrap align-items-center gap-2 small">
              <span class="text-dark fw-medium">Berkas perbaikan telah dikirim dan menunggu persetujuan 3 pihak (Penguji 1, Penguji 2, Pembimbing).</span>
              @if ($myUjian->file_revisi_mahasiswa)
                <a href="{{ route('ujian.berkas', [$myUjian, 'revisi']) }}" target="_blank" class="btn btn-outline-dark btn-sm py-0.5 px-2">
                  <i class="bi bi-file-earmark-arrow-down me-1"></i>Lihat Berkas
                </a>
              @endif
              @if ($myUjian->link_revisi_mahasiswa)
                <a href="{{ $myUjian->link_revisi_mahasiswa }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm py-0.5 px-2">
                  <i class="bi bi-box-arrow-up-right me-1"></i>Buka Tautan
                </a>
              @endif
            </div>
          @else
            <form action="{{ route('ujian.revisi.store', $myUjian) }}" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-2">
              @csrf
              <label class="form-label small fw-semibold mb-0">Unggah berkas revisi PDF/DOCX/ZIP atau tautkan dokumen</label>
              <input type="file" name="file_revisi_mahasiswa" accept=".pdf,.docx,.zip" class="form-control form-control-sm">
              <input type="url" name="link_revisi_mahasiswa" placeholder="https://tautan-dokumen-revisi" class="form-control form-control-sm">
              <button type="submit" class="btn btn-dark btn-sm align-self-start">Kirim Revisi</button>
            </form>
          @endif
        </div>
      </div>
    @elseif ($myUjian && $myUjian->status_revisi === 'revisi_disetujui')
      <div class="alert alert-success small mb-0">
        @if ($myUjian->jenis_ujian === \App\Models\UjianTa::JENIS_UJIAN_SIDANG_AKHIR)
          Seluruh pihak menyetujui revisi pasca-sidang. Tugas Akhir Anda berstatus lulus final dan hasil dikunci permanen.
        @else
          Seluruh pihak menyetujui revisi {{ $myUjian->jenis_ujian_label }}. Status ujian naik menjadi LULUS dan dikunci permanen.
        @endif
      </div>
    @endif

    <!-- Formulir Pendaftaran Ujian Baru / Kirim Ulang -->
    @if ($myTugasAkhir && ! $myTugasAkhir->isLulusFinal())
      <div id="formulir-pendaftaran-ujian" class="card shadow-sm border-light-subtle">
        <div class="card-header bg-white py-3">
          <h2 class="h6 fw-bold text-dark mb-0">
            @if ($formStage)
              @if ($myUjian && $myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan')
                Formulir Pengajuan Ulang {{ $formStage['doc_label'] }} · Batch {{ $myUjian->batch_pengajuan + 1 }}
              @elseif ($myUjian && $myUjian->status_dokumen === 'berkas_kurang')
                Formulir Perbaikan Berkas {{ $formStage['doc_label'] }}
              @else
                Formulir {{ $formStage['doc_label'] }}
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
            @if ($formStage)
              @if ($myUjian && $myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan')
                Unggah ulang {{ $formStage['doc_label'] }} beserta berkas persyaratan yang telah diperbaiki. Pengajuan ulang dibuka setelah masa jeda 1 minggu.
              @elseif ($myUjian && $myUjian->status_dokumen === 'berkas_kurang')
                Unggah ulang {{ $formStage['doc_label'] }} dan berkas pendukung sesuai catatan evaluasi Koordinator TA.
              @else
                Unggah {{ $formStage['doc_label'] }} untuk {{ $formStage['full_title'] }}. Berkas disimpan pada pengajuan ujian tahap tersebut.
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
                @if ($formStage)
                  <label class="form-label fw-semibold text-secondary small mb-1">Tahap Ujian</label>
                  <input type="hidden" name="jenis_ujian" value="{{ $formStage['jenis_ujian'] }}">
                  <div class="form-control form-control-sm bg-light">{{ $formStage['full_title'] }}</div>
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
                @if ($formStage)
                  Naskah Utama ({{ $formStage['doc_label'] }} — PDF) <span class="text-danger">*</span>
                @else
                  Naskah Utama (PDF, maks 35MB) <span class="text-danger">*</span>
                @endif
              </label>
              <input type="file" name="file_persyaratan" required accept=".pdf,.zip,.rar" class="form-control form-control-sm">
              <div class="form-text">Format PDF (file ZIP/RAR tetap didukung bila diperlukan).</div>
            </div>

            <div>
              <label class="form-label fw-semibold text-secondary small mb-1">Link Folder Artefak (Google Drive / OneDrive)</label>
              <input type="url" name="link_artefak" value="{{ old('link_artefak') }}" placeholder="https://drive.google.com/drive/folders/..." class="form-control form-control-sm">
              <div class="form-text">Berisi berkas pendukung (.docx, .bib, referensi, slide, video presentasi/demo, paper/poster) sesuai Lampiran A.</div>
            </div>

            <div>
              <label class="form-label fw-semibold text-secondary small mb-1">Bukti Cek Similarity / AI Detector (PDF, Opsional)</label>
              <input type="file" name="file_bukti_plagiarisme" accept=".pdf" class="form-control form-control-sm">
              <div class="form-text">Diverifikasi manual oleh Koordinator TA.</div>
            </div>

            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="konfirmasi_persetujuan_pembimbing" value="1" id="konfirmasi_persetujuan_pembimbing" required>
              <label class="form-check-label small text-secondary" for="konfirmasi_persetujuan_pembimbing">
                Saya menyatakan naskah dan artefak sudah siap diajukan untuk persetujuan Form Siap Maju Dosen Pembimbing.
              </label>
            </div>

            <div class="d-flex justify-content-end pt-2">
              <button type="submit" @disabled($myUjian && $myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan' && $myUjian->pengajuan_ulang_setelah?->isFuture()) class="btn btn-dark btn-sm">
                <i class="bi bi-send"></i>
                <span>
                  @if (($myUjian && $myUjian->status_persetujuan_pembimbing === 'tidak_diizinkan') || ($myUjian && $myUjian->status_dokumen === 'berkas_kurang'))
                    Kirim Ulang
                  @else
                    Kirim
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
    @elseif ($myTugasAkhir && $myTugasAkhir->isLulusFinal())
      <div class="alert alert-success d-flex align-items-center gap-2 mb-0" role="alert">
        <i class="bi bi-patch-check-fill fs-5"></i>
        <div class="small">
          <strong>Selamat!</strong> Seluruh tahapan Seminar dan Sidang Tugas Akhir Anda telah dinyatakan <strong>Lulus Final</strong>.
        </div>
      </div>
    @endif

    </div>
  </div>

  @if (!auth()->user()->isMahasiswa() && isset($allUjian))
  <!-- ================================================================= -->
  <!-- TAB 2: DOSEN PEMBIMBING (PERSETUJUAN FORM SIAP MAJU) -->
  <!-- ================================================================= -->
  @if (auth()->user()->isDosen())
  @php
    $pembimbingList = $pembimbingUjian ?? $allUjian;
  @endphp
  <div x-show="activeTab === 'pembimbing'" x-cloak>
    <div class="d-flex flex-column gap-3">
      <div class="card shadow-sm border-light-subtle">
        <div class="card-header bg-white py-3">
          <h2 class="h6 fw-bold text-dark mb-0">Persetujuan Form Siap Maju (Dosen Pembimbing)</h2>
          <p class="text-secondary small mb-0">Berikan izin atau catatan revisi Form Siap Maju untuk mahasiswa bimbingan Anda lintas periode sebelum penjadwalan BAAK.</p>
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
              @forelse ($pembimbingList as $item)
                @php
                  $currentDosenProfileId = auth()->user()->dosenProfile?->id;
                  $canProcessThis = $item->canBeApprovedBySupervisor($currentDosenProfileId ? (int) $currentDosenProfileId : null);
                  $isDualSup = $item->tugasAkhir?->dosen_pembimbing_1_id && $item->tugasAkhir?->dosen_pembimbing_2_id;
                  $formatSupStatus = static function (?string $status): array {
                      return match ($status) {
                          'diizinkan' => ['label' => 'Diizinkan', 'class' => 'text-success'],
                          'tidak_diizinkan' => ['label' => 'Ditolak', 'class' => 'text-danger'],
                          default => ['label' => 'Menunggu', 'class' => 'text-warning-emphasis'],
                      };
                  };
                @endphp
                <tr class="{{ $canProcessThis ? 'table-warning' : '' }}">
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
                        <span class="text-secondary small">
                          {{ $item->tugasAkhir->prodi ?? '-' }} · {{ $item->tugasAkhir->jumlahAnggota() }} Mahasiswa
                          @if ($item->tugasAkhir->batchTa)
                            · <strong class="text-dark">{{ $item->tugasAkhir->batchTa->nama }}</strong>
                          @endif
                        </span>
                      </div>
                    @else
                      <p class="fw-bold text-dark mb-0">{{ $item->tugasAkhir->mahasiswa->user->name ?? '-' }}</p>
                      <p class="text-secondary small mb-0">
                        {{ $item->tugasAkhir->mahasiswa->nim ?? '-' }}
                        @if ($item->tugasAkhir->batchTa)
                          · <strong class="text-dark">{{ $item->tugasAkhir->batchTa->nama }}</strong>
                        @endif
                      </p>
                    @endif
                  </td>
                  <td class="px-3 py-3 text-nowrap">
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $item->jenis_ujian_label }}</span>
                  </td>
                  <td class="px-3 py-3 text-nowrap">
                    <div class="d-flex flex-column align-items-start gap-1">
                      @if ($item->file_persyaratan)
                        <a href="{{ route('ujian.berkas', [$item, 'naskah']) }}" target="_blank" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1 py-0.5 px-2">
                          <i class="bi bi-file-earmark-arrow-down text-primary"></i>
                          <span>Naskah Utama</span>
                        </a>
                      @endif
                      @if ($item->link_artefak)
                        <a href="{{ $item->link_artefak }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 py-0.5 px-2">
                          <i class="bi bi-folder2-open"></i>
                          <span>Folder Artefak</span>
                        </a>
                      @endif
                      @if ($item->file_bukti_plagiarisme)
                        <a href="{{ route('ujian.berkas', [$item, 'plagiarisme']) }}" target="_blank" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 py-0.5 px-2">
                          <i class="bi bi-shield-check"></i>
                          <span>Bukti Similarity</span>
                        </a>
                      @endif
                    </div>
                  </td>
                  <td class="px-3 py-3 text-nowrap">
                    <span class="badge {{ $item->status_persetujuan_pembimbing === 'diizinkan' ? 'bg-success-subtle text-success' : ($item->status_persetujuan_pembimbing === 'tidak_diizinkan' ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning-emphasis') }}">
                      {{ $item->status_persetujuan_pembimbing === 'diizinkan' ? 'Diizinkan Pembimbing' : ($item->status_persetujuan_pembimbing === 'tidak_diizinkan' ? 'Tidak Diizinkan' : 'Menunggu izin pembimbing') }}
                    </span>
                    @if ($isDualSup)
                      @php
                        $p1Meta = $formatSupStatus($item->persetujuan_pembimbing_1);
                        $p2Meta = $formatSupStatus($item->persetujuan_pembimbing_2);
                      @endphp
                      <div class="text-secondary small mt-1" style="font-size: 0.72rem;">
                        P1: <strong class="{{ $p1Meta['class'] }}">{{ $p1Meta['label'] }}</strong>
                        &middot;
                        P2: <strong class="{{ $p2Meta['class'] }}">{{ $p2Meta['label'] }}</strong>
                      </div>
                    @endif
                    @if ($item->penguji1 && $item->penguji2)
                      <div class="text-secondary small mt-1" style="font-size: 0.72rem;">
                        Penguji: <strong class="text-dark">{{ $item->penguji1->user->name ?? '-' }}</strong>, <strong class="text-dark">{{ $item->penguji2->user->name ?? '-' }}</strong>
                      </div>
                    @endif
                    @if ($item->catatan_persetujuan_pembimbing)
                      <div class="text-secondary small mt-1 text-truncate" style="max-width: 220px;" title="{{ $item->catatan_persetujuan_pembimbing }}">
                        <i class="bi bi-chat-left-text me-1"></i>{{ $item->catatan_persetujuan_pembimbing }}
                      </div>
                    @endif
                  </td>
                  <td class="px-3 py-3 text-end text-nowrap">
                    @if ($canProcessThis)
                      <button @click="openVerify({{ $item->toJson() }})" class="btn btn-dark btn-sm">
                        Proses
                      </button>
                    @elseif ($item->status_ujian === 'lulus' || $item->is_hasil_terkunci)
                      <span class="badge bg-light text-secondary border">Selesai</span>
                    @elseif ($item->status_persetujuan_pembimbing === 'diizinkan')
                      <span class="badge bg-success-subtle text-success border border-success-subtle">Sudah Disetujui</span>
                    @elseif ($item->status_persetujuan_pembimbing === 'tidak_diizinkan')
                      <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Ditolak</span>
                    @else
                      <span class="badge bg-light text-secondary border">Menunggu Pembimbing Lain</span>
                    @endif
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
  <!-- TAB 3: BAAK (JADWAL, RUANGAN & LINK ZOOM) -->
  <!-- ================================================================= -->
  @if (auth()->user()->isBaak())
  @php
    $baakSource = ($calendarUjian ?? $allUjian->getCollection())
        ->where('status_persetujuan_pembimbing', 'diizinkan')
        ->filter(fn ($u) => $u->dosen_penguji_1_id && $u->dosen_penguji_2_id);
    $baakCalendarEvents = \App\Support\UjianCalendarPresenter::buildEvents(
        $baakSource,
        function ($item) {
            $needsSetup = ! $item->tanggal_ujian || ! $item->ruangan;
            return [
                'type' => 'schedule',
                'label' => $needsSetup ? 'Atur Ruangan' : 'Ubah Jadwal',
                'payload' => $item->toArray(),
            ];
        }
    );
    $baakUnscheduledCount = \App\Support\UjianCalendarPresenter::countUnscheduled($baakSource);
  @endphp
  <div x-show="activeTab === 'baak'" x-cloak>
    <div class="d-flex flex-column gap-3">
    <div class="card shadow-sm border-light-subtle">
      <div class="card-header bg-white py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <div>
          <h2 class="h6 fw-bold text-dark mb-0">Penetapan Jadwal &amp; Fasilitas Ruangan (BAAK IT Del)</h2>
          <p class="text-secondary small mb-0">BAAK menetapkan tanggal pelaksanaan, jam, alokasi ruang sidang, dan tautan Zoom berdasarkan 2 Dosen Penguji yang telah ditetapkan Koordinator TA.</p>
        </div>

        <div class="btn-group btn-group-sm flex-shrink-0" role="group" aria-label="Mode tampilan BAAK">
          <button type="button"
                  @click="viewMode = 'table'"
                  :class="viewMode === 'table' ? 'btn-dark' : 'btn-outline-secondary'"
                  class="btn d-inline-flex align-items-center gap-1.5"
                  style="height: 34px;">
            <i class="bi bi-table"></i>
            <span>Tabel</span>
          </button>
          <button type="button"
                  @click="viewMode = 'calendar'"
                  :class="viewMode === 'calendar' ? 'btn-dark' : 'btn-outline-secondary'"
                  class="btn d-inline-flex align-items-center gap-1.5"
                  style="height: 34px;">
            <i class="bi bi-calendar3"></i>
            <span>Kalender</span>
          </button>
        </div>
      </div>

      <div x-show="viewMode === 'table'" class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Mahasiswa & Jenis Ujian</th>
              <th class="py-2.5 px-3">Tgl Ujian</th>
              <th class="py-2.5 px-3">Dewan Penguji (Koordinator TA)</th>
              <th class="py-2.5 px-3">Ruangan & Jam</th>
              <th class="py-2.5 px-3">Link Zoom</th>
              <th class="py-2.5 px-3 text-end">Aksi BAAK</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($allUjian->where('status_persetujuan_pembimbing', 'diizinkan')->whereNotNull('dosen_penguji_1_id')->whereNotNull('dosen_penguji_2_id') as $item)
              @php
                $needsBaakSetup = ! $item->tanggal_ujian || ! $item->ruangan;
                $baakStatusBadge = match ($item->status_ujian) {
                    'lulus' => ['bg-success-subtle text-success border-success-subtle', 'Lulus'],
                    'revisi' => ['bg-warning-subtle text-warning-emphasis border-warning-subtle', 'Revisi'],
                    'tidak_lulus' => ['bg-danger-subtle text-danger border-danger-subtle', 'Tidak Lulus'],
                    'terjadwal' => ['bg-primary-subtle text-primary border-primary-subtle', 'Terjadwal'],
                    default => ['bg-light text-secondary border', ucfirst(str_replace('_', ' ', (string) $item->status_ujian))],
                };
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
                      <div class="d-flex flex-wrap align-items-center gap-1">
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $item->jenis_ujian_label }}</span>
                        <span class="badge border {{ $baakStatusBadge[0] }}">{{ $baakStatusBadge[1] }}</span>
                      </div>
                    </div>
                  @else
                    <p class="fw-bold text-dark mb-0">{{ $item->tugasAkhir->mahasiswa->user->name ?? '-' }}</p>
                    <p class="text-secondary small mb-0">{{ $item->tugasAkhir->mahasiswa->nim ?? '-' }}</p>
                    <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                      <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $item->jenis_ujian_label }}</span>
                      <span class="badge border {{ $baakStatusBadge[0] }}">{{ $baakStatusBadge[1] }}</span>
                    </div>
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
                      {{ $needsBaakSetup ? 'Atur Ruangan' : 'Ubah Jadwal' }}
                    </button>
                  @else
                    <span class="text-secondary small fst-italic">Khusus BAAK</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="py-4 text-center text-secondary">Belum ada ujian yang siap dijadwalkan (berkas lengkap, izin pembimbing, &amp; 2 penguji dari Koordinator TA).</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div x-show="viewMode === 'calendar'" x-cloak class="p-3">
        @include('ujian.partials.exam-calendar', [
            'calendarEvents' => $baakCalendarEvents,
            'unscheduledCount' => $baakUnscheduledCount,
            'calendarTitle' => 'Kalender Penjadwalan BAAK',
        ])
      </div>
    </div>
    </div>
  </div>
  @endif

  <!-- ================================================================= -->
  <!-- TAB 4: MONITORING JADWAL, STATUS & INPUT HASIL SIDANG -->
  <!-- ================================================================= -->
  @if (! auth()->user()->isBaak())
  @php
    $monitorSource = $calendarUjian ?? $allUjian->getCollection();
    $monitorCalendarEvents = \App\Support\UjianCalendarPresenter::buildEvents(
        $monitorSource,
        function ($item) use ($currentDosenProfileId) {
            $user = auth()->user();
            $canInput = ($user->isKoordinator()
                || ($user->isDosen() && in_array((int) ($currentDosenProfileId ?? 0), [(int) $item->dosen_penguji_1_id, (int) $item->dosen_penguji_2_id], true)))
                && ! $item->is_hasil_terkunci
                && in_array($item->status_ujian, ['terjadwal', 'revisi', 'tidak_lulus'], true)
                && $item->tanggal_ujian;

            if ($canInput) {
                return [
                    'type' => 'result',
                    'label' => 'Input Hasil',
                    'payload' => $item->toArray(),
                ];
            }

            if ($user->isBaak() && $item->status_persetujuan_pembimbing === 'diizinkan' && $item->dosen_penguji_1_id && $item->dosen_penguji_2_id) {
                return [
                    'type' => 'schedule',
                    'label' => (! $item->tanggal_ujian || ! $item->ruangan) ? 'Atur Ruangan' : 'Ubah Jadwal',
                    'payload' => $item->toArray(),
                ];
            }

            return ['type' => 'none', 'label' => '', 'payload' => null];
        }
    );
    $monitorUnscheduledCount = \App\Support\UjianCalendarPresenter::countUnscheduled($monitorSource);
  @endphp
  <div x-show="activeTab === 'ta'" x-cloak>
    <div class="d-flex flex-column gap-3">
    <div class="card shadow-sm border-light-subtle">
      <div class="card-header bg-white py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <div>
          <h2 class="h6 fw-bold text-dark mb-0">Monitoring Jadwal &amp; Status Seminar TA</h2>
          <p class="text-secondary small mb-0">Daftar status verifikasi berkas, tanggal pelaksanaan, ruangan seminar, dan penetapan hasil sidang mahasiswa FITE.</p>
        </div>

        <div class="btn-group btn-group-sm flex-shrink-0" role="group" aria-label="Mode tampilan monitoring">
          <button type="button"
                  @click="viewMode = 'table'"
                  :class="viewMode === 'table' ? 'btn-dark' : 'btn-outline-secondary'"
                  class="btn d-inline-flex align-items-center gap-1.5"
                  style="height: 34px;">
            <i class="bi bi-table"></i>
            <span>Tabel</span>
          </button>
          <button type="button"
                  @click="viewMode = 'calendar'"
                  :class="viewMode === 'calendar' ? 'btn-dark' : 'btn-outline-secondary'"
                  class="btn d-inline-flex align-items-center gap-1.5"
                  style="height: 34px;">
            <i class="bi bi-calendar3"></i>
            <span>Kalender</span>
          </button>
        </div>
      </div>

      <div x-show="viewMode === 'table'" class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Mahasiswa & NIM</th>
              <th class="py-2.5 px-3">Jenis Ujian</th>
              <th class="py-2.5 px-3">Status Siap Maju & Berkas</th>
              <th class="py-2.5 px-3">Tanggal Pelaksanaan</th>
              <th class="py-2.5 px-3">Ruangan Ujian</th>
              <th class="py-2.5 px-3 text-end">Status &amp; Hasil</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($allUjian as $item)
              @php
                $isReviewParty = auth()->user()->isDosen() && in_array(
                    (int) ($currentDosenProfileId ?? 0),
                    array_filter([
                        (int) $item->dosen_penguji_1_id,
                        (int) $item->dosen_penguji_2_id,
                        (int) $item->tugasAkhir?->dosen_pembimbing_1_id,
                        (int) $item->tugasAkhir?->dosen_pembimbing_2_id,
                    ]),
                    true
                );
                $canInputHasil = (auth()->user()->isKoordinator()
                  || (auth()->user()->isDosen() && in_array((int) ($currentDosenProfileId ?? 0), [(int) $item->dosen_penguji_1_id, (int) $item->dosen_penguji_2_id], true)))
                  && ! $item->is_hasil_terkunci
                  && in_array($item->status_ujian, ['terjadwal', 'revisi', 'tidak_lulus'], true)
                  && $item->tanggal_ujian;
              @endphp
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
                  <div class="d-inline-flex flex-wrap align-items-center justify-content-end gap-1.5">
                    @if ($item->status_ujian === 'lulus')
                      <span class="badge bg-success text-white">{{ $item->hasil_ujian_label }}</span>
                    @elseif ($item->status_ujian === 'revisi')
                      <span class="badge {{ $item->tingkat_revisi === 'mayor' ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-warning text-dark' }}">{{ $item->hasil_ujian_label }}</span>
                    @elseif ($item->status_ujian === 'tidak_lulus')
                      <span class="badge bg-danger text-white">{{ $item->hasil_ujian_label }}</span>
                    @else
                      <span class="badge bg-light text-dark border text-capitalize">{{ $item->status_ujian }}</span>
                    @endif

                    @if ($item->nilai_angka !== null || $item->nilai_huruf)
                      <span class="badge bg-dark text-white">{{ $item->nilai_angka !== null ? number_format($item->nilai_angka, 1) : '' }}{{ $item->nilai_huruf ? ' ('.$item->nilai_huruf.')' : '' }}</span>
                    @endif

                    @if ($item->is_hasil_terkunci)
                      <span class="badge bg-light text-secondary border"><i class="bi bi-lock-fill me-1"></i>Terkunci</span>
                    @endif

                    @if ($canInputHasil)
                      <button type="button" @click="openResult({{ $item->toJson() }})" class="btn btn-outline-dark btn-sm">
                        Input Hasil
                      </button>
                    @endif
                    @if ($isReviewParty
                      && ! $item->is_hasil_terkunci
                      && $item->status_revisi === 'menunggu_revisi'
                      && ($item->file_revisi_mahasiswa || $item->link_revisi_mahasiswa))
                      @if ($item->file_revisi_mahasiswa)
                        <a href="{{ route('ujian.berkas', [$item, 'revisi']) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                          <i class="bi bi-file-earmark-arrow-down"></i>Revisi
                        </a>
                      @endif
                      @if ($item->link_revisi_mahasiswa)
                        <a href="{{ $item->link_revisi_mahasiswa }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm">
                          <i class="bi bi-box-arrow-up-right"></i>Tautan
                        </a>
                      @endif
                      <form action="{{ route('ujian.revisi.verify', $item) }}" method="POST" class="d-inline">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="keputusan" value="revisi_disetujui">
                        <button type="submit" class="btn btn-outline-success btn-sm">Setujui</button>
                      </form>
                      <form action="{{ route('ujian.revisi.verify', $item) }}" method="POST" class="d-inline-flex align-items-center gap-1">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="keputusan" value="perlu_perbaikan">
                        <input type="text" name="catatan_revisi_penguji" required placeholder="Alasan perbaikan ulang..." class="form-control form-control-sm" style="width: 150px;">
                        <button type="submit" class="btn btn-outline-danger btn-sm">Kembalikan</button>
                      </form>
                    @endif
                  </div>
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

      <div x-show="viewMode === 'calendar'" x-cloak class="p-3">
        @include('ujian.partials.exam-calendar', [
            'calendarEvents' => $monitorCalendarEvents,
            'unscheduledCount' => $monitorUnscheduledCount,
            'calendarTitle' => 'Kalender Seminar & Sidang TA',
        ])
      </div>
    </div>
    </div>
  </div>
  @endif
  @endif

  @if (auth()->user()->isDosen())
  <!-- MODAL: PERSETUJUAN FORM SIAP MAJU (KHUSUS DOSEN PEMBIMBING) -->
  <div x-show="verifyModalOpen" x-cloak class="modal-backdrop-custom">
    <div class="modal-dialog modal-dialog-centered w-100 mx-3" style="max-width: 520px;" @click.away="verifyModalOpen = false">
      <div class="modal-content bg-white shadow-lg border-0 rounded-3">
        
        <div class="modal-header border-bottom py-3 px-4 justify-content-between">
          <div class="pe-2">
            <h5 class="modal-title fs-6 fw-bold text-dark mb-0">
              Persetujuan Form Siap Maju (Dosen Pembimbing)
            </h5>
            <p class="text-secondary small mb-0">
              Wewenang Dosen Pembimbing untuk menyetujui atau memberi catatan revisi Form Siap Maju mahasiswa bimbingan Anda.
            </p>
          </div>
          <button type="button" class="btn-close flex-shrink-0" @click="verifyModalOpen = false"></button>
        </div>

        <template x-if="selectedUjian">
          <form :action="'/ujian/' + selectedUjian.id + '/verifikasi'" method="POST">
            @csrf
            @method('PATCH')
            <input type="hidden" name="action_role" value="pembimbing">

            <div class="modal-body p-4 d-flex flex-column gap-3" style="font-size: 0.8125rem; max-height: 75vh; overflow-y: auto;">
              <!-- Artefak & Berkas Mahasiswa untuk ditinjau Pembimbing -->
              <div class="p-3 rounded border bg-light d-flex flex-column gap-2">
                <span class="fw-semibold text-dark small">Artefak &amp; Berkas Form Siap Maju</span>
                <div class="d-flex flex-wrap align-items-center gap-2">
                  <template x-if="selectedUjian?.file_persyaratan">
                    <a :href="'/ujian/' + selectedUjian.id + '/berkas/naskah'" target="_blank" rel="noopener noreferrer" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1">
                      <i class="bi bi-file-earmark-pdf text-danger"></i>
                      <span>Naskah Utama</span>
                    </a>
                  </template>
                  <template x-if="selectedUjian?.link_artefak">
                    <a :href="selectedUjian.link_artefak" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1">
                      <i class="bi bi-folder2-open"></i>
                      <span>Folder Artefak</span>
                    </a>
                  </template>
                  <template x-if="selectedUjian?.file_bukti_plagiarisme">
                    <a :href="'/ujian/' + selectedUjian.id + '/berkas/plagiarisme'" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                      <i class="bi bi-shield-check"></i>
                      <span>Bukti Similarity</span>
                    </a>
                  </template>
                  <template x-if="!selectedUjian?.file_persyaratan && !selectedUjian?.link_artefak && !selectedUjian?.file_bukti_plagiarisme">
                    <span class="text-secondary small fst-italic">Belum ada berkas terunggah.</span>
                  </template>
                </div>
              </div>

              <!-- Keputusan Form Siap Maju (Editable oleh Dosen Pembimbing) -->
              <div>
                <label class="form-label fw-semibold text-secondary small mb-2">Keputusan Form Siap Maju (Persetujuan Pembimbing)</label>
                <div class="d-flex gap-2">
                  <label class="btn btn-outline-success btn-sm flex-fill d-flex align-items-center justify-content-center gap-2 py-2 cursor-pointer mb-0">
                    <input type="radio" name="status_persetujuan_pembimbing" value="diizinkan" :checked="selectedUjian?.status_persetujuan_pembimbing !== 'tidak_diizinkan'" class="form-check-input mt-0">
                    <span class="fw-semibold">Diizinkan</span>
                  </label>
                  <label class="btn btn-outline-danger btn-sm flex-fill d-flex align-items-center justify-content-center gap-2 py-2 cursor-pointer mb-0">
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

            <div class="modal-footer border-top py-2 px-4 d-flex justify-content-end gap-2">
              <button type="button" @click="verifyModalOpen = false" class="btn btn-outline-secondary btn-sm">Batal</button>
              <button type="submit" class="btn btn-dark btn-sm">Simpan</button>
            </div>
          </form>
        </template>

      </div>
    </div>
  </div>
  @endif

  @if (auth()->user()->isBaak())
  <!-- MODAL: ATUR TANGGAL, RUANGAN & FASILITAS (BAAK) -->
  <div x-show="scheduleModalOpen" x-cloak class="modal-backdrop-custom">
    <div class="modal-dialog modal-dialog-centered w-100 mx-3" style="max-width: 540px;" @click.away="scheduleModalOpen = false">
      <div class="modal-content bg-white shadow-lg border-0 rounded-3">
        
        <div class="modal-header border-bottom py-3 px-4">
          <div>
            <h5 class="modal-title fs-6 fw-bold text-dark mb-0">Penetapan Jadwal &amp; Fasilitas Ruangan (BAAK IT Del)</h5>
            <p class="text-secondary small mb-0">BAAK menetapkan tanggal, jam, ruang sidang, dan tautan Zoom</p>
          </div>
          <button type="button" class="btn-close" @click="scheduleModalOpen = false"></button>
        </div>

        <template x-if="selectedUjian">
          <form :action="'/ujian/' + selectedUjian.id + '/jadwal'" method="POST">
            @csrf
            @method('PATCH')

            <div class="modal-body p-4 d-flex flex-column gap-3" style="font-size: 0.8125rem;">
              <div class="p-3 rounded border bg-light d-flex flex-column gap-1.5">
                <div class="d-flex align-items-center justify-content-between gap-2">
                  <span class="fw-semibold text-dark small">Dewan Penguji</span>
                  <span class="badge bg-light text-secondary border">Ditetapkan oleh Koordinator TA</span>
                </div>
                <div class="row g-2 small mt-0.5">
                  <div class="col-12 col-sm-6">
                    <span class="text-secondary d-block">Penguji 1</span>
                    <strong class="text-dark" x-text="selectedUjian?.penguji1?.user?.name || '-'"></strong>
                  </div>
                  <div class="col-12 col-sm-6">
                    <span class="text-secondary d-block">Penguji 2</span>
                    <strong class="text-dark" x-text="selectedUjian?.penguji2?.user?.name || '-'"></strong>
                  </div>
                </div>
              </div>

              <div>
                <label class="form-label fw-semibold text-secondary small mb-1">Tanggal Pelaksanaan Ujian <span class="text-danger">*</span></label>
                <input type="date" name="tanggal_ujian" :value="selectedUjian?.tanggal_ujian ? selectedUjian.tanggal_ujian.substring(0, 10) : ''" required class="form-control form-control-sm">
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
              <button type="submit" class="btn btn-dark btn-sm">Simpan</button>
            </div>
          </form>
        </template>

      </div>
    </div>
  </div>
  @endif

  @if (auth()->user()->isDosen() || auth()->user()->isKoordinator())
  <!-- MODAL: INPUT BERITA ACARA & HASIL SIDANG -->
  <div x-show="resultModalOpen" x-cloak class="modal-backdrop-custom">
    <div class="modal-dialog modal-dialog-centered w-100 mx-3" style="max-width: 560px;" @click.away="resultModalOpen = false">
      <div class="modal-content bg-white shadow-lg border-0 rounded-3">
        <div class="modal-header border-bottom py-3 px-4 justify-content-between">
          <div>
            <h5 class="modal-title fs-6 fw-bold text-dark mb-0">Berita Acara &amp; Hasil Sidang TA</h5>
            <p class="text-secondary small mb-0">Penetapan kelulusan ujian otomatis membuka akses tahapan TA berikutnya.</p>
          </div>
          <button type="button" class="btn-close" @click="resultModalOpen = false"></button>
        </div>

        <template x-if="selectedUjian">
          <form :action="'/ujian/' + selectedUjian.id + '/hasil'" method="POST">
            @csrf
            @method('PATCH')

            <div class="modal-body p-4 d-flex flex-column gap-3" style="font-size: 0.8125rem;">
              <div>
                <label class="form-label fw-semibold text-secondary small mb-2">Keputusan Hasil Ujian <span class="text-danger">*</span></label>
                <div class="d-flex flex-column gap-2">
                  <label class="btn btn-outline-success btn-sm text-start d-flex align-items-center gap-2 py-2 px-3 mb-0">
                    <input type="radio" name="status_ujian" value="lulus" :checked="selectedUjian?.status_ujian === 'lulus' || selectedUjian?.status_ujian === 'terjadwal'" class="form-check-input mt-0">
                    <span><strong>Lulus Tanpa Perbaikan</strong> — Tahap ini selesai dan tahap berikutnya otomatis terbuka</span>
                  </label>
                  <label class="btn btn-outline-warning btn-sm text-start d-flex align-items-center gap-2 py-2 px-3 mb-0">
                    <input type="radio" name="status_ujian" value="revisi_minor" :checked="selectedUjian?.status_ujian === 'revisi' && selectedUjian?.tingkat_revisi !== 'mayor'" class="form-check-input mt-0">
                    <span><strong>Lulus Perbaikan Minor</strong> — Catatan wajib diisi; perbaikan harus disetujui penguji</span>
                  </label>
                  <label class="btn btn-outline-danger btn-sm text-start d-flex align-items-center gap-2 py-2 px-3 mb-0">
                    <input type="radio" name="status_ujian" value="revisi_mayor" :checked="selectedUjian?.status_ujian === 'revisi' && selectedUjian?.tingkat_revisi === 'mayor'" class="form-check-input mt-0">
                    <span><strong>Lulus Perbaikan Mayor</strong> — Catatan wajib diisi; perbaikan serius harus disetujui penguji</span>
                  </label>
                  <label class="btn btn-outline-secondary btn-sm text-start d-flex align-items-center gap-2 py-2 px-3 mb-0">
                    <input type="radio" name="status_ujian" value="tidak_lulus" :checked="selectedUjian?.status_ujian === 'tidak_lulus'" class="form-check-input mt-0">
                    <span><strong>Tidak Lulus</strong> — Wajib mengulang ujian pada periode berikutnya</span>
                  </label>
                </div>
              </div>

              <div class="row g-2">
                <div class="col-6">
                  <label class="form-label fw-semibold text-secondary small mb-1">Nilai Angka (0–100)</label>
                  <input type="number" name="nilai_angka" min="0" max="100" step="0.01" :value="selectedUjian?.nilai_angka ?? ''" placeholder="Contoh: 85.5" class="form-control form-control-sm">
                </div>
                <div class="col-6">
                  <label class="form-label fw-semibold text-secondary small mb-1">Nilai Huruf (Opsional)</label>
                  <select name="nilai_huruf" class="form-select form-select-sm">
                    <option value="">Otomatis</option>
                    @foreach (['A', 'AB', 'B', 'BC', 'C', 'D', 'E'] as $nh)
                      <option value="{{ $nh }}" :selected="selectedUjian?.nilai_huruf === '{{ $nh }}'">{{ $nh }}</option>
                    @endforeach
                  </select>
                </div>
              </div>

              <div>
                <label class="form-label fw-semibold text-secondary small mb-1">Catatan Berita Acara / Revisi Sidang</label>
                <textarea name="catatan_hasil_ujian" rows="3" placeholder="Tuliskan catatan revisi penguji atau ringkasan berita acara sidang..." class="form-control form-control-sm"></textarea>
              </div>
            </div>

            <div class="modal-footer border-top py-2 px-4 d-flex justify-content-end gap-2">
              <button type="button" @click="resultModalOpen = false" class="btn btn-outline-secondary btn-sm">Batal</button>
              <button type="submit" class="btn btn-dark btn-sm">Simpan</button>
            </div>
          </form>
        </template>
      </div>
    </div>
  </div>
  @endif

</div>
@endsection
