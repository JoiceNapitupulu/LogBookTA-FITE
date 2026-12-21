@extends('layouts.notion')

@section('title', 'Verifikasi Ujian TA - ' . $batchTa->nama)
@section('breadcrumb', 'Daftar TA / ' . $batchTa->nama . ' / Verifikasi Ujian TA')

@section('content')
@php
  $canManage = $batchTa->isManagedBy(auth()->user());
@endphp

<div class="d-flex flex-column gap-4"
     x-data="{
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
      'heading' => $canManage ? 'Verifikasi Berkas & Monitoring Ujian TA' : 'Daftar Ujian TA',
      'subtitle' => 'Verifikasi kelengkapan berkas dan penetapan 2 Dosen Penguji untuk Seminar Proposal, Seminar TA 1, Seminar Hasil, dan Sidang Akhir khusus kelompok ruang <strong>' . e($batchTa->nama) . '</strong>. Persetujuan <em>Form Siap Maju</em> diproses oleh Dosen Pembimbing di menu Seminar &amp; Sidang TA.',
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
      <div class="card shadow-sm {{ $menungguVerifikasiCount > 0 ? 'border-warning-subtle bg-warning-subtle/30' : 'border-light-subtle bg-white' }} h-100 p-3">
        <span class="{{ $menungguVerifikasiCount > 0 ? 'text-warning-emphasis' : 'text-secondary' }} small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Menunggu Verifikasi Berkas
        </span>
        <p class="h4 fw-bold {{ $menungguVerifikasiCount > 0 ? 'text-warning-emphasis' : 'text-dark' }} mb-0">{{ $menungguVerifikasiCount }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Perlu pemeriksaan Koordinator TA</span>
      </div>
    </div>

    <div class="col-6 col-xl-3">
      <div class="card shadow-sm border-light-subtle h-100 p-3 bg-white">
        <span class="text-secondary small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Berkas Lengkap &amp; Valid
        </span>
        <p class="h4 fw-bold text-dark mb-0">{{ $berkasLengkapCount }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Dokumen persyaratan memenuhi syarat</span>
      </div>
    </div>

    <div class="col-6 col-xl-3">
      <div class="card shadow-sm border-success-subtle h-100 p-3 bg-white">
        <span class="text-success-emphasis small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Siap Dijadwalkan BAAK
        </span>
        <p class="h4 fw-bold text-success mb-0">{{ $siapJadwalCount }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Berkas lengkap, izin pembimbing &amp; 2 penguji</span>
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

  <!-- Tabel Antrean Verifikasi Ujian TA -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-header bg-white py-3">
      <div class="d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-3">
        <div>
          <h2 class="h6 fw-bold text-dark mb-0">Antrean Pendaftaran &amp; Verifikasi Berkas Ujian ({{ $batchTa->nama }})</h2>
          <p class="text-secondary small mb-0">
            Peran Anda: <strong>Koordinator TA</strong> — memeriksa kelengkapan bundel berkas persyaratan serta menetapkan 2 Dosen Penguji sebelum penjadwalan oleh BAAK.
          </p>
        </div>

        <form method="GET" action="{{ route('koordinator.batch-ta.ujian.index', $batchTa) }}" class="d-flex flex-wrap align-items-center gap-2">
          <select name="jenis_ujian" class="form-select form-select-sm" style="width: auto;">
            <option value="">Semua Tahap Ujian</option>
            <option value="seminar_proposal" @selected($selectedJenis === 'seminar_proposal')>Seminar Proposal</option>
            <option value="seminar_ta_1" @selected($selectedJenis === 'seminar_ta_1')>Seminar TA 1</option>
            <option value="seminar_hasil" @selected($selectedJenis === 'seminar_hasil')>Seminar Hasil</option>
            <option value="seminar_skripsi" @selected($selectedJenis === 'seminar_skripsi')>Sidang Akhir / Skripsi</option>
          </select>

          <select name="status_dokumen" class="form-select form-select-sm" style="width: auto;">
            <option value="">Semua Status Berkas</option>
            <option value="menunggu_verifikasi" @selected($selectedStatus === 'menunggu_verifikasi')>Menunggu Verifikasi</option>
            <option value="berkas_lengkap" @selected($selectedStatus === 'berkas_lengkap')>Berkas Lengkap</option>
            <option value="berkas_kurang" @selected($selectedStatus === 'berkas_kurang')>Berkas Kurang</option>
          </select>

          <select name="prodi" class="form-select form-select-sm" style="width: auto;">
            <option value="">Semua Prodi</option>
            @foreach (['S1 Informatika', 'S1 Sistem Informasi', 'S1 Teknik Elektro'] as $prodiOpt)
              <option value="{{ $prodiOpt }}" @selected($selectedProdi === $prodiOpt)>{{ $prodiOpt }}</option>
            @endforeach
          </select>

          <div class="input-group input-group-sm" style="width: 210px;">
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
              <th class="py-2.5 px-3">Bundel Berkas</th>
              <th class="py-2.5 px-3">Status Berkas &amp; Form Siap Maju</th>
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
                $verifyPayload = [
                    'id' => $item->id,
                    'action' => route('koordinator.batch-ta.ujian.verifikasi', ['batchTa' => $batchTa->id, 'ujian' => $item->id]),
                    'jenis_ujian_label' => $item->jenis_ujian_label,
                    'judul_ta' => $ta->judul ?? '-',
                    'pembimbing_names' => collect([$ta?->pembimbing1?->user?->name, $ta?->pembimbing2?->user?->name])->filter()->implode(' & ') ?: '-',
                    'status_dokumen' => $item->status_dokumen,
                    'status_dokumen_input' => $item->status_dokumen === 'berkas_kurang' ? 'berkas_kurang' : 'berkas_lengkap',
                    'pembimbing_1_id' => $ta?->dosen_pembimbing_1_id,
                    'pembimbing_2_id' => $ta?->dosen_pembimbing_2_id,
                    'dosen_penguji_1_id' => $item->dosen_penguji_1_id ? (string) $item->dosen_penguji_1_id : '',
                    'dosen_penguji_2_id' => $item->dosen_penguji_2_id ? (string) $item->dosen_penguji_2_id : '',
                    'catatan_verifikasi_ta' => $item->catatan_verifikasi_ta ?? '',
                    'status_persetujuan_pembimbing' => $item->status_persetujuan_pembimbing,
                    'catatan_persetujuan_pembimbing' => $item->catatan_persetujuan_pembimbing ?? '',
                ];
              @endphp
              <tr class="{{ $item->status_dokumen === 'menunggu_verifikasi' ? 'table-warning' : '' }}">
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
                  <span class="badge bg-light text-dark border ms-1">Batch {{ $item->batch_pengajuan ?? 1 }}</span>
                </td>

                <td class="px-3 py-2.5 text-nowrap">
                  <div class="d-flex flex-column align-items-start gap-1">
                    @if ($item->file_persyaratan)
                      <a href="{{ asset('storage/' . $item->file_persyaratan) }}" target="_blank" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1 py-0.5 px-2">
                        <i class="bi bi-file-earmark-arrow-down text-primary"></i>
                        <span>Unduh Berkas</span>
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
                    @if ($item->status_dokumen === 'berkas_lengkap')
                      <span class="badge bg-success-subtle text-success border border-success-subtle">Berkas Lengkap &amp; Valid</span>
                    @elseif ($item->status_dokumen === 'berkas_kurang')
                      <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Berkas Kurang</span>
                    @else
                      <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Menunggu Verifikasi</span>
                    @endif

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

                  @if ($item->catatan_verifikasi_ta)
                    <div class="text-secondary small text-truncate" style="max-width: 260px;" title="{{ $item->catatan_verifikasi_ta }}">
                      <i class="bi bi-chat-left-text me-1"></i>{{ $item->catatan_verifikasi_ta }}
                    </div>
                  @endif
                </td>

                <td class="px-3 py-2.5">
                  @if ($item->penguji1 || $item->penguji2)
                    <div class="small mb-1">
                      <div><strong class="text-secondary">P1:</strong> <span class="text-dark">{{ $item->penguji1->user->name ?? '-' }}</span></div>
                      <div><strong class="text-secondary">P2:</strong> <span class="text-dark">{{ $item->penguji2->user->name ?? '-' }}</span></div>
                    </div>
                  @else
                    <div class="text-secondary small mb-1 fst-italic">Penguji belum ditetapkan</div>
                  @endif
                  @if ($item->tanggal_ujian)
                    <span class="fw-semibold text-dark d-block">{{ $item->tanggal_ujian->format('d M Y') }}</span>
                    <span class="text-secondary small">{{ $item->ruangan ?? 'Ruangan belum ditentukan' }}</span>
                  @else
                    <span class="text-secondary small">Belum dijadwalkan BAAK</span>
                  @endif
                </td>

                @if ($canManage)
                  <td class="px-3 py-2.5 text-end text-nowrap">
                    <button type="button"
                            @click='openVerify(@json($verifyPayload))'
                            class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1">
                      <i class="bi bi-check2-square"></i>
                      <span>Verifikasi Berkas</span>
                    </button>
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

  @if ($canManage)
    <!-- MODAL VERIFIKASI BERKAS KOORDINATOR TA -->
    <div x-show="verifyModalOpen"
         x-cloak
         class="position-fixed top-0 start-0 w-100 h-100"
         style="background: rgba(15, 23, 42, 0.55); z-index: 1055;"
         @keydown.escape.window="verifyModalOpen = false">
      <div class="w-100 h-100 d-flex align-items-center justify-content-center p-3" @click.self="verifyModalOpen = false">
        <div class="bg-white rounded-3 shadow-lg w-100 d-flex flex-column overflow-hidden" style="max-width: 560px; max-height: 90vh;">
          <div class="d-flex align-items-start justify-content-between p-3 p-md-4 border-bottom flex-shrink-0">
            <div class="pe-3">
              <h2 class="h6 fw-bold text-dark mb-1">Verifikasi Berkas &amp; Penetapan Penguji (Koordinator TA)</h2>
              <p class="text-secondary small mb-0">Peran Anda: Koordinator TA — memeriksa kelengkapan berkas dan menetapkan 2 Dosen Penguji pada ruang <strong>{{ $batchTa->nama }}</strong>.</p>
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
                  <div class="text-secondary small fst-italic mt-0.5">
                    <i class="bi bi-lock me-1"></i>Keputusan Form Siap Maju hanya dapat diisi oleh Dosen Pembimbing tim ini.
                  </div>
                </div>

                <!-- Input Editable Koordinator: Kelengkapan Berkas -->
                <div>
                  <label class="form-label fw-semibold text-dark small mb-2">Keputusan Kelengkapan Berkas <span class="text-danger">*</span></label>
                  <div class="d-flex gap-2">
                    <label class="btn btn-outline-success btn-sm flex-fill d-flex align-items-center justify-content-center gap-2 py-2 cursor-pointer mb-0">
                      <input type="radio" name="status_dokumen" value="berkas_lengkap" x-model="selectedUjian.status_dokumen_input" class="form-check-input mt-0">
                      <span class="fw-semibold">Lengkap &amp; Valid</span>
                    </label>
                    <label class="btn btn-outline-danger btn-sm flex-fill d-flex align-items-center justify-content-center gap-2 py-2 cursor-pointer mb-0">
                      <input type="radio" name="status_dokumen" value="berkas_kurang" x-model="selectedUjian.status_dokumen_input" class="form-check-input mt-0">
                      <span class="fw-semibold">Kurang Lengkap</span>
                    </label>
                  </div>
                </div>

                <!-- Input Editable Koordinator: 2 Dosen Penguji -->
                <div x-show="selectedUjian.status_dokumen_input === 'berkas_lengkap'" class="p-3 rounded border bg-light d-flex flex-column gap-2">
                  <div>
                    <span class="fw-semibold text-dark small d-block">Penetapan 2 Dosen Penguji <span class="text-danger">*</span></span>
                    <span class="text-secondary small">Pilih 2 dosen berbeda yang bukan merupakan Dosen Pembimbing tim ini.</span>
                  </div>
                  <div class="row g-2">
                    <div class="col-12 col-sm-6">
                      <label class="form-label fw-semibold text-secondary small mb-1">Dosen Penguji 1 <span class="text-danger">*</span></label>
                      <select name="dosen_penguji_1_id"
                              x-model="selectedUjian.dosen_penguji_1_id"
                              :required="selectedUjian.status_dokumen_input === 'berkas_lengkap'"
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
                              :required="selectedUjian.status_dokumen_input === 'berkas_lengkap'"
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

                <div>
                  <label class="form-label fw-semibold text-dark small mb-1">Catatan Evaluasi Koordinator TA</label>
                  <textarea name="catatan_verifikasi_ta"
                            rows="3"
                            placeholder="Tuliskan catatan kelengkapan atau kekurangan berkas untuk mahasiswa..."
                            class="form-control form-control-sm"
                            :value="selectedUjian.catatan_verifikasi_ta"></textarea>
                </div>
              </div>

              <div class="d-flex align-items-center justify-content-end gap-2 p-3 border-top bg-light flex-shrink-0">
                <button type="button" class="btn btn-sm btn-outline-secondary" @click="verifyModalOpen = false">Batal</button>
                <button type="submit" class="btn btn-sm btn-dark d-inline-flex align-items-center gap-1.5">
                  <i class="bi bi-check2-circle"></i>
                  <span>Simpan Verifikasi Berkas</span>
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
