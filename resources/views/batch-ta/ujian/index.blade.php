@extends('layouts.notion')

@section('title', 'Seminar & Sidang TA - ' . $batchTa->nama)
@section('breadcrumb', 'Daftar TA / ' . $batchTa->nama . ' / Seminar & Sidang TA')

@section('content')
@php
  $canManage = $batchTa->isManagedBy(auth()->user());
  $batchCalendarSource = $calendarUjian ?? $ujianList->getCollection();
  $batchCalendarEvents = \App\Support\UjianCalendarPresenter::buildEvents(
      $batchCalendarSource,
      function ($item) use ($batchTa, $canManage) {
          if (! $canManage || ! $item->allSupervisorsApproved()) {
              return ['type' => 'none', 'label' => '', 'payload' => null];
          }
          $ta = $item->tugasAkhir;
          $hasExaminers = $item->dosen_penguji_1_id && $item->dosen_penguji_2_id;
          return [
              'type' => 'verify_batch',
              'label' => $hasExaminers ? 'Ubah Penguji' : 'Atur Penguji',
              'payload' => [
                  'id' => $item->id,
                  'action' => route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batchTa->id, 'ujian' => $item->id]),
                  'jenis_ujian_label' => $item->jenis_ujian_label,
                  'judul_ta' => $ta->judul ?? '-',
                  'pembimbing_names' => collect([$ta?->pembimbing1?->user?->name, $ta?->pembimbing2?->user?->name])->filter()->implode(' & ') ?: '-',
                  'pembimbing_1_id' => $ta?->dosen_pembimbing_1_id,
                  'pembimbing_2_id' => $ta?->dosen_pembimbing_2_id,
                  'dosen_penguji_1_id' => $item->dosen_penguji_1_id ? (string) $item->dosen_penguji_1_id : '',
                  'dosen_penguji_2_id' => $item->dosen_penguji_2_id ? (string) $item->dosen_penguji_2_id : '',
                  'tanggal_ujian' => $item->tanggal_ujian ? $item->tanggal_ujian->format('Y-m-d') : '',
                  'jam_mulai' => $item->jam_mulai ? substr((string) $item->jam_mulai, 0, 5) : '',
                  'jam_selesai' => $item->jam_selesai ? substr((string) $item->jam_selesai, 0, 5) : '',
                  'catatan_verifikasi_ta' => $item->catatan_verifikasi_ta ?? '',
                  'status_persetujuan_pembimbing' => $item->status_persetujuan_pembimbing,
                  'catatan_persetujuan_pembimbing' => $item->catatan_persetujuan_pembimbing ?? '',
              ],
          ];
      }
  );
  $batchUnscheduledCount = \App\Support\UjianCalendarPresenter::countUnscheduled($batchCalendarSource);
@endphp

<div class="d-flex flex-column gap-4"
     @ujian-calendar-action.window="if ($event.detail?.action?.type === 'verify_batch') openVerify($event.detail.action.payload)"
     x-data="{
        viewMode: 'table',
        verifyModalOpen: false,
        selectedUjian: null,
        openVerify(item) {
            this.selectedUjian = { ...item };
            this.verifyModalOpen = true;
        }
     }">

  <!-- Header Kontekstual Ruang TA -->
  @component('batch-ta.partials.workspace-header', [
      'batchTa' => $batchTa,
      'activePage' => 'ujian',
      'heading' => 'Seminar & Sidang TA',
      'subtitle' => 'Pantau pengajuan Form Siap Maju yang telah disetujui Dosen Pembimbing pada ruang <strong>' . e($batchTa->nama) . '</strong> serta tetapkan 2 Dosen Penguji tetap (berlaku dari Seminar Proposal hingga Sidang Akhir).',
  ])
  @endcomponent

  @if (($revisiPascaSidangMenungguCount ?? 0) > 0)
    <div class="alert alert-warning small mb-0">
      Ada {{ $revisiPascaSidangMenungguCount }} revisi pasca-sidang akhir yang sedang menunggu pemeriksaan Dosen Penguji.
    </div>
  @endif

  <!-- 4 Kartu Metrik Scoped -->
  <div class="row g-3">
    <div class="col-6 col-xl-3">
      <div class="card shadow-sm border-light-subtle h-100 p-3 bg-white">
        <span class="text-secondary small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Disetujui Pembimbing
        </span>
        <p class="h4 fw-bold text-dark mb-0">{{ $disetujuiPembimbingCount }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Form Siap Maju sudah di-ACC dospem</span>
      </div>
    </div>

    <div class="col-6 col-xl-3">
      <div class="card shadow-sm {{ $perluPengujiCount > 0 ? 'border-warning-subtle bg-warning-subtle/30' : 'border-light-subtle bg-white' }} h-100 p-3">
        <span class="{{ $perluPengujiCount > 0 ? 'text-warning-emphasis' : 'text-secondary' }} small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Perlu Penetapan Penguji
        </span>
        <p class="h4 fw-bold {{ $perluPengujiCount > 0 ? 'text-warning-emphasis' : 'text-dark' }} mb-0">{{ $perluPengujiCount }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Sudah di-ACC pembimbing, belum ada penguji</span>
      </div>
    </div>

    <div class="col-6 col-xl-3">
      <div class="card shadow-sm border-success-subtle h-100 p-3 bg-white">
        <span class="text-success-emphasis small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Siap Dijadwalkan BAAK
        </span>
        <p class="h4 fw-bold text-success mb-0">{{ $siapJadwalCount }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Izin pembimbing &amp; 2 penguji tetap tersedia</span>
      </div>
    </div>

    <div class="col-6 col-xl-3">
      <div class="card shadow-sm border-light-subtle h-100 p-3 bg-white">
        <span class="text-secondary small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Sudah Terjadwal
        </span>
        <p class="h4 fw-bold text-dark mb-0">{{ $terjadwalCount }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Tanggal, ruangan &amp; Zoom oleh BAAK</span>
      </div>
    </div>
  </div>

  <!-- Tabel Daftar Form Siap Maju & Penetapan Penguji -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-header bg-white py-3">
      <div class="d-flex flex-column gap-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
          <h2 class="h6 fw-bold text-dark mb-0">Daftar Form Siap Maju &amp; Dewan Penguji ({{ $batchTa->nama }})</h2>

          <div class="btn-group btn-group-sm flex-shrink-0" role="group" aria-label="Mode tampilan seminar">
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

        <form method="GET" action="{{ route('koordinator.batch-ta.ujian.index', $batchTa) }}" class="d-flex flex-wrap align-items-center gap-2">
          <select name="jenis_ujian" class="form-select form-select-sm pe-4" style="width: auto; min-width: 170px;">
            <option value="">Semua Tahap Ujian</option>
            <option value="seminar_proposal" @selected($selectedJenis === 'seminar_proposal')>Seminar Proposal</option>
            <option value="seminar_ta_1" @selected($selectedJenis === 'seminar_ta_1')>Seminar TA 1</option>
            <option value="seminar_hasil" @selected($selectedJenis === 'seminar_hasil')>Seminar Hasil</option>
            <option value="seminar_skripsi" @selected($selectedJenis === 'seminar_skripsi')>Sidang Akhir / Skripsi</option>
          </select>

          <select name="status_pembimbing" class="form-select form-select-sm pe-4" style="width: auto; min-width: 210px;">
            <option value="">Semua Status Pembimbing</option>
            <option value="diizinkan" @selected($selectedStatus === 'diizinkan')>Diizinkan Pembimbing</option>
            <option value="menunggu_verifikasi" @selected($selectedStatus === 'menunggu_verifikasi')>Menunggu Pembimbing</option>
            <option value="tidak_diizinkan" @selected($selectedStatus === 'tidak_diizinkan')>Tidak Diizinkan</option>
          </select>

          <select name="prodi" class="form-select form-select-sm pe-4" style="width: auto; min-width: 150px;">
            <option value="">Semua Prodi</option>
            @foreach (['S1 Informatika', 'S1 Sistem Informasi', 'S1 Teknik Elektro'] as $prodiOpt)
              <option value="{{ $prodiOpt }}" @selected($selectedProdi === $prodiOpt)>{{ $prodiOpt }}</option>
            @endforeach
          </select>

          <div class="input-group input-group-sm" style="width: 240px; max-width: 100%;">
            <span class="input-group-text bg-white text-secondary">
              <i class="bi bi-search"></i>
            </span>
            <input type="text"
                   name="search"
                   value="{{ $search }}"
                   class="form-control"
                   placeholder="Cari mahasiswa, judul...">
          </div>

          <button type="submit" class="btn btn-sm btn-outline-dark">Filter</button>

          @if ($selectedJenis !== '' || $selectedStatus !== '' || $selectedProdi !== '' || $search !== '')
            <a href="{{ route('koordinator.batch-ta.ujian.index', $batchTa) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
          @endif
        </form>
      </div>
    </div>

    <div x-show="viewMode === 'table'">
    @if ($ujianList->isEmpty())
      <div class="card-body py-5 text-center">
        <div class="mx-auto mb-3 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
          <i class="bi bi-file-earmark-check fs-4 text-secondary"></i>
        </div>
        <h3 class="h6 fw-bold text-dark mb-1">Belum Ada Pendaftaran Ujian TA</h3>
        <p class="text-secondary small mb-0">
          @if ($selectedJenis !== '' || $selectedStatus !== '' || $selectedProdi !== '' || $search !== '')
            Tidak ditemukan pengajuan ujian yang sesuai dengan filter pada ruang ini.
          @else
            Pengajuan Seminar Proposal, TA 1, Seminar Hasil, dan Sidang Akhir kelompok ruang {{ $batchTa->nama }} akan muncul di sini.
          @endif
        </p>
      </div>
    @else
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Kelompok Mahasiswa &amp; Pembimbing</th>
              <th class="py-2.5 px-3">Jenis Ujian</th>
              <th class="py-2.5 px-3">Artefak &amp; Berkas</th>
              <th class="py-2.5 px-3">Persetujuan Pembimbing</th>
              <th class="py-2.5 px-3">Penguji &amp; Jadwal (BAAK)</th>
              @if ($canManage)
                <th class="py-2.5 px-3 text-end">Aksi Koordinator</th>
              @endif
            </tr>
          </thead>
          <tbody>
            @foreach ($ujianList as $item)
              @php
                $ta = $item->tugasAkhir;
                $members = $ta && $ta->anggota && $ta->anggota->isNotEmpty()
                    ? $ta->anggota
                    : ($ta?->mahasiswa ? collect([$ta->mahasiswa]) : collect());
                $hasExaminers = $item->dosen_penguji_1_id && $item->dosen_penguji_2_id;
                $allApproved = $item->allSupervisorsApproved();
                $verifyPayload = [
                    'id' => $item->id,
                    'action' => route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batchTa->id, 'ujian' => $item->id]),
                    'jenis_ujian_label' => $item->jenis_ujian_label,
                    'judul_ta' => $ta->judul ?? '-',
                    'pembimbing_names' => collect([$ta?->pembimbing1?->user?->name, $ta?->pembimbing2?->user?->name])->filter()->implode(' & ') ?: '-',
                    'pembimbing_1_id' => $ta?->dosen_pembimbing_1_id,
                    'pembimbing_2_id' => $ta?->dosen_pembimbing_2_id,
                    'dosen_penguji_1_id' => $item->dosen_penguji_1_id ? (string) $item->dosen_penguji_1_id : '',
                    'dosen_penguji_2_id' => $item->dosen_penguji_2_id ? (string) $item->dosen_penguji_2_id : '',
                    'tanggal_ujian' => $item->tanggal_ujian ? $item->tanggal_ujian->format('Y-m-d') : '',
                    'jam_mulai' => $item->jam_mulai ? substr((string) $item->jam_mulai, 0, 5) : '',
                    'jam_selesai' => $item->jam_selesai ? substr((string) $item->jam_selesai, 0, 5) : '',
                    'catatan_verifikasi_ta' => $item->catatan_verifikasi_ta ?? '',
                    'status_persetujuan_pembimbing' => $item->status_persetujuan_pembimbing,
                    'catatan_persetujuan_pembimbing' => $item->catatan_persetujuan_pembimbing ?? '',
                ];
              @endphp
              <tr class="{{ $allApproved && ! $hasExaminers ? 'table-warning' : '' }}">
                <td class="px-3 py-2.5">
                  <div class="d-flex flex-wrap gap-1 mb-1">
                    @foreach ($members as $member)
                      <span class="badge bg-light text-dark border">
                        <span class="fw-semibold">{{ $member->user->name ?? '-' }}</span>
                        <span class="text-secondary">({{ $member->nim }})</span>
                      </span>
                    @endforeach
                  </div>
                  <div class="text-secondary small">
                    {{ $ta->prodi ?? '-' }} · Pembimbing:
                    <strong class="text-dark">{{ $ta?->pembimbing1?->user?->name ?? '-' }}</strong>@if ($ta?->pembimbing2?->user?->name), <strong class="text-dark">{{ $ta->pembimbing2->user->name }}</strong>@endif
                  </div>
                </td>

                <td class="px-3 py-2.5 text-nowrap">
                  <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $item->jenis_ujian_label }}</span>
                </td>

                <td class="px-3 py-2.5 text-nowrap">
                  <div class="d-flex flex-column align-items-start gap-1">
                    @if ($item->file_persyaratan)
                      <a href="{{ asset('storage/' . $item->file_persyaratan) }}" target="_blank" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1 py-0.5 px-2">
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
                      <a href="{{ asset('storage/' . $item->file_bukti_plagiarisme) }}" target="_blank" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 py-0.5 px-2">
                        <i class="bi bi-shield-check"></i>
                        <span>Bukti Similarity</span>
                      </a>
                    @endif
                    @if (! $item->file_persyaratan && ! $item->link_artefak && ! $item->file_bukti_plagiarisme)
                      <span class="text-secondary small">-</span>
                    @endif
                  </div>
                </td>

                <td class="px-3 py-2.5">
                  <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                    @if ($item->status_persetujuan_pembimbing === 'diizinkan')
                      <span class="badge bg-success-subtle text-success border border-success-subtle">Form Siap Maju: Diizinkan</span>
                    @elseif ($item->status_persetujuan_pembimbing === 'tidak_diizinkan')
                      <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Form Siap Maju: Tidak Diizinkan</span>
                    @else
                      <span class="badge bg-light text-secondary border">Menunggu izin pembimbing</span>
                    @endif

                    @if ($item->status_revisi !== 'tidak_ada' || $item->status_ujian === 'revisi')
                      <span class="badge {{ $item->status_revisi === 'revisi_disetujui' ? 'bg-success-subtle text-success border border-success-subtle' : ($item->tingkat_revisi === 'mayor' ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle') }}">
                        @if ($item->status_revisi === 'revisi_disetujui')
                          Revisi Disetujui
                        @elseif ($item->status_revisi === 'menunggu_revisi')
                          Menunggu Revisi {{ $item->tingkat_revisi === 'mayor' ? 'Mayor' : 'Minor' }}
                        @else
                          Revisi: {{ str_replace('_', ' ', ucfirst($item->status_revisi)) }}
                        @endif
                      </span>
                    @endif
                  </div>

                  @if ($item->catatan_persetujuan_pembimbing)
                    <div class="text-secondary small text-truncate" style="max-width: 260px;" title="{{ $item->catatan_persetujuan_pembimbing }}">
                      <i class="bi bi-chat-left-text me-1"></i>{{ $item->catatan_persetujuan_pembimbing }}
                    </div>
                  @endif
                </td>

                <td class="px-3 py-2.5">
                  @if ($hasExaminers)
                    <div class="small mb-1">
                      <div><strong class="text-secondary">P1:</strong> <span class="text-dark">{{ $item->penguji1->user->name ?? '-' }}</span></div>
                      <div><strong class="text-secondary">P2:</strong> <span class="text-dark">{{ $item->penguji2->user->name ?? '-' }}</span></div>
                    </div>
                  @else
                    <div class="text-secondary small mb-1 fst-italic">Penguji belum ditetapkan</div>
                  @endif
                  @if ($item->tanggal_ujian)
                    <span class="fw-semibold text-dark d-block">{{ $item->tanggal_ujian->format('d M Y') }}</span>
                    @if ($item->jam_mulai && $item->jam_selesai)
                      <span class="text-secondary small d-block">{{ substr((string) $item->jam_mulai, 0, 5) }} - {{ substr((string) $item->jam_selesai, 0, 5) }} WIB</span>
                    @endif
                    <span class="text-secondary small">{{ $item->ruangan ?? 'Ruangan menunggu BAAK' }}</span>
                  @else
                    <span class="text-secondary small">Belum dijadwalkan</span>
                  @endif
                </td>

                @if ($canManage)
                  <td class="px-3 py-2.5 text-end text-nowrap">
                    @if ($allApproved)
                      <button type="button"
                              @click='openVerify(@json($verifyPayload))'
                              class="btn btn-dark btn-sm">
                        <i class="bi bi-people"></i>
                        <span>{{ $hasExaminers ? 'Ubah Penguji' : 'Pilih Penguji' }}</span>
                      </button>
                    @else
                      <span class="badge bg-light text-secondary border fw-normal">Menunggu ACC Pembimbing</span>
                    @endif
                  </td>
                @endif
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      @if ($ujianList->hasPages())
        <div class="card-footer bg-white py-2.5 px-3 border-top">
          {{ $ujianList->links() }}
        </div>
      @endif
    @endif
    </div>

    <div x-show="viewMode === 'calendar'" x-cloak class="p-3">
      @include('ujian.partials.exam-calendar', [
          'calendarEvents' => $batchCalendarEvents,
          'unscheduledCount' => $batchUnscheduledCount,
          'calendarTitle' => 'Kalender Seminar & Sidang (' . $batchTa->nama . ')',
      ])
    </div>
  </div>

  @if ($canManage)
    <!-- MODAL PENETAPAN 2 DOSEN PENGUJI TETAP KOORDINATOR TA -->
    <div x-show="verifyModalOpen"
         x-cloak
         class="position-fixed top-0 start-0 w-100 h-100"
         style="background: rgba(15, 23, 42, 0.55); z-index: 1055;"
         @keydown.escape.window="verifyModalOpen = false">
      <div class="w-100 h-100 d-flex align-items-center justify-content-center p-3" @click.self="verifyModalOpen = false">
        <div class="bg-white rounded-3 shadow-lg w-100 d-flex flex-column overflow-hidden" style="max-width: 560px; max-height: 90vh;">
          <div class="d-flex align-items-start justify-content-between p-3 p-md-4 border-bottom flex-shrink-0">
            <div class="pe-3">
              <h2 class="h6 fw-bold text-dark mb-1">Tetapkan 2 Dosen Penguji (Koordinator TA)</h2>
              <p class="text-secondary small mb-0">2 Dosen Penguji yang ditetapkan berlaku tetap dari Seminar Proposal hingga Sidang Akhir pada ruang <strong>{{ $batchTa->nama }}</strong>.</p>
            </div>
            <button type="button" class="btn-close flex-shrink-0" aria-label="Tutup" @click="verifyModalOpen = false"></button>
          </div>

          <template x-if="selectedUjian">
            <form method="POST" :action="selectedUjian.action" class="d-flex flex-column overflow-hidden" style="min-height: 0;">
              @csrf
              @method('PATCH')

              <div class="p-3 p-md-4 overflow-y-auto d-flex flex-column gap-3" style="min-height: 0; font-size: 0.8125rem;">
                <!-- Info Singkat Ujian -->
                <div class="p-2.5 rounded bg-light border">
                  <span class="badge bg-secondary-subtle text-secondary border mb-1" x-text="selectedUjian.jenis_ujian_label"></span>
                  <p class="fw-semibold text-dark mb-0" x-text="selectedUjian.judul_ta"></p>
                </div>

                <!-- Status Form Siap Maju (Read-Only untuk Koordinator) -->
                <div class="p-3 rounded border bg-light d-flex flex-column gap-1.5">
                  <div class="d-flex align-items-center justify-content-between gap-2">
                    <span class="fw-semibold text-dark small">Keputusan Form Siap Maju (Persetujuan Pembimbing)</span>
                    <span class="badge"
                          :class="selectedUjian.status_persetujuan_pembimbing === 'diizinkan'
                            ? 'bg-success-subtle text-success border border-success-subtle'
                            : (selectedUjian.status_persetujuan_pembimbing === 'tidak_diizinkan'
                              ? 'bg-danger-subtle text-danger border border-danger-subtle'
                              : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle')"
                          x-text="selectedUjian.status_persetujuan_pembimbing === 'diizinkan'
                            ? 'Diizinkan Pembimbing'
                            : (selectedUjian.status_persetujuan_pembimbing === 'tidak_diizinkan'
                              ? 'Tidak Diizinkan'
                              : 'Menunggu izin pembimbing')">
                    </span>
                  </div>
                  <div class="text-secondary small">
                    Pembimbing tim: <strong class="text-dark" x-text="selectedUjian.pembimbing_names"></strong>
                  </div>
                  <template x-if="selectedUjian.catatan_persetujuan_pembimbing">
                    <div class="text-secondary small border-top pt-1.5 mt-1">
                      <strong class="text-dark">Catatan Pembimbing:</strong>
                      <span x-text="selectedUjian.catatan_persetujuan_pembimbing"></span>
                    </div>
                  </template>
                </div>

                <!-- Input Editable Koordinator: 2 Dosen Penguji Tetap -->
                <div class="p-3 rounded border bg-light d-flex flex-column gap-2">
                  <div>
                    <span class="fw-semibold text-dark small d-block">Dewan Penguji Tetap <span class="text-danger">*</span></span>
                    <span class="text-secondary small">Pilih 2 dosen berbeda yang bukan Dosen Pembimbing tim ini. Berlaku tetap hingga Sidang Akhir.</span>
                  </div>
                  <div class="row g-2">
                    <div class="col-12 col-sm-6">
                      <label class="form-label fw-semibold text-secondary small mb-1">Dosen Penguji 1 <span class="text-danger">*</span></label>
                      <select name="dosen_penguji_1_id"
                              x-model="selectedUjian.dosen_penguji_1_id"
                              required
                              class="form-select form-select-sm">
                        <option value="">-- Pilih Penguji 1 --</option>
                        @foreach ($dosenList as $d)
                          <option value="{{ $d->id }}"
                                  :disabled="Number(selectedUjian.pembimbing_1_id) === {{ $d->id }} || Number(selectedUjian.pembimbing_2_id) === {{ $d->id }} || String(selectedUjian.dosen_penguji_2_id) === '{{ $d->id }}'">
                            {{ $d->user->name }} ({{ $d->kode_dosen ?? $d->nidn }})
                          </option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-12 col-sm-6">
                      <label class="form-label fw-semibold text-secondary small mb-1">Dosen Penguji 2 <span class="text-danger">*</span></label>
                      <select name="dosen_penguji_2_id"
                              x-model="selectedUjian.dosen_penguji_2_id"
                              required
                              class="form-select form-select-sm">
                        <option value="">-- Pilih Penguji 2 --</option>
                        @foreach ($dosenList as $d)
                          <option value="{{ $d->id }}"
                                  :disabled="Number(selectedUjian.pembimbing_1_id) === {{ $d->id }} || Number(selectedUjian.pembimbing_2_id) === {{ $d->id }} || String(selectedUjian.dosen_penguji_1_id) === '{{ $d->id }}'">
                            {{ $d->user->name }} ({{ $d->kode_dosen ?? $d->nidn }})
                          </option>
                        @endforeach
                      </select>
                    </div>
                  </div>
                </div>

                <!-- Jadwal Hari & Jam Seminar (Koordinator TA — Opsi 1a) -->
                <div class="p-3 rounded border bg-light d-flex flex-column gap-2">
                  <div>
                    <span class="fw-semibold text-dark small d-block">Jadwal Hari &amp; Jam Seminar</span>
                    <span class="text-secondary small">Setelah ditetapkan, BAAK akan memplot ruangan dan link Zoom.</span>
                  </div>
                  <div class="row g-2">
                    <div class="col-12 col-sm-4">
                      <label class="form-label fw-semibold text-secondary small mb-1">Tanggal</label>
                      <input type="date" name="tanggal_ujian" x-model="selectedUjian.tanggal_ujian" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-sm-4">
                      <label class="form-label fw-semibold text-secondary small mb-1">Jam Mulai</label>
                      <input type="time" name="jam_mulai" x-model="selectedUjian.jam_mulai" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-sm-4">
                      <label class="form-label fw-semibold text-secondary small mb-1">Jam Selesai</label>
                      <input type="time" name="jam_selesai" x-model="selectedUjian.jam_selesai" class="form-control form-control-sm">
                    </div>
                  </div>
                </div>

                <div>
                  <label class="form-label fw-semibold text-dark small mb-1">Catatan Koordinator TA (Opsional)</label>
                  <textarea name="catatan_verifikasi_ta"
                            rows="2"
                            placeholder="Tambahkan catatan penetapan penguji bila diperlukan..."
                            class="form-control form-control-sm"
                            :value="selectedUjian.catatan_verifikasi_ta"></textarea>
                </div>
              </div>

              <div class="d-flex align-items-center justify-content-end gap-2 p-3 border-top bg-light flex-shrink-0">
                <button type="button" class="btn btn-sm btn-outline-secondary" @click="verifyModalOpen = false">Batal</button>
                <button type="submit" class="btn btn-sm btn-dark">
                  <i class="bi bi-check2-circle"></i>
                  <span>Simpan</span>
                </button>
              </div>
            </form>
          </template>
        </div>
      </div>
    </div>
  @endif

</div>
@endsection
