@extends('layouts.app')

@section('title', 'Notula & Logbook Bimbingan')
@section('breadcrumb', 'Notula & Logbook')

@section('content')
@php
  $autoEditId = session('edit_logbook_id');
  $autoEditPayload = null;
  if ($autoEditId && auth()->user()->isMahasiswa()) {
      $draftLog = $logbooks->firstWhere('id', (int) $autoEditId);
      if ($draftLog && $draftLog->canBeEditedByStudent()) {
          $autoEditPayload = [
              'id' => $draftLog->id,
              'dosen_id' => (string) ($draftLog->dosen_id ?: ($myTa?->dosen_pembimbing_1_id ?? '')),
              'tanggal' => $draftLog->tanggal?->format('Y-m-d') ?? date('Y-m-d'),
              'topik_progres' => $draftLog->displayTopik(),
              'tahap_seminar' => $draftLog->tahap_seminar ?: (($defaultTahap ?? '') ?: 'sempro'),
              'bab_progresses' => $draftLog->bab_progresses ?? ($draftLog->bab_progress ? [$draftLog->bab_progress] : []),
              'notula_bimbingan' => $draftLog->displayNotula(),
              'kendala' => $draftLog->kendala ?? '',
              'rencana_berikutnya' => $draftLog->rencana_berikutnya ?? '',
              'catatan_dosen' => $draftLog->catatan_dosen ?? '',
              'status_verifikasi' => $draftLog->status_verifikasi,
              'file_dokumen_mhs' => $draftLog->file_dokumen_mhs ? basename($draftLog->file_dokumen_mhs) : null,
          ];
      }
  }
  $tahapOptions = \App\Models\Logbook::TAHAP_SEMINAR_OPTIONS;
  $selectedTahap = $selectedTahap ?? null;
  $babOptions = [
      'BAB 1' => 'Pendahuluan',
      'BAB 2' => 'Landasan Teori',
      'BAB 3' => 'Analisis',
      'BAB 4' => 'Rancangan / Desain',
      'BAB 5' => 'Implementasi',
      'BAB 6' => 'Hasil & Pembahasan',
      'BAB 7' => 'Kesimpulan & Saran',
      'Pengujian' => '',
      'Lainnya' => '',
  ];
@endphp

<div class="d-flex flex-column gap-3" x-data="{ 
  viewMode: 'table',
  openCreateModal: false,
  editModalOpen: {{ $autoEditPayload ? 'true' : 'false' }},
  editLogbook: @js($autoEditPayload),
  detailModalOpen: false,
  detailLogbook: null,
  selectedLogbook: null,
  reviewDrawerOpen: false,
  openReview(log) {
    this.selectedLogbook = {
      ...log,
      status_verifikasi: log.status_verifikasi === 'revisi' ? 'revisi' : 'disetujui',
    };
    this.reviewDrawerOpen = true;
  },
  openEdit(log) {
    this.editLogbook = { ...log };
    this.editModalOpen = true;
  },
  openDetail(log) {
    this.detailLogbook = { ...log };
    this.detailModalOpen = true;
  }
}">

  @if (auth()->user()->isMahasiswa())
    @include('batch-ta.partials.student-course-header', ['activeStudentTab' => 'logbook'])
  @endif

  <!-- Header Halaman Akademik -->
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 pb-3 border-bottom">
    <div>
      <h1 class="h4 fw-bold text-dark mb-1">Notula &amp; Logbook Bimbingan TA</h1>
      <p class="text-secondary small mb-0">Catatan notula bimbingan bebas (free text), tindak lanjut revisi, dan ekspor PDF lampiran Surat Siap Maju.</p>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2 shrink-0">
      @if ((auth()->user()->isMahasiswa() && $myTa) || (auth()->user()->isDosen() && isset($bimbinganTaList) && $bimbinganTaList->isNotEmpty()))
        <div class="dropdown">
          <button type="button" class="btn btn-outline-dark btn-sm dropdown-toggle d-inline-flex align-items-center gap-1.5" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-printer"></i>
            <span>Ekspor Notula</span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
            @php
              $exportBaseParams = auth()->user()->isDosen() && isset($bimbinganTaList) && $bimbinganTaList->first()
                  ? ['tugas_akhir_id' => $bimbinganTaList->first()->id]
                  : [];
            @endphp
            <li>
              <a class="dropdown-item" target="_blank" href="{{ route('logbook.export', $exportBaseParams) }}">
                Semua Tahap Seminar
              </a>
            </li>
            <li><hr class="dropdown-divider"></li>
            @foreach ($tahapOptions as $tKey => $tLabel)
              <li>
                <a class="dropdown-item" target="_blank" href="{{ route('logbook.export', array_merge($exportBaseParams, ['tahap' => $tKey])) }}">
                  {{ $tLabel }}
                </a>
              </li>
            @endforeach
          </ul>
        </div>
      @endif

      @if (auth()->user()->isMahasiswa())
        <button @click="openCreateModal = true" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-pencil-square"></i>
          <span>Catat Notula</span>
        </button>
      @endif
    </div>
  </div>

  @if (auth()->user()->isMahasiswa() && $myTa)
    <div class="p-3 bg-white border rounded shadow-xs d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2" style="font-size: 0.8125rem;">
      <div class="d-flex flex-wrap align-items-center gap-2">
        @if ($myTa->kode_ta)
          <span class="badge bg-dark text-white font-monospace">{{ $myTa->kode_ta }}</span>
        @endif
        <span class="fw-bold text-dark">{{ Str::limit($myTa->judul, 70) }}</span>
        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $myTa->prodi }}</span>
      </div>
      @if ($myTa->anggota && $myTa->anggota->isNotEmpty())
        <div class="d-flex flex-wrap align-items-center gap-1.5 text-secondary small">
          <span class="fw-semibold text-dark">Kelompok:</span>
          @foreach ($myTa->anggota as $member)
            <span class="badge bg-light text-dark border">{{ $member->user->name ?? '-' }} ({{ $member->nim }})</span>
          @endforeach
        </div>
      @endif
    </div>
  @endif

  <!-- View Mode Switcher & Filter Controls -->
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="btn-group btn-group-sm" role="group">
      <button type="button" @click="viewMode = 'table'" 
              :class="viewMode === 'table' ? 'btn btn-dark' : 'btn btn-outline-secondary'"
              class="d-inline-flex align-items-center gap-1.5">
        <i class="bi bi-table"></i>
        <span>Tabel</span>
      </button>
      <button type="button" @click="viewMode = 'kanban'" 
              :class="viewMode === 'kanban' ? 'btn btn-dark' : 'btn btn-outline-secondary'"
              class="d-inline-flex align-items-center gap-1.5">
        <i class="bi bi-kanban"></i>
        <span>Papan</span>
      </button>
      <button type="button" @click="viewMode = 'list'" 
              :class="viewMode === 'list' ? 'btn btn-dark' : 'btn btn-outline-secondary'"
              class="d-inline-flex align-items-center gap-1.5">
        <i class="bi bi-list-ul"></i>
        <span>Daftar</span>
      </button>
    </div>

    <form method="GET" action="{{ route('logbook.index') }}" class="d-flex flex-wrap align-items-center gap-2">
      <select name="status" onchange="this.form.submit()" class="form-select form-select-sm" style="width: auto; font-size: 0.8125rem;">
        <option value="">Semua Status</option>
        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu Evaluasi</option>
        <option value="revisi" {{ request('status') === 'revisi' ? 'selected' : '' }}>Perlu Revisi</option>
        <option value="disetujui" {{ request('status') === 'disetujui' ? 'selected' : '' }}>Disetujui</option>
      </select>

      <select name="tahap" onchange="this.form.submit()" class="form-select form-select-sm" style="width: auto; font-size: 0.8125rem;">
        <option value="">Semua Tahap</option>
        @foreach ($tahapOptions as $tKey => $tLabel)
          <option value="{{ $tKey }}" {{ $selectedTahap === $tKey ? 'selected' : '' }}>{{ $tLabel }}</option>
        @endforeach
      </select>

      <select name="bab" onchange="this.form.submit()" class="form-select form-select-sm" style="width: auto; font-size: 0.8125rem;">
        <option value="">Semua Bab</option>
        @foreach (range(1, 7) as $babNumber)
          <option value="BAB {{ $babNumber }}" {{ $selectedBab === 'BAB '.$babNumber ? 'selected' : '' }}>BAB {{ $babNumber }}</option>
        @endforeach
      </select>

      @if ($selectedBab)
        <a href="{{ route('logbook.index', request()->except('bab', 'page')) }}" class="btn btn-outline-secondary btn-sm text-nowrap">Semua Bab</a>
      @endif
    </form>
  </div>

  <!-- VIEW 1: TABLE VIEW -->
  <div x-show="viewMode === 'table'" class="card shadow-sm border-light-subtle">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
        <thead class="table-light">
          <tr>
            <th class="py-2.5 px-3">Tanggal / Topik</th>
            @if (!auth()->user()->isMahasiswa())
              <th class="py-2.5 px-3">Mahasiswa</th>
            @endif
            <th class="py-2.5 px-3">Notula Bimbingan</th>
            <th class="py-2.5 px-3">Kendala / Rencana</th>
            <th class="py-2.5 px-3">Dokumen</th>
            <th class="py-2.5 px-3">Catatan Dosen</th>
            <th class="py-2.5 px-3">Status</th>
            <th class="py-2.5 px-3 text-center" style="width: 112px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($logbooks as $log)
            @php
              $editPayload = [
                  'id' => $log->id,
                  'dosen_id' => (string) ($log->dosen_id ?: ($myTa?->dosen_pembimbing_1_id ?? '')),
                  'tanggal' => $log->tanggal?->format('Y-m-d') ?? date('Y-m-d'),
                  'topik_progres' => $log->displayTopik(),
                  'tahap_seminar' => $log->tahap_seminar ?: (($defaultTahap ?? '') ?: 'sempro'),
                  'bab_progresses' => $log->bab_progresses ?? ($log->bab_progress ? [$log->bab_progress] : []),
                  'notula_bimbingan' => $log->displayNotula(),
                  'kendala' => $log->kendala ?? '',
                  'rencana_berikutnya' => $log->rencana_berikutnya ?? '',
                  'catatan_dosen' => $log->catatan_dosen ?? '',
                  'status_verifikasi' => $log->status_verifikasi,
                  'file_dokumen_mhs' => $log->file_dokumen_mhs ? basename($log->file_dokumen_mhs) : null,
              ];
              $memberNames = ($log->tugasAkhir->anggota && $log->tugasAkhir->anggota->isNotEmpty())
                  ? $log->tugasAkhir->anggota->map(fn ($m) => $m->user?->name)->filter()->implode(', ')
                  : ($log->tugasAkhir->mahasiswa?->user?->name ?? '-');
              $detailPayload = [
                  'tanggal_label' => $log->tanggal?->format('d M Y') ?? '-',
                  'topik' => $log->displayTopik(),
                  'tahap_label' => $log->tahapLabel(),
                  'dosen_nama' => $log->dosen?->user?->name,
                  'bab_list' => array_values($log->bab_progresses ?? ($log->bab_progress ? [$log->bab_progress] : [])),
                  'notula' => $log->displayNotula(),
                  'kendala' => $log->kendala,
                  'rencana' => $log->rencana_berikutnya,
                  'catatan_dosen' => $log->catatan_dosen,
                  'verified_by' => $log->verifiedBy?->user?->name,
                  'status' => $log->status_verifikasi,
                  'draf_url' => $log->file_dokumen_mhs ? asset('storage/' . $log->file_dokumen_mhs) : null,
                  'revisi_url' => $log->file_revisi_dosen ? asset('storage/' . $log->file_revisi_dosen) : null,
                  'mahasiswa_nama' => $memberNames,
              ];
            @endphp
            <tr>
              <td class="px-3 py-3 text-nowrap">
                <span class="fw-bold text-dark d-block">{{ $log->tanggal->format('d M Y') }}</span>
                <span class="badge bg-light text-dark border mt-0.5 fw-normal">{{ Str::limit($log->displayTopik(), 32) }}</span>
                @if ($log->tahapLabel())
                  <span class="badge bg-primary-subtle text-primary border border-primary-subtle mt-0.5 d-inline-block">{{ $log->tahapLabel() }}</span>
                @endif
                @if ($log->dosen?->user)
                  <span class="d-block small text-secondary mt-1"><i class="bi bi-person me-1"></i>{{ $log->dosen->user->name }}</span>
                @endif
              </td>

              @if (!auth()->user()->isMahasiswa())
                <td class="px-3 py-3">
                  @if ($log->tugasAkhir->anggota && $log->tugasAkhir->anggota->isNotEmpty())
                    <div class="d-flex flex-wrap gap-1">
                      @foreach ($log->tugasAkhir->anggota as $member)
                        <span class="badge bg-light text-dark border">
                          <span class="fw-semibold">{{ $member->user->name ?? '-' }}</span>
                          <span class="text-secondary">({{ $member->nim }})</span>
                        </span>
                      @endforeach
                    </div>
                  @else
                    <p class="fw-bold text-dark mb-0">{{ $log->tugasAkhir->mahasiswa->user->name ?? '-' }}</p>
                    <p class="text-secondary small mb-0">{{ $log->tugasAkhir->mahasiswa->nim ?? '-' }}</p>
                  @endif
                </td>
              @endif

              <td class="px-3 py-3" style="max-width: 280px;">
                <p class="fw-medium text-dark mb-0 line-clamp-2">{{ $log->displayNotula() }}</p>
              </td>

              <td class="px-3 py-3 text-secondary" style="max-width: 240px;">
                @if ($log->kendala)
                  <p class="text-warning-emphasis small mb-0"><strong>Kendala:</strong> {{ $log->kendala }}</p>
                @endif
                @if ($log->rencana_berikutnya)
                  <p class="small text-secondary mb-0"><strong>Rencana:</strong> {{ $log->rencana_berikutnya }}</p>
                @endif
                @if (!$log->kendala && !$log->rencana_berikutnya)
                  <span class="small">-</span>
                @endif
              </td>

              <td class="px-3 py-3 text-nowrap">
                @if ($log->file_dokumen_mhs)
                  <a href="{{ asset('storage/' . $log->file_dokumen_mhs) }}" target="_blank" class="btn btn-outline-dark btn-sm">
                    <i class="bi bi-file-earmark-text text-primary"></i> Draf
                  </a>
                @else
                  <span class="text-secondary small">-</span>
                @endif

                @if ($log->file_revisi_dosen)
                  <a href="{{ asset('storage/' . $log->file_revisi_dosen) }}" target="_blank" class="btn btn-outline-danger btn-sm ms-1">
                    <i class="bi bi-file-earmark-check text-danger"></i> Revisi
                  </a>
                @endif
              </td>

              <td class="px-3 py-3 text-secondary" style="max-width: 240px;">
                <p class="fst-italic text-dark mb-0 small">{{ $log->catatan_dosen ?? 'Belum ada catatan evaluasi' }}</p>
                @if ($log->verifiedBy)
                  <span class="small text-secondary d-block mt-0.5">— {{ $log->verifiedBy->user->name }}</span>
                @endif
              </td>

              <td class="px-3 py-3 text-nowrap">
                @if ($log->status_verifikasi === 'disetujui')
                  <span class="badge bg-success-subtle text-success border border-success-subtle">Disetujui</span>
                @elseif ($log->status_verifikasi === 'revisi')
                  <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Perlu Revisi</span>
                @else
                  <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Menunggu Evaluasi</span>
                @endif
              </td>

              <td class="px-3 py-3 text-center text-nowrap">
                <div class="d-inline-flex align-items-center justify-content-center gap-1.5">
                  <button type="button"
                          @click="openDetail(@js($detailPayload))"
                          class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center p-0 rounded-circle"
                          style="width: 34px; height: 34px;"
                          title="Lihat detail notula"
                          aria-label="Lihat detail notula">
                    <i class="bi bi-eye"></i>
                  </button>

                  @if (auth()->user()->isDosen() && auth()->user()->isPembimbingOf($log->tugasAkhir))
                    <button @click="openReview({{ $log->toJson() }})" class="btn btn-dark btn-sm">
                      Evaluasi
                    </button>
                    <a href="{{ route('logbook.export', ['tugas_akhir_id' => $log->tugas_akhir_id]) }}"
                       target="_blank"
                       class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center p-0 rounded-circle"
                       style="width: 34px; height: 34px;"
                       title="Ekspor Notula Kelompok"
                       aria-label="Ekspor Notula Kelompok">
                      <i class="bi bi-printer"></i>
                    </a>
                  @elseif (auth()->user()->isDosen())
                    <span class="text-secondary small ms-1">Bukan Pembimbing</span>
                  @elseif ($log->status_verifikasi === 'revisi')
                    <button type="button"
                            @click="openEdit(@js($editPayload))"
                            class="btn btn-outline-danger btn-sm d-inline-flex align-items-center justify-content-center p-0 rounded-circle"
                            style="width: 34px; height: 34px;"
                            title="Perbaiki &amp; unggah revisi"
                            aria-label="Perbaiki &amp; unggah revisi">
                      <i class="bi bi-pencil"></i>
                    </button>
                  @elseif ($log->canBeEditedByStudent())
                    <button type="button"
                            @click="openEdit(@js($editPayload))"
                            class="btn btn-outline-dark btn-sm d-inline-flex align-items-center justify-content-center p-0 rounded-circle"
                            style="width: 34px; height: 34px;"
                            title="Edit notula"
                            aria-label="Edit notula">
                      <i class="bi bi-pencil"></i>
                    </button>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="py-4 text-center text-secondary">
                Tidak ada data notula bimbingan yang ditemukan.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($logbooks->hasPages())
      <div class="card-footer bg-light p-3">
        {{ $logbooks->links() }}
      </div>
    @endif
  </div>

  <!-- VIEW 2: KANBAN BOARD VIEW -->
  <div x-show="viewMode === 'kanban'" class="row g-3">
    <div class="col-12 col-md-4">
      <div class="card shadow-sm border-warning-subtle h-100 bg-warning-subtle/20">
        <div class="card-header bg-white py-2.5 d-flex align-items-center justify-content-between border-warning-subtle">
          <span class="fw-bold small text-dark">Menunggu Evaluasi</span>
          <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">{{ $logbooks->where('status_verifikasi', 'pending')->count() }}</span>
        </div>
        <div class="card-body p-3 d-flex flex-column gap-2">
          @forelse ($logbooks->where('status_verifikasi', 'pending') as $item)
            <div class="card shadow-xs border p-2.5 bg-white">
              <div class="d-flex align-items-center justify-content-between text-secondary small mb-1" style="font-size: 0.75rem;">
                <span class="badge bg-light text-dark border">{{ Str::limit($item->displayTopik(), 24) }}</span>
                <span>{{ $item->tanggal->format('d M Y') }}</span>
              </div>
              <p class="small fw-semibold text-dark mb-0 line-clamp-2">{{ $item->displayNotula() }}</p>
            </div>
          @empty
            <p class="text-secondary small text-center my-3">Kosong</p>
          @endforelse
        </div>
      </div>
    </div>

    <div class="col-12 col-md-4">
      <div class="card shadow-sm border-danger-subtle h-100 bg-danger-subtle/20">
        <div class="card-header bg-white py-2.5 d-flex align-items-center justify-content-between border-danger-subtle">
          <span class="fw-bold small text-dark">Perlu Revisi</span>
          <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ $logbooks->where('status_verifikasi', 'revisi')->count() }}</span>
        </div>
        <div class="card-body p-3 d-flex flex-column gap-2">
          @forelse ($logbooks->where('status_verifikasi', 'revisi') as $item)
            <div class="card shadow-xs border p-2.5 bg-white">
              <div class="d-flex align-items-center justify-content-between text-secondary small mb-1" style="font-size: 0.75rem;">
                <span class="badge bg-light text-dark border">{{ Str::limit($item->displayTopik(), 24) }}</span>
                <span>{{ $item->tanggal->format('d M Y') }}</span>
              </div>
              <p class="small fw-semibold text-dark mb-1 line-clamp-2">{{ $item->displayNotula() }}</p>
              @if ($item->catatan_dosen)
                <p class="text-danger small fst-italic mb-0" style="font-size: 0.75rem;">{{ $item->catatan_dosen }}</p>
              @endif
            </div>
          @empty
            <p class="text-secondary small text-center my-3">Kosong</p>
          @endforelse
        </div>
      </div>
    </div>

    <div class="col-12 col-md-4">
      <div class="card shadow-sm border-success-subtle h-100 bg-success-subtle/20">
        <div class="card-header bg-white py-2.5 d-flex align-items-center justify-content-between border-success-subtle">
          <span class="fw-bold small text-dark">Disetujui</span>
          <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $logbooks->where('status_verifikasi', 'disetujui')->count() }}</span>
        </div>
        <div class="card-body p-3 d-flex flex-column gap-2">
          @forelse ($logbooks->where('status_verifikasi', 'disetujui') as $item)
            <div class="card shadow-xs border p-2.5 bg-white">
              <div class="d-flex align-items-center justify-content-between text-secondary small mb-1" style="font-size: 0.75rem;">
                <span class="badge bg-light text-dark border">{{ Str::limit($item->displayTopik(), 24) }}</span>
                <span>{{ $item->tanggal->format('d M Y') }}</span>
              </div>
              <p class="small fw-semibold text-dark mb-0 line-clamp-2">{{ $item->displayNotula() }}</p>
            </div>
          @empty
            <p class="text-secondary small text-center my-3">Kosong</p>
          @endforelse
        </div>
      </div>
    </div>
  </div>

  <!-- VIEW 3: LIST VIEW -->
  <div x-show="viewMode === 'list'" class="list-group shadow-sm">
    @forelse ($logbooks as $item)
      <div class="list-group-item list-group-item-action d-flex align-items-center justify-content-between py-2.5 px-3">
        <div class="d-flex align-items-center gap-2.5">
          <span class="badge bg-light text-secondary border">{{ Str::limit($item->displayTopik(), 28) }}</span>
          <span class="small fw-semibold text-dark">{{ $item->tanggal->format('d M Y') }} — {{ Str::limit($item->displayNotula(), 80) }}</span>
        </div>
        <div>
          @if ($item->status_verifikasi === 'disetujui')
            <span class="badge bg-success-subtle text-success border border-success-subtle">Disetujui</span>
          @elseif ($item->status_verifikasi === 'revisi')
            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Perlu Revisi</span>
          @else
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Menunggu</span>
          @endif
        </div>
      </div>
    @empty
      <div class="list-group-item text-center py-4 text-secondary small">
        Tidak ada data notula bimbingan.
      </div>
    @endforelse
  </div>

  <!-- MODAL: CATAT NOTULA BIMBINGAN BARU (FREE TEXT) -->
  @if (auth()->user()->isMahasiswa())
    @php
      $myTa = auth()->user()->tugasAkhir();
      $defaultTahap = match ($myTa?->fase) {
          'ta_1' => 'ta_1',
          'semhas' => 'semhas',
          'sidang_akhir' => 'sidang_akhir',
          default => 'sempro',
      };
    @endphp

    <div x-show="openCreateModal" x-cloak class="modal-backdrop-custom">
      <div class="modal-dialog modal-dialog-centered w-100 mx-3" style="max-width: 560px;" @click.away="openCreateModal = false">
        <div class="modal-content bg-white shadow-lg border-0 rounded-3" style="max-height: calc(100vh - 2rem);">
          <div class="modal-header border-bottom py-3 px-4 align-items-start">
            <div class="flex-grow-1 pe-3">
              <h5 class="modal-title fs-6 fw-bold text-dark mb-0">Catat Notula Bimbingan Baru</h5>
              <p class="text-secondary small mb-0">Catat ringkasan diskusi dan tindak lanjut secara bebas untuk diverifikasi dosen.</p>
            </div>
            <button type="button" class="btn-close flex-shrink-0" @click="openCreateModal = false"></button>
          </div>

          @if ($myTa)
            <form action="{{ route('logbook.store') }}" method="POST" enctype="multipart/form-data"
                  style="display: flex; flex-direction: column; min-height: 0;">
              @csrf
              <input type="hidden" name="tugas_akhir_id" value="{{ $myTa->id }}">

              <div class="modal-body p-4 d-flex flex-column gap-3" style="font-size: 0.8125rem; max-height: calc(100vh - 10rem); min-height: 0; overflow-y: auto;">
                <div class="row g-2">
                  <div class="col-12 col-sm-6">
                    <label class="form-label fw-semibold text-secondary small mb-1">Tanggal Bimbingan <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" required class="form-control form-control-sm">
                  </div>
                  <div class="col-12 col-sm-6">
                    <label class="form-label fw-semibold text-secondary small mb-1">Tahap Seminar <span class="text-danger">*</span></label>
                    <select name="tahap_seminar" required class="form-select form-select-sm">
                      @foreach ($tahapOptions as $tKey => $tLabel)
                        <option value="{{ $tKey }}" @selected(old('tahap_seminar', ($defaultTahap ?? '') ?: 'sempro') === $tKey)>{{ $tLabel }}</option>
                      @endforeach
                    </select>
                  </div>
                </div>

                @if (!empty($pembimbingOptions))
                  <div>
                    <label class="form-label fw-semibold text-secondary small mb-1">Dosen Pembimbing <span class="text-danger">*</span></label>
                    <select name="dosen_id" required class="form-select form-select-sm">
                      @foreach ($pembimbingOptions as $opt)
                        <option value="{{ $opt['id'] }}" @selected((string) old('dosen_id', $myTa->dosen_pembimbing_1_id) === (string) $opt['id'])>
                          {{ $opt['name'] }} ({{ $opt['label'] }})
                        </option>
                      @endforeach
                    </select>
                  </div>
                @endif

                <div>
                  <label class="form-label fw-semibold text-secondary small mb-1">Topik / Fokus Progres <span class="text-danger">*</span></label>
                  <input type="text" name="topik_progres" value="{{ old('topik_progres') }}" required maxlength="255"
                         placeholder="Contoh: Review rumusan masalah dan metode penelitian"
                         class="form-control form-control-sm">
                </div>

                <div>
                  <label class="form-label fw-semibold text-secondary small mb-1">Notula Bimbingan <span class="text-danger">*</span></label>
                  <textarea name="notula_bimbingan" rows="4" required
                            placeholder="Tuliskan hasil diskusi, masukan dosen, serta keputusan bimbingan..."
                            class="form-control form-control-sm">{{ old('notula_bimbingan') }}</textarea>
                </div>

                <div>
                  <label class="form-label fw-semibold text-secondary small mb-1">Kendala (Opsional)</label>
                  <input type="text" name="kendala" value="{{ old('kendala') }}" placeholder="Contoh: Data uji belum lengkap..." class="form-control form-control-sm">
                </div>

                <div>
                  <label class="form-label fw-semibold text-secondary small mb-1">Rencana Tindak Lanjut (Opsional)</label>
                  <input type="text" name="rencana_berikutnya" value="{{ old('rencana_berikutnya') }}" placeholder="Contoh: Menambahkan analisis perbandingan baseline..." class="form-control form-control-sm">
                </div>

                <div>
                  <label class="form-label fw-semibold text-secondary small mb-1">Dokumen Progres (Opsional — PDF / DOCX / ZIP, maks 25MB)</label>
                  <input type="file" name="file_dokumen_mhs" accept=".pdf,.docx,.zip" class="form-control form-control-sm">
                </div>

                <div>
                  <label class="form-label fw-semibold text-secondary small mb-1.5">Bab (Opsional)</label>
                  <div class="d-flex flex-wrap gap-2">
                    @foreach ($babOptions as $babValue => $babDesc)
                      <label class="d-inline-flex align-items-center gap-1.5 border rounded px-2 py-1 bg-white small mb-0 cursor-pointer">
                        <input type="checkbox" name="bab_progresses[]" value="{{ $babValue }}" @checked(in_array($babValue, (array) old('bab_progresses', []), true)) class="form-check-input mt-0">
                        <span class="fw-medium text-dark">{{ $babValue }}</span>
                      </label>
                    @endforeach
                  </div>
                </div>
              </div>

              <div class="modal-footer border-top py-2 px-4 d-flex justify-content-end gap-2">
                <button type="button" @click="openCreateModal = false" class="btn btn-outline-secondary btn-sm">Batal</button>
                <button type="submit" class="btn btn-dark btn-sm">Simpan</button>
              </div>
            </form>
          @else
            <div class="modal-body p-4 text-center text-danger small">
              Anda belum memiliki Tugas Akhir yang terdaftar. Hubungi Koordinator TA.
            </div>
          @endif
        </div>
      </div>
    </div>

    <!-- MODAL: EDIT & UNGGAH ULANG DOKUMEN REVISI NOTULA -->
    <div x-show="editModalOpen" x-cloak class="modal-backdrop-custom">
      <div class="modal-dialog modal-dialog-centered w-100 mx-3" style="max-width: 560px;" @click.away="editModalOpen = false">
        <div class="modal-content bg-white shadow-lg border-0 rounded-3" style="max-height: calc(100vh - 2rem);">
          <div class="modal-header border-bottom py-3 px-4 align-items-start">
            <div class="flex-grow-1 pe-3">
              <h5 class="modal-title fs-6 fw-bold text-dark mb-0" x-text="editLogbook?.status_verifikasi === 'revisi' ? 'Perbaiki Notula & Unggah Revisi' : 'Edit Draf Notula Bimbingan'"></h5>
              <p class="text-secondary small mb-0">Setelah disimpan, status notula kembali menjadi Menunggu Evaluasi untuk diverifikasi ulang dosen.</p>
            </div>
            <button type="button" class="btn-close flex-shrink-0" @click="editModalOpen = false"></button>
          </div>

          <template x-if="editLogbook">
            <form :action="'/logbook/' + editLogbook.id" method="POST" enctype="multipart/form-data"
                  style="display: flex; flex-direction: column; min-height: 0;">
              @csrf
              @method('PUT')
              <div class="modal-body p-4 d-flex flex-column gap-3" style="font-size: 0.8125rem; max-height: calc(100vh - 10rem); min-height: 0; overflow-y: auto;">
                <template x-if="editLogbook.catatan_dosen">
                  <div class="alert alert-danger-subtle border border-danger-subtle py-2 px-3 small mb-0">
                    <strong class="text-danger d-block mb-0.5">Catatan Revisi Dosen:</strong>
                    <span class="text-dark" x-text="editLogbook.catatan_dosen"></span>
                  </div>
                </template>

                <div class="row g-2">
                  <div class="col-12 col-sm-6">
                    <label class="form-label fw-semibold text-secondary small mb-1">Tanggal Bimbingan <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" x-model="editLogbook.tanggal" required class="form-control form-control-sm">
                  </div>
                  <div class="col-12 col-sm-6">
                    <label class="form-label fw-semibold text-secondary small mb-1">Tahap Seminar <span class="text-danger">*</span></label>
                    <select name="tahap_seminar" x-model="editLogbook.tahap_seminar" required class="form-select form-select-sm">
                      @foreach ($tahapOptions as $tKey => $tLabel)
                        <option value="{{ $tKey }}">{{ $tLabel }}</option>
                      @endforeach
                    </select>
                  </div>
                </div>

                @if (!empty($pembimbingOptions))
                  <div>
                    <label class="form-label fw-semibold text-secondary small mb-1">Dosen Pembimbing <span class="text-danger">*</span></label>
                    <select name="dosen_id" x-model="editLogbook.dosen_id" required class="form-select form-select-sm">
                      @foreach ($pembimbingOptions as $opt)
                        <option value="{{ $opt['id'] }}">{{ $opt['name'] }} ({{ $opt['label'] }})</option>
                      @endforeach
                    </select>
                  </div>
                @endif

                <div>
                  <label class="form-label fw-semibold text-secondary small mb-1">Topik / Fokus Progres <span class="text-danger">*</span></label>
                  <input type="text" name="topik_progres" x-model="editLogbook.topik_progres" required maxlength="255" class="form-control form-control-sm">
                </div>

                <div>
                  <label class="form-label fw-semibold text-secondary small mb-1">Notula Bimbingan <span class="text-danger">*</span></label>
                  <textarea name="notula_bimbingan" rows="4" x-model="editLogbook.notula_bimbingan" required class="form-control form-control-sm"></textarea>
                </div>

                <div>
                  <label class="form-label fw-semibold text-secondary small mb-1">Kendala (Opsional)</label>
                  <input type="text" name="kendala" x-model="editLogbook.kendala" class="form-control form-control-sm">
                </div>

                <div>
                  <label class="form-label fw-semibold text-secondary small mb-1">Rencana Tindak Lanjut (Opsional)</label>
                  <input type="text" name="rencana_berikutnya" x-model="editLogbook.rencana_berikutnya" class="form-control form-control-sm">
                </div>

                <div>
                  <label class="form-label fw-semibold text-secondary small mb-1">Unggah Ulang Dokumen Revisi (Opsional — PDF / DOCX / ZIP)</label>
                  <input type="file" name="file_dokumen_mhs" accept=".pdf,.docx,.zip" class="form-control form-control-sm">
                  <template x-if="editLogbook.file_dokumen_mhs">
                    <span class="text-secondary small d-block mt-1">File saat ini: <strong x-text="editLogbook.file_dokumen_mhs"></strong></span>
                  </template>
                </div>

                <div>
                  <label class="form-label fw-semibold text-secondary small mb-1.5">Bab (Opsional)</label>
                  <div class="d-flex flex-wrap gap-2">
                    @foreach ($babOptions as $babValue => $babDesc)
                      <label class="d-inline-flex align-items-center gap-1.5 border rounded px-2 py-1 bg-white small mb-0 cursor-pointer">
                        <input type="checkbox" name="bab_progresses[]" value="{{ $babValue }}" x-model="editLogbook.bab_progresses" class="form-check-input mt-0">
                        <span class="fw-medium text-dark">{{ $babValue }}</span>
                      </label>
                    @endforeach
                  </div>
                </div>
              </div>

              <div class="modal-footer border-top py-2 px-4 d-flex justify-content-end gap-2">
                <button type="button" @click="editModalOpen = false" class="btn btn-outline-secondary btn-sm">Batal</button>
                <button type="submit" class="btn btn-dark btn-sm">Kirim Ulang</button>
              </div>
            </form>
          </template>
        </div>
      </div>
    </div>
  @endif

  @if (auth()->user()->isDosen())
  <!-- MODAL: EVALUASI & VERIFIKASI NOTULA (DOSEN PEMBIMBING) -->
  <div x-show="reviewDrawerOpen" x-cloak class="modal-backdrop-custom">
    <div class="modal-dialog modal-dialog-centered w-100 mx-3" style="max-width: 540px;" @click.away="reviewDrawerOpen = false">
      <div class="modal-content bg-white shadow-lg border-0 rounded-3">
        <div class="modal-header border-bottom py-3 px-4">
          <div>
            <h5 class="modal-title fs-6 fw-bold text-dark mb-0">Evaluasi &amp; Verifikasi Notula Mahasiswa</h5>
            <p class="text-secondary small mb-0">Berikan catatan evaluasi dan unggah lampiran revisi dokumen (opsional)</p>
          </div>
          <button type="button" class="btn-close" @click="reviewDrawerOpen = false"></button>
        </div>

        <template x-if="selectedLogbook">
          <form :action="'/logbook/' + selectedLogbook.id + '/review'" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PATCH')

            <div class="modal-body p-4 d-flex flex-column gap-3" style="font-size: 0.8125rem;">
              <div class="p-3 bg-light rounded border">
                <p class="small text-secondary mb-1">
                  Mahasiswa:
                  <span class="fw-semibold text-dark" x-text="selectedLogbook.tugas_akhir?.anggota?.length ? selectedLogbook.tugas_akhir.anggota.map(m => m.user?.name).filter(Boolean).join(', ') : (selectedLogbook.tugas_akhir?.mahasiswa?.user?.name ?? '-')"></span>
                </p>
                <p class="small fw-bold text-dark mb-1" x-text="(selectedLogbook.topik_progres || (selectedLogbook.bab_progresses || [selectedLogbook.bab_progress]).filter(Boolean).join(', ')) + ' (' + new Date(selectedLogbook.tanggal).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' }) + ')'"></p>
                <p class="text-secondary small mb-0" x-text="selectedLogbook.notula_bimbingan || selectedLogbook.deskripsi_kegiatan"></p>
                <template x-if="selectedLogbook.kendala">
                  <p class="text-warning-emphasis small mt-1 mb-0" x-text="'Kendala: ' + selectedLogbook.kendala"></p>
                </template>
              </div>

              <div>
                <label class="form-label fw-semibold text-secondary small mb-1">Catatan Evaluasi / Arahan Revisi Dosen</label>
                <textarea name="catatan_dosen" rows="3" required x-model="selectedLogbook.catatan_dosen"
                          placeholder="Tuliskan arahan perbaikan penulisan naskah atau pengujian model..."
                          class="form-control form-control-sm"></textarea>
              </div>

              <div>
                <label class="form-label fw-semibold text-secondary small mb-1">Unggah Lampiran Revisi (PDF / DOCX)</label>
                <input type="file" name="file_revisi_dosen" accept=".pdf,.docx,.zip" class="form-control form-control-sm">
              </div>

              <div>
                <label class="form-label fw-semibold text-secondary small mb-2">Keputusan Status Verifikasi</label>
                <div class="d-flex gap-2">
                  <label class="btn btn-outline-success btn-sm flex-fill d-flex align-items-center justify-content-center gap-1.5 py-2 cursor-pointer">
                    <input type="radio" name="status_verifikasi" value="disetujui" x-model="selectedLogbook.status_verifikasi" required class="form-check-input mt-0">
                    <span class="fw-semibold">Disetujui</span>
                  </label>
                  <label class="btn btn-outline-danger btn-sm flex-fill d-flex align-items-center justify-content-center gap-1.5 py-2 cursor-pointer">
                    <input type="radio" name="status_verifikasi" value="revisi" x-model="selectedLogbook.status_verifikasi" required class="form-check-input mt-0">
                    <span class="fw-semibold">Perlu Revisi</span>
                  </label>
                </div>
              </div>
            </div>

            <div class="modal-footer border-top py-2 px-4 d-flex justify-content-end gap-2">
              <button type="button" @click="reviewDrawerOpen = false" class="btn btn-outline-secondary btn-sm">Batal</button>
              <button type="submit" class="btn btn-dark btn-sm">Simpan</button>
            </div>
          </form>
        </template>
      </div>
    </div>
  </div>
  @endif

  <!-- MODAL: DETAIL NOTULA BIMBINGAN (READ-ONLY) -->
  <div x-show="detailModalOpen"
       x-cloak
       @keydown.escape.window="detailModalOpen = false"
       class="modal-backdrop-custom">
    <div class="modal-dialog modal-dialog-centered w-100 mx-3" style="max-width: 580px;" @click.away="detailModalOpen = false">
      <div class="modal-content bg-white shadow-lg border-0 rounded-3" style="max-height: calc(100vh - 2rem);">
        <div class="modal-header border-bottom py-3 px-4 align-items-start">
          <div class="flex-grow-1 pe-3">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
              <h5 class="modal-title fs-6 fw-bold text-dark mb-0">Detail Notula Bimbingan</h5>
              <template x-if="detailLogbook">
                <span>
                  <span x-show="detailLogbook.status === 'disetujui'" class="badge bg-success-subtle text-success border border-success-subtle">Disetujui</span>
                  <span x-show="detailLogbook.status === 'revisi'" class="badge bg-danger-subtle text-danger border border-danger-subtle">Perlu Revisi</span>
                  <span x-show="detailLogbook.status !== 'disetujui' && detailLogbook.status !== 'revisi'" class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Menunggu Evaluasi</span>
                </span>
              </template>
            </div>
            <p class="text-secondary small mb-0" x-text="detailLogbook ? (detailLogbook.tanggal_label + (detailLogbook.tahap_label ? ' · ' + detailLogbook.tahap_label : '')) : ''"></p>
          </div>
          <button type="button" class="btn-close flex-shrink-0" @click="detailModalOpen = false" aria-label="Tutup"></button>
        </div>

        <template x-if="detailLogbook">
          <div class="modal-body p-4 d-flex flex-column gap-3" style="font-size: 0.8125rem; max-height: calc(100vh - 10rem); overflow-y: auto;">
            <div class="row g-2">
              @if (!auth()->user()->isMahasiswa())
                <div class="col-12">
                  <div class="small text-secondary">Mahasiswa</div>
                  <div class="fw-semibold text-dark" x-text="detailLogbook.mahasiswa_nama"></div>
                </div>
              @endif
              <template x-if="detailLogbook.dosen_nama">
                <div class="col-12 col-sm-6">
                  <div class="small text-secondary">Dosen Pembimbing</div>
                  <div class="fw-semibold text-dark" x-text="detailLogbook.dosen_nama"></div>
                </div>
              </template>
              <template x-if="detailLogbook.bab_list && detailLogbook.bab_list.length">
                <div class="col-12 col-sm-6">
                  <div class="small text-secondary mb-1">Bab</div>
                  <div class="d-flex flex-wrap gap-1">
                    <template x-for="bab in detailLogbook.bab_list" :key="bab">
                      <span class="badge bg-light text-dark border" x-text="bab"></span>
                    </template>
                  </div>
                </div>
              </template>
            </div>

            <div>
              <div class="small text-secondary mb-0.5">Topik / Fokus Progres</div>
              <div class="fw-semibold text-dark" x-text="detailLogbook.topik"></div>
            </div>

            <div class="p-3 bg-light rounded border">
              <div class="small text-secondary mb-1">Notula Bimbingan</div>
              <div class="text-dark" style="white-space: pre-line; line-height: 1.6;" x-text="detailLogbook.notula"></div>
            </div>

            <template x-if="detailLogbook.kendala">
              <div>
                <div class="small text-secondary mb-0.5">Kendala</div>
                <div class="text-warning-emphasis" style="white-space: pre-line;" x-text="detailLogbook.kendala"></div>
              </div>
            </template>

            <template x-if="detailLogbook.rencana">
              <div>
                <div class="small text-secondary mb-0.5">Rencana Tindak Lanjut</div>
                <div class="text-dark" style="white-space: pre-line;" x-text="detailLogbook.rencana"></div>
              </div>
            </template>

            <template x-if="detailLogbook.draf_url || detailLogbook.revisi_url">
              <div>
                <div class="small text-secondary mb-1">Dokumen</div>
                <div class="d-flex flex-wrap gap-2">
                  <template x-if="detailLogbook.draf_url">
                    <a :href="detailLogbook.draf_url" target="_blank" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5">
                      <i class="bi bi-file-earmark-text text-primary"></i>
                      <span>Draf</span>
                    </a>
                  </template>
                  <template x-if="detailLogbook.revisi_url">
                    <a :href="detailLogbook.revisi_url" target="_blank" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1.5">
                      <i class="bi bi-file-earmark-check text-danger"></i>
                      <span>Revisi</span>
                    </a>
                  </template>
                </div>
              </div>
            </template>

            <template x-if="detailLogbook.catatan_dosen">
              <div class="p-3 bg-light rounded border">
                <div class="small text-secondary mb-1">Catatan Evaluasi Dosen</div>
                <div class="text-dark fst-italic" style="white-space: pre-line;" x-text="detailLogbook.catatan_dosen"></div>
                <template x-if="detailLogbook.verified_by">
                  <div class="small text-secondary mt-1" x-text="'— ' + detailLogbook.verified_by"></div>
                </template>
              </div>
            </template>
          </div>
        </template>

        <div class="modal-footer border-top py-2 px-4 d-flex justify-content-end">
          <button type="button" @click="detailModalOpen = false" class="btn btn-outline-secondary btn-sm">Tutup</button>
        </div>
      </div>
    </div>
  </div>

</div>
@endsection
