@extends('layouts.notion')

@section('title', 'Kelola Topik & Dospem - ' . $batchTa->nama)
@section('breadcrumb', 'Daftar TA / ' . $batchTa->nama . ' / Kelola Topik & Dospem')

@section('content')
@php
  $badge = $batchTa->statusBadge;
  $canManage = $batchTa->isManagedBy(auth()->user());
  $hasCreateErrors = $canManage && $errors->any() && old('_form_mode') === 'create';
  $hasEditErrors = $canManage && $errors->any() && old('_form_mode') === 'edit';
  $initialEditTopikId = $hasEditErrors ? (int) old('_edit_topik_id', 0) : 0;
  $oldDosenIds = collect(old('dosen_ids', []))->map(fn ($id) => (int) $id)->values()->all();

  $dosenCatalog = $dosenList->map(function ($dosen) {
      return [
          'id' => (int) $dosen->id,
          'name' => $dosen->user->name ?? '-',
          'kode' => $dosen->kode_dosen ?? '-',
          'prodi' => $dosen->prodi ?? '-',
      ];
  })->values()->all();
@endphp

<div class="d-flex flex-column gap-4"
     x-data="{
        activeTab: 'topik',
        createModal: {{ $hasCreateErrors ? 'true' : 'false' }},
        editModal: {{ $hasEditErrors ? 'true' : 'false' }},
        dosenSearchCreate: '',
        dosenSearchEdit: '',
        createDosenIds: @js($hasCreateErrors ? $oldDosenIds : []),
        editForm: {
            id: {{ $initialEditTopikId }},
            action: '{{ $initialEditTopikId ? route('koordinator.batch-ta.topik.update', ['batchTa' => $batchTa->id, 'topik' => $initialEditTopikId]) : '' }}',
            judul_topik: @js($hasEditErrors ? old('judul_topik', '') : ''),
            prodi: @js($hasEditErrors ? old('prodi', 'S1 Informatika') : 'S1 Informatika'),
            bidang: @js($hasEditErrors ? old('bidang', '') : ''),
            kuota: {{ $hasEditErrors ? (int) old('kuota', 99) : 99 }},
            deskripsi: @js($hasEditErrors ? old('deskripsi', '') : ''),
            status: @js($hasEditErrors ? old('status', 'dipublikasikan') : 'dipublikasikan'),
            dosen_ids: @js($hasEditErrors ? $oldDosenIds : []),
        },
        toggleDosen(listName, id) {
            const target = listName === 'create' ? this.createDosenIds : this.editForm.dosen_ids;
            const idx = target.indexOf(id);
            if (idx === -1) {
                target.push(id);
            } else {
                target.splice(idx, 1);
            }
        },
        rankOf(listName, id) {
            const target = listName === 'create' ? this.createDosenIds : this.editForm.dosen_ids;
            const idx = target.indexOf(id);
            return idx === -1 ? null : idx + 1;
        },
        openEdit(payload) {
            this.editForm.id = payload.id;
            this.editForm.action = payload.action;
            this.editForm.judul_topik = payload.judul_topik;
            this.editForm.prodi = payload.prodi;
            this.editForm.bidang = payload.bidang || '';
            this.editForm.kuota = payload.kuota || 99;
            this.editForm.deskripsi = payload.deskripsi || '';
            this.editForm.status = payload.status || 'dipublikasikan';
            this.editForm.dosen_ids = [...payload.dosen_ids];
            this.dosenSearchEdit = '';
            this.editModal = true;
        }
     }">

  <!-- Header Kontekstual Ruang TA -->
  @component('batch-ta.partials.workspace-header', [
      'batchTa' => $batchTa,
      'activePage' => 'topik',
      'heading' => $canManage ? 'Kelola Topik & Calon Dosen Pembimbing' : 'Daftar Topik & Calon Dosen Pembimbing',
      'subtitle' => $canManage
          ? 'Seluruh topik, susunan multi-dospem, publikasi katalog, dan batas Tahap 1 di halaman ini terkunci otomatis pada ruang <strong>' . e($batchTa->nama) . '</strong>.'
          : 'Menampilkan arsip daftar topik, susunan multi-dospem, dan rekap proposal diterima pada ruang <strong>' . e($batchTa->nama) . '</strong> dalam mode hanya lihat.',
  ])
    @if ($canManage)
      @slot('contextActions')
        <button type="button"
                @click="createModal = true"
                class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-plus-lg"></i>
          <span>Tambah Topik &amp; Dospem</span>
        </button>
      @endslot
    @endif
  @endcomponent

  <!-- Banner Mode Arsip jika Ruang TA Ditutup -->
  @if (! $batchTa->isBuka() && $canManage)
    <div class="alert alert-secondary border border-secondary-subtle d-flex align-items-start gap-2.5 mb-0" role="alert">
      <i class="bi bi-archive fs-5 shrink-0 mt-0.5"></i>
      <div class="small">
        <strong class="d-block text-dark">Ruang TA Berstatus Arsip / Ditutup</strong>
        <span>Ruang ini tidak sedang dibuka untuk pendaftaran mahasiswa baru, namun Koordinator tetap dapat meninjau atau merapikan arsip daftar topik periode {{ $batchTa->tahun_ajaran }}.</span>
      </div>
    </div>
  @endif

  <!-- 4 Kartu Metrik Scoped -->
  <div class="row g-3">
    <div class="col-6 col-xl-3">
      <div class="card shadow-sm border-light-subtle h-100 p-3 bg-white">
        <span class="text-secondary small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Topik Terpublikasi
        </span>
        <p class="h4 fw-bold text-dark mb-0">{{ $totalDipublikasikan }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">
          Dari total {{ $totalTopik }} topik di ruang ini
        </span>
      </div>
    </div>

    <div class="col-6 col-xl-3">
      <div class="card shadow-sm border-light-subtle h-100 p-3 bg-white">
        <span class="text-secondary small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Proposal Topik Masuk
        </span>
        <p class="h4 fw-bold text-dark mb-0">{{ $totalProposalMasuk }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">
          Diajukan oleh kelompok di ruang ini
        </span>
      </div>
    </div>

    <div class="col-6 col-xl-3">
      <div class="card shadow-sm border-success-subtle h-100 p-3 bg-white">
        <span class="text-success-emphasis small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Proposal Topik Diterima
        </span>
        <p class="h4 fw-bold text-success mb-0">{{ $totalProposalDiterima }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">
          Sudah terhubung ke bimbingan resmi
        </span>
      </div>
    </div>

    <div class="col-6 col-xl-3">
      <div class="card shadow-sm border-light-subtle h-100 p-3 bg-white">
        <span class="text-secondary small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
          Dosen Pembimbing Terlibat
        </span>
        <p class="h4 fw-bold text-dark mb-0">{{ $totalDospemTerlibat }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">
          Calon pembimbing unik terdaftar
        </span>
      </div>
    </div>
  </div>

  <!-- Navigasi Tab Internal -->
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-inline-flex flex-wrap align-items-center gap-1 bg-white p-1 rounded border shadow-xs">
      <button type="button"
              @click="activeTab = 'topik'"
              :class="activeTab === 'topik' ? 'btn-dark' : 'btn-light text-secondary border-0'"
              class="btn btn-sm d-inline-flex align-items-center gap-1.5 px-3">
        <i class="bi bi-list-ul"></i>
        <span>Daftar Topik &amp; Calon Dospem ({{ $topikList->count() }})</span>
      </button>
      <button type="button"
              @click="activeTab = 'rekap'"
              :class="activeTab === 'rekap' ? 'btn-dark' : 'btn-light text-secondary border-0'"
              class="btn btn-sm d-inline-flex align-items-center gap-1.5 px-3">
        <i class="bi bi-file-earmark-check"></i>
        <span>Rekap Proposal Topik Diterima</span>
        @if ($rekapLolos->isNotEmpty())
          <span class="badge bg-success rounded-pill ms-1">{{ $rekapLolos->count() }}</span>
        @endif
      </button>
    </div>
  </div>

  <!-- TAB 1: DAFTAR TOPIK & CALON DOSPEM -->
  <div x-show="activeTab === 'topik'" x-cloak>
    <div class="card shadow-sm border-light-subtle bg-white">
      <div class="card-header bg-white py-3">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
          <div>
            <h2 class="h6 fw-bold text-dark mb-0">Daftar Topik Penelitian ({{ $batchTa->nama }})</h2>
            <p class="text-secondary small mb-0">Atur calon dosen pembimbing, publikasi blind katalog, penutupan Tahap 1, atau ubah data topik.</p>
          </div>

          <form method="GET" action="{{ route('koordinator.batch-ta.topik.index', $batchTa) }}" class="d-flex flex-wrap align-items-center gap-2">
            <select name="prodi" class="form-select form-select-sm" style="width: auto;">
              <option value="">Semua Prodi</option>
              @foreach (['S1 Informatika', 'S1 Sistem Informasi', 'S1 Teknik Elektro', 'Semua Prodi'] as $prodiOpt)
                <option value="{{ $prodiOpt }}" @selected($selectedProdi === $prodiOpt)>{{ $prodiOpt }}</option>
              @endforeach
            </select>

            <select name="status" class="form-select form-select-sm" style="width: auto;">
              <option value="">Semua Status</option>
              <option value="dipublikasikan" @selected($selectedStatus === 'dipublikasikan')>Dipublikasikan</option>
              <option value="draft" @selected($selectedStatus === 'draft')>Draft</option>
              <option value="ditutup" @selected($selectedStatus === 'ditutup')>Ditutup</option>
            </select>

            <div class="input-group input-group-sm" style="width: 220px;">
              <span class="input-group-text bg-white text-secondary">
                <i class="bi bi-search"></i>
              </span>
              <input type="text"
                     name="search"
                     value="{{ $search }}"
                     class="form-control"
                     placeholder="Cari judul atau dosen...">
            </div>

            <button type="submit" class="btn btn-sm btn-outline-dark">Filter</button>

            @if ($selectedProdi !== '' || $selectedStatus !== '' || $search !== '')
              <a href="{{ route('koordinator.batch-ta.topik.index', $batchTa) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            @endif
          </form>
        </div>
      </div>

      @if ($topikList->isEmpty())
        <div class="card-body py-5 text-center">
          <div class="mx-auto mb-3 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
            <i class="bi bi-lightbulb fs-4 text-secondary"></i>
          </div>
          <h3 class="h6 fw-bold text-dark mb-1">Belum Ada Topik di Ruang Ini</h3>
          <p class="text-secondary small mb-3">
            @if ($selectedProdi !== '' || $selectedStatus !== '' || $search !== '')
              Tidak ada topik yang cocok dengan kriteria filter saat ini.
            @elseif ($canManage)
              Tambahkan topik penelitian beserta daftar calon dosen pembimbing untuk ruang {{ $batchTa->nama }}.
            @else
              Belum ada topik penelitian yang terdaftar pada ruang {{ $batchTa->nama }}.
            @endif
          </p>
          @if ($canManage)
            <button type="button" @click="createModal = true" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
              <i class="bi bi-plus-lg"></i>
              <span>Tambah Topik &amp; Dospem</span>
            </button>
          @endif
        </div>
      @else
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
            <thead class="table-light">
              <tr>
                <th class="py-2.5 px-3">Topik &amp; Bidang</th>
                <th class="py-2.5 px-3">Calon Dosen Pembimbing</th>
                <th class="py-2.5 px-3">Prodi</th>
                <th class="py-2.5 px-3">Proposal</th>
                <th class="py-2.5 px-3">Publikasi</th>
                <th class="py-2.5 px-3">Tahap 1</th>
                @if ($canManage)
                  <th class="py-2.5 px-3 text-end">Aksi Koordinator</th>
                @endif
              </tr>
            </thead>
            <tbody>
              @foreach ($topikList as $topik)
                @php
                  $topikBadge = $topik->statusBadge;
                  $assignedDosens = $topik->dosens->isNotEmpty()
                      ? $topik->dosens
                      : ($topik->dosen ? collect([$topik->dosen]) : collect());
                  $editPayload = [
                      'id' => $topik->id,
                      'action' => route('koordinator.batch-ta.topik.update', ['batchTa' => $batchTa->id, 'topik' => $topik->id]),
                      'judul_topik' => $topik->judul_topik,
                      'prodi' => $topik->prodi,
                      'bidang' => $topik->bidang,
                      'kuota' => (int) $topik->kuota,
                      'deskripsi' => $topik->deskripsi,
                      'status' => $topik->status,
                      'dosen_ids' => $assignedDosens->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                  ];
                @endphp
                <tr>
                  <td class="px-3 py-2.5" style="min-width: 240px; max-width: 340px;">
                    <p class="fw-semibold text-dark mb-0">{{ $topik->judul_topik }}</p>
                    <span class="text-secondary small d-block">{{ $topik->bidang ?: 'Umum' }}</span>
                    @if ($topik->deskripsi)
                      <span class="text-secondary small d-block">{{ \Illuminate\Support\Str::limit($topik->deskripsi, 90) }}</span>
                    @endif
                  </td>

                  <td class="px-3 py-2.5" style="min-width: 210px;">
                    <div class="d-flex flex-wrap gap-1">
                      @forelse ($assignedDosens as $idx => $dospem)
                        <span class="badge bg-light text-dark border fw-normal">
                          <span class="fw-semibold text-primary">#{{ $dospem->pivot->urutan ?? ($idx + 1) }}</span>
                          {{ $dospem->user->name ?? '-' }}
                          @if ($dospem->kode_dosen)
                            <span class="text-secondary">({{ $dospem->kode_dosen }})</span>
                          @endif
                        </span>
                      @empty
                        <span class="text-secondary small">-</span>
                      @endforelse
                    </div>
                  </td>

                  <td class="px-3 py-2.5 text-nowrap">{{ $topik->prodi }}</td>

                  <td class="px-3 py-2.5 text-nowrap">
                    <span class="badge bg-light text-dark border">{{ $topik->proposals_count ?? 0 }} Masuk</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $topik->lolos_count ?? 0 }} Diterima</span>
                  </td>

                  <td class="px-3 py-2.5 text-nowrap">
                    <span class="badge {{ $topikBadge['class'] }}">{{ $topikBadge['label'] }}</span>
                  </td>

                  <td class="px-3 py-2.5 text-nowrap">
                    @if ($topik->tahap1_selesai)
                      <span class="badge bg-dark text-white">Tahap 1 Selesai</span>
                    @else
                      <span class="badge bg-light text-secondary border">Terbuka</span>
                    @endif
                  </td>

                  @if ($canManage)
                    <td class="px-3 py-2.5 text-end text-nowrap">
                      <div class="d-inline-flex align-items-center gap-1">
                        <button type="button"
                                @click='openEdit(@json($editPayload))'
                                class="btn btn-xs btn-outline-dark"
                                style="font-size: 0.75rem; padding: 0.25rem 0.55rem;"
                                title="Edit Topik & Calon Dospem">
                          <i class="bi bi-pencil"></i>
                          <span>Edit</span>
                        </button>

                        <form method="POST"
                              action="{{ route('koordinator.batch-ta.topik.publikasi', ['batchTa' => $batchTa->id, 'topik' => $topik->id]) }}"
                              class="m-0">
                          @csrf
                          @method('PATCH')
                          <button type="submit"
                                  class="btn btn-xs {{ $topik->isDipublikasikan() ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                  style="font-size: 0.75rem; padding: 0.25rem 0.55rem;"
                                  title="{{ $topik->isDipublikasikan() ? 'Tarik ke Draft' : 'Publikasikan Topik' }}">
                            <i class="bi {{ $topik->isDipublikasikan() ? 'bi-eye-slash' : 'bi-broadcast' }}"></i>
                            <span>{{ $topik->isDipublikasikan() ? 'Draft' : 'Publikasikan' }}</span>
                          </button>
                        </form>

                        <form method="POST"
                              action="{{ route('koordinator.batch-ta.topik.tahap1', ['batchTa' => $batchTa->id, 'topik' => $topik->id]) }}"
                              class="m-0">
                          @csrf
                          @method('PATCH')
                          <button type="submit"
                                  class="btn btn-xs {{ $topik->tahap1_selesai ? 'btn-outline-warning' : 'btn-outline-primary' }}"
                                  style="font-size: 0.75rem; padding: 0.25rem 0.55rem;"
                                  title="{{ $topik->tahap1_selesai ? 'Buka Kembali Tahap 1' : 'Tandai Tahap 1 Selesai' }}">
                            <i class="bi {{ $topik->tahap1_selesai ? 'bi-unlock' : 'bi-check2-circle' }}"></i>
                            <span>{{ $topik->tahap1_selesai ? 'Buka T1' : 'Tutup T1' }}</span>
                          </button>
                        </form>

                        <form method="POST"
                              action="{{ route('koordinator.batch-ta.topik.destroy', ['batchTa' => $batchTa->id, 'topik' => $topik->id]) }}"
                              class="m-0"
                              onsubmit="return confirm('Hapus topik ini dari ruang TA?');">
                          @csrf
                          @method('DELETE')
                          <button type="submit"
                                  class="btn btn-xs btn-outline-danger"
                                  style="font-size: 0.75rem; padding: 0.25rem 0.55rem;"
                                  @disabled(($topik->proposals_count ?? 0) > 0)
                                  title="{{ ($topik->proposals_count ?? 0) > 0 ? 'Tidak dapat dihapus karena sudah ada proposal' : 'Hapus Topik' }}">
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  @endif
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  </div>

  <!-- TAB 2: REKAP PROPOSAL TOPIK DITERIMA (SCOPED) -->
  <div x-show="activeTab === 'rekap'" x-cloak>
    <div class="card shadow-sm border-light-subtle bg-white">
      <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
        <div>
          <h2 class="h6 fw-bold text-dark mb-0">Rekapitulasi Proposal Topik Diterima ({{ $batchTa->nama }})</h2>
          <p class="text-secondary small mb-0">Daftar kelompok mahasiswa yang Proposal Topiknya telah disetujui calon dosen pembimbing pada ruang ini.</p>
        </div>
        <a href="{{ route('koordinator.rekap-proposal', ['batch_ta_id' => $batchTa->id]) }}"
           class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5 shrink-0">
          <i class="bi bi-printer"></i>
          <span>Halaman Cetak Rekap</span>
        </a>
      </div>

      @if ($rekapLolos->isEmpty())
        <div class="card-body py-5 text-center text-secondary small">
          Belum ada Proposal Topik yang berstatus diterima pada ruang <strong>{{ $batchTa->nama }}</strong>.
        </div>
      @else
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
            <thead class="table-light">
              <tr>
                <th class="py-2.5 px-3">Kelompok Mahasiswa</th>
                <th class="py-2.5 px-3">Topik &amp; Judul Proposal Topik</th>
                <th class="py-2.5 px-3">Dosen Pembimbing (Keputusan)</th>
                <th class="py-2.5 px-3 text-nowrap">Tanggal Keputusan</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($rekapLolos as $item)
                @php
                  $members = $item->anggota && $item->anggota->isNotEmpty()
                      ? $item->anggota
                      : ($item->mahasiswa ? collect([$item->mahasiswa]) : collect());
                  $pembimbingDisplay = $item->reviewer->user->name
                      ?? $item->topik?->dosens?->first()?->user?->name
                      ?? $item->topik?->dosen?->user?->name
                      ?? '-';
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
                    <span class="text-secondary small">{{ $item->mahasiswa->prodi ?? '-' }}</span>
                  </td>
                  <td class="px-3 py-2.5">
                    <p class="fw-semibold text-dark mb-0">{{ $item->judul_proposal }}</p>
                    <span class="text-secondary small">Topik: {{ $item->topik->judul_topik ?? '-' }}</span>
                  </td>
                  <td class="px-3 py-2.5 text-nowrap">
                    <span class="fw-semibold text-dark d-block">{{ $pembimbingDisplay }}</span>
                    @if ($item->reviewer?->kode_dosen)
                      <span class="text-secondary small">Kode: {{ $item->reviewer->kode_dosen }}</span>
                    @endif
                  </td>
                  <td class="px-3 py-2.5 text-nowrap text-secondary">
                    {{ $item->tanggal_keputusan ? $item->tanggal_keputusan->format('d M Y') : '-' }}
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  </div>

  @if ($canManage)
  <!-- MODAL TAMBAH TOPIK & MULTI-DOSPEM (KONTEKS BATCH TERKUNCI) -->
  <div x-show="createModal"
       x-cloak
       class="position-fixed top-0 start-0 w-100 h-100"
       style="background: rgba(15, 23, 42, 0.55); z-index: 1055;"
       @keydown.escape.window="createModal = false">
    <div class="w-100 h-100 d-flex align-items-center justify-content-center p-3" @click.self="createModal = false">
      <div class="bg-white rounded-3 shadow-lg w-100 d-flex flex-column overflow-hidden" style="max-width: 680px; max-height: 90vh;">
        <div class="d-flex align-items-start justify-content-between p-3 p-md-4 border-bottom shrink-0">
          <div class="pe-3">
            <h2 class="h6 fw-bold text-dark mb-1">Tambah Topik &amp; Calon Dosen Pembimbing</h2>
            <p class="text-secondary small mb-0">Topik otomatis didaftarkan ke ruang <strong>{{ $batchTa->nama }}</strong> ({{ $batchTa->tahun_ajaran }}).</p>
          </div>
          <button type="button" class="btn-close flex-shrink-0" aria-label="Tutup" @click="createModal = false"></button>
        </div>

        <form method="POST" action="{{ route('koordinator.batch-ta.topik.store', $batchTa) }}" class="d-flex flex-column overflow-hidden" style="min-height: 0;">
          @csrf
          <input type="hidden" name="_form_mode" value="create">
          <template x-for="id in createDosenIds" :key="'create-dosen-' + id">
            <input type="hidden" name="dosen_ids[]" :value="id">
          </template>

          <div class="p-3 p-md-4 overflow-y-auto d-flex flex-column gap-3" style="min-height: 0;">
            @if ($hasCreateErrors)
              <div class="alert alert-danger py-2 px-3 small mb-0">
                <ul class="mb-0 ps-3">
                  @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                  @endforeach
                </ul>
              </div>
            @endif

            <div class="p-2.5 rounded bg-light border d-flex align-items-center justify-content-between gap-2">
              <div>
                <span class="text-secondary text-uppercase fw-semibold d-block" style="font-size: 10px; letter-spacing: 0.4px;">Ruang TA Terkunci</span>
                <span class="fw-bold text-dark small">{{ $batchTa->nama }} ({{ $batchTa->tahun_ajaran }})</span>
              </div>
              <span class="badge {{ $badge['class'] }}">{{ $badge['label'] }}</span>
            </div>

            <div>
              <label for="create_judul_topik" class="form-label small fw-semibold text-dark mb-1">Judul Topik Penelitian <span class="text-danger">*</span></label>
              <input id="create_judul_topik"
                     type="text"
                     name="judul_topik"
                     value="{{ $hasCreateErrors ? old('judul_topik') : '' }}"
                     required
                     placeholder="Contoh: Deteksi Anomali Jaringan Berbasis Deep Learning"
                     class="form-control form-control-sm">
            </div>

            <div class="row g-2">
              <div class="col-md-4">
                <label for="create_prodi" class="form-label small fw-semibold text-dark mb-1">Program Studi Tujuan <span class="text-danger">*</span></label>
                <select id="create_prodi" name="prodi" class="form-select form-select-sm" required>
                  @foreach (['S1 Informatika', 'S1 Sistem Informasi', 'S1 Teknik Elektro', 'Semua Prodi'] as $prodiOpt)
                    <option value="{{ $prodiOpt }}" @selected(($hasCreateErrors ? old('prodi') : 'S1 Informatika') === $prodiOpt)>{{ $prodiOpt }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-3">
                <label for="create_bidang" class="form-label small fw-semibold text-dark mb-1">Bidang / Peminatan</label>
                <input id="create_bidang"
                       type="text"
                       name="bidang"
                       value="{{ $hasCreateErrors ? old('bidang') : '' }}"
                       placeholder="Misal: Keamanan Siber"
                       class="form-control form-control-sm">
              </div>
              <div class="col-md-2">
                <label for="create_kuota" class="form-label small fw-semibold text-dark mb-1">Kuota Kelompok</label>
                <input id="create_kuota" type="number" name="kuota" min="1" max="100"
                       value="{{ $hasCreateErrors ? old('kuota', 99) : 99 }}" class="form-control form-control-sm">
              </div>
              <div class="col-md-3">
                <label for="create_status" class="form-label small fw-semibold text-dark mb-1">Status Awal</label>
                <select id="create_status" name="status" class="form-select form-select-sm">
                  <option value="dipublikasikan" @selected(($hasCreateErrors ? old('status', 'dipublikasikan') : 'dipublikasikan') === 'dipublikasikan')>Dipublikasikan</option>
                  <option value="draft" @selected(($hasCreateErrors ? old('status') : '') === 'draft')>Draft</option>
                </select>
              </div>
            </div>

            <div>
              <label for="create_deskripsi" class="form-label small fw-semibold text-dark mb-1">Deskripsi &amp; Ruang Lingkup</label>
              <textarea id="create_deskripsi"
                        name="deskripsi"
                        rows="3"
                        placeholder="Ringkasan latar belakang atau target penelitian..."
                        class="form-control form-control-sm">{{ $hasCreateErrors ? old('deskripsi') : '' }}</textarea>
            </div>

            <div>
              <div class="d-flex align-items-center justify-content-between mb-1">
                <label class="form-label small fw-semibold text-dark mb-0">
                  Calon Dosen Pembimbing (Multi-Dospem) <span class="text-danger">*</span>
                </label>
                <span class="badge bg-light text-dark border" x-text="createDosenIds.length + ' dipilih'"></span>
              </div>
              <input type="text"
                     x-model="dosenSearchCreate"
                     placeholder="Cari nama atau kode dosen..."
                     class="form-control form-control-sm mb-2">
              <div class="border rounded p-2 d-flex flex-column gap-1 overflow-y-auto" style="max-height: 185px;">
                @foreach ($dosenCatalog as $dosenItem)
                  <label class="d-flex align-items-center justify-content-between gap-2 px-2 py-1.5 rounded bg-light-subtle border cursor-pointer small mb-0"
                         x-show="dosenSearchCreate.trim() === '' || @js(strtolower($dosenItem['name'] . ' ' . $dosenItem['kode'])).includes(dosenSearchCreate.trim().toLowerCase())">
                    <span class="d-inline-flex align-items-center gap-2 min-w-0">
                      <input type="checkbox"
                             class="form-check-input mt-0"
                             :checked="createDosenIds.includes({{ $dosenItem['id'] }})"
                             @change="toggleDosen('create', {{ $dosenItem['id'] }})">
                      <span class="text-dark fw-medium text-truncate">{{ $dosenItem['name'] }}</span>
                      <span class="text-secondary">({{ $dosenItem['kode'] }})</span>
                    </span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle"
                          x-show="rankOf('create', {{ $dosenItem['id'] }}) !== null"
                          x-text="'#' + rankOf('create', {{ $dosenItem['id'] }})"></span>
                  </label>
                @endforeach
              </div>
              <span class="text-secondary small d-block mt-1">Urutan klik menentukan urutan preferensi (#1, #2, ...) pada daftar calon pembimbing.</span>
            </div>
          </div>

          <div class="d-flex align-items-center justify-content-end gap-2 p-3 border-top bg-light shrink-0">
            <button type="button" class="btn btn-sm btn-outline-secondary" @click="createModal = false">Batal</button>
            <button type="submit" class="btn btn-sm btn-dark d-inline-flex align-items-center gap-1.5">
              <i class="bi bi-check2"></i>
              <span>Simpan Topik</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- MODAL EDIT TOPIK & MULTI-DOSPEM -->
  <div x-show="editModal"
       x-cloak
       class="position-fixed top-0 start-0 w-100 h-100"
       style="background: rgba(15, 23, 42, 0.55); z-index: 1055;"
       @keydown.escape.window="editModal = false">
    <div class="w-100 h-100 d-flex align-items-center justify-content-center p-3" @click.self="editModal = false">
      <div class="bg-white rounded-3 shadow-lg w-100 d-flex flex-column overflow-hidden" style="max-width: 680px; max-height: 90vh;">
        <div class="d-flex align-items-start justify-content-between p-3 p-md-4 border-bottom shrink-0">
          <div class="pe-3">
            <h2 class="h6 fw-bold text-dark mb-1">Edit Topik &amp; Calon Dosen Pembimbing</h2>
            <p class="text-secondary small mb-0">Perubahan berlaku khusus di ruang <strong>{{ $batchTa->nama }}</strong>.</p>
          </div>
          <button type="button" class="btn-close flex-shrink-0" aria-label="Tutup" @click="editModal = false"></button>
        </div>

        <form method="POST" :action="editForm.action" class="d-flex flex-column overflow-hidden" style="min-height: 0;">
          @csrf
          @method('PUT')
          <input type="hidden" name="_form_mode" value="edit">
          <input type="hidden" name="_edit_topik_id" :value="editForm.id">
          <template x-for="id in editForm.dosen_ids" :key="'edit-dosen-' + id">
            <input type="hidden" name="dosen_ids[]" :value="id">
          </template>

          <div class="p-3 p-md-4 overflow-y-auto d-flex flex-column gap-3" style="min-height: 0;">
            @if ($hasEditErrors)
              <div class="alert alert-danger py-2 px-3 small mb-0">
                <ul class="mb-0 ps-3">
                  @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                  @endforeach
                </ul>
              </div>
            @endif

            <div>
              <label for="edit_judul_topik" class="form-label small fw-semibold text-dark mb-1">Judul Topik Penelitian <span class="text-danger">*</span></label>
              <input id="edit_judul_topik"
                     type="text"
                     name="judul_topik"
                     x-model="editForm.judul_topik"
                     required
                     class="form-control form-control-sm">
            </div>

            <div class="row g-2">
              <div class="col-md-4">
                <label for="edit_prodi" class="form-label small fw-semibold text-dark mb-1">Program Studi Tujuan <span class="text-danger">*</span></label>
                <select id="edit_prodi" name="prodi" x-model="editForm.prodi" class="form-select form-select-sm" required>
                  @foreach (['S1 Informatika', 'S1 Sistem Informasi', 'S1 Teknik Elektro', 'Semua Prodi'] as $prodiOpt)
                    <option value="{{ $prodiOpt }}">{{ $prodiOpt }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-3">
                <label for="edit_bidang" class="form-label small fw-semibold text-dark mb-1">Bidang / Peminatan</label>
                <input id="edit_bidang"
                       type="text"
                       name="bidang"
                       x-model="editForm.bidang"
                       class="form-control form-control-sm">
              </div>
              <div class="col-md-2">
                <label for="edit_kuota" class="form-label small fw-semibold text-dark mb-1">Kuota Kelompok</label>
                <input id="edit_kuota" type="number" name="kuota" min="1" max="100"
                       x-model="editForm.kuota" class="form-control form-control-sm">
              </div>
              <div class="col-md-3">
                <label for="edit_status" class="form-label small fw-semibold text-dark mb-1">Status</label>
                <select id="edit_status" name="status" x-model="editForm.status" class="form-select form-select-sm">
                  <option value="dipublikasikan">Dipublikasikan</option>
                  <option value="draft">Draft</option>
                  <option value="ditutup">Ditutup</option>
                </select>
              </div>
            </div>

            <div>
              <label for="edit_deskripsi" class="form-label small fw-semibold text-dark mb-1">Deskripsi &amp; Ruang Lingkup</label>
              <textarea id="edit_deskripsi"
                        name="deskripsi"
                        rows="3"
                        x-model="editForm.deskripsi"
                        class="form-control form-control-sm"></textarea>
            </div>

            <div>
              <div class="d-flex align-items-center justify-content-between mb-1">
                <label class="form-label small fw-semibold text-dark mb-0">
                  Calon Dosen Pembimbing (Multi-Dospem) <span class="text-danger">*</span>
                </label>
                <span class="badge bg-light text-dark border" x-text="editForm.dosen_ids.length + ' dipilih'"></span>
              </div>
              <input type="text"
                     x-model="dosenSearchEdit"
                     placeholder="Cari nama atau kode dosen..."
                     class="form-control form-control-sm mb-2">
              <div class="border rounded p-2 d-flex flex-column gap-1 overflow-y-auto" style="max-height: 185px;">
                @foreach ($dosenCatalog as $dosenItem)
                  <label class="d-flex align-items-center justify-content-between gap-2 px-2 py-1.5 rounded bg-light-subtle border cursor-pointer small mb-0"
                         x-show="dosenSearchEdit.trim() === '' || @js(strtolower($dosenItem['name'] . ' ' . $dosenItem['kode'])).includes(dosenSearchEdit.trim().toLowerCase())">
                    <span class="d-inline-flex align-items-center gap-2 min-w-0">
                      <input type="checkbox"
                             class="form-check-input mt-0"
                             :checked="editForm.dosen_ids.includes({{ $dosenItem['id'] }})"
                             @change="toggleDosen('edit', {{ $dosenItem['id'] }})">
                      <span class="text-dark fw-medium text-truncate">{{ $dosenItem['name'] }}</span>
                      <span class="text-secondary">({{ $dosenItem['kode'] }})</span>
                    </span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle"
                          x-show="rankOf('edit', {{ $dosenItem['id'] }}) !== null"
                          x-text="'#' + rankOf('edit', {{ $dosenItem['id'] }})"></span>
                  </label>
                @endforeach
              </div>
              <span class="text-secondary small d-block mt-1">Pilih satu atau lebih calon dosen pembimbing. Urutan klik menentukan urutan preferensi.</span>
            </div>
          </div>

          <div class="d-flex align-items-center justify-content-end gap-2 p-3 border-top bg-light shrink-0">
            <button type="button" class="btn btn-sm btn-outline-secondary" @click="editModal = false">Batal</button>
            <button type="submit" class="btn btn-sm btn-dark d-inline-flex align-items-center gap-1.5">
              <i class="bi bi-check2"></i>
              <span>Simpan Perubahan</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
  @endif

</div>
@endsection
