@extends('layouts.notion')

@section('title', ($hasTugasAkhir ?? false) ? 'Informasi Topik TA' : 'Katalog Topik & Proposal TA')
@section('breadcrumb', 'Topik & Proposal')

@section('content')
<div class="d-flex flex-column gap-4" x-data="{
    activeTab: '{{ ($hasTugasAkhir ?? false) ? 'topik_saya' : 'topik' }}',
    selectedTopik: null,
    submitModalOpen: false,
    mandiriModalOpen: false,
    extraModalOpen: false,
    selectedExtraBatchId: null,
    teammates: @js($enrolledTeammatesPayload ?? []),
    teammateSearch: '',
    selectedAnggotaIds: @js(collect(old('anggota_ids', []))->map(fn ($id) => (int) $id)->values()->all()),
    openSubmit(topik) {
        this.selectedTopik = topik;
        this.teammateSearch = '';
        const allowedIds = this.teammatesForCurrentBatch().map((m) => m.id);
        this.selectedAnggotaIds = this.selectedAnggotaIds.filter((id) => allowedIds.includes(id));
        this.submitModalOpen = true;
    },
    teammatesForCurrentBatch() {
        if (!this.selectedTopik || !this.selectedTopik.batch_ta_id) {
            return [];
        }
        const batchId = Number(this.selectedTopik.batch_ta_id);
        return this.teammates.filter((m) => Array.isArray(m.batch_ids) && m.batch_ids.includes(batchId));
    },
    filteredTeammates() {
        const list = this.teammatesForCurrentBatch();
        const q = (this.teammateSearch || '').trim().toLowerCase();
        if (!q) return list;
        return list.filter((m) =>
            (m.name || '').toLowerCase().includes(q) ||
            (m.nim || '').toLowerCase().includes(q)
        );
    },
    isTeammateSelected(id) {
        return this.selectedAnggotaIds.includes(Number(id));
    },
    toggleTeammate(id) {
        const numericId = Number(id);
        if (this.isTeammateSelected(numericId)) {
            this.selectedAnggotaIds = this.selectedAnggotaIds.filter((item) => item !== numericId);
        } else if (this.selectedAnggotaIds.length < 2) {
            this.selectedAnggotaIds.push(numericId);
        }
    },
    removeTeammate(id) {
        const numericId = Number(id);
        this.selectedAnggotaIds = this.selectedAnggotaIds.filter((item) => item !== numericId);
    },
    selectedTeammates() {
        const batchList = this.teammatesForCurrentBatch();
        return this.selectedAnggotaIds
            .map((id) => batchList.find((m) => m.id === Number(id)))
            .filter(Boolean);
    }
}">

    <!-- HEADER RUANG eCOURSE MAHASISWA -->
    @include('batch-ta.partials.student-course-header', ['activeStudentTab' => 'topik'])

    <!-- BANNER STATUS BATCH 2 -->
    @include('topik._batch2-banner')

    <!-- BANNER RONDE EXTRA (FIFO - 1 JAM) -->
    @if (!($hasTugasAkhir ?? false) && isset($rondeExtraBatches) && $rondeExtraBatches->isNotEmpty())
        @foreach ($rondeExtraBatches as $extraBatch)
            @php
                $extraQuotas = $rondeExtraQuotas[$extraBatch->id] ?? collect();
            @endphp
            <div class="alert alert-warning border-warning-subtle d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-0" role="alert">
                <div class="small">
                    <div class="fw-bold text-dark d-flex align-items-center gap-1.5 mb-0.5">
                        <i class="bi bi-lightning-charge-fill text-warning"></i>
                        <span>Ronde Extra (Gel. 4 FIFO) Sedang Dibuka — {{ $extraBatch->nama }}</span>
                    </div>
                    <p class="text-secondary mb-0">
                        Pilih langsung dosen pembimbing yang masih memiliki sisa kuota (siapa cepat dia dapat).
                        @if ($extraBatch->ronde_selesai_at)
                            Batas waktu: <strong>{{ $extraBatch->ronde_selesai_at->format('d M Y, H:i') }}</strong>.
                        @endif
                    </p>
                </div>
                @if ($extraQuotas->isNotEmpty())
                    <button type="button"
                            @click="selectedExtraBatchId = {{ $extraBatch->id }}; extraModalOpen = true"
                            class="btn btn-dark btn-sm flex-shrink-0">
                        Pilih Dosen
                    </button>
                @else
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Kuota Penuh</span>
                @endif
            </div>
        @endforeach
    @endif

    <!-- HEADER HALAMAN -->
    <div class="d-flex flex-column flex-md-row md:align-items-center justify-content-between gap-3 pb-3 border-bottom">
        <div>
            @if ($hasTugasAkhir ?? false)
                <h1 class="h4 fw-bold text-dark mb-1">Informasi Topik Tugas Akhir</h1>
                <p class="text-secondary small mb-0">Detail topik dan dosen pembimbing resmi Tugas Akhir yang sedang Anda kerjakan.</p>
            @else
                <h1 class="h4 fw-bold text-dark mb-1">Katalog Topik & Pengajuan Proposal Topik TA</h1>
                <p class="text-secondary small mb-0">Pilih topik dari batch yang Anda ikuti dan ajukan Proposal Topik bersama kelompok Anda.</p>
            @endif
        </div>

        <!-- TAB NAVIGASI -->
        <div class="d-flex align-items-center gap-1 bg-white p-1 rounded border shadow-xs">
            @if ($hasTugasAkhir ?? false)
                <button type="button"
                    @click="activeTab = 'topik_saya'"
                    :class="activeTab === 'topik_saya' ? 'btn-dark' : 'btn-light text-secondary border-0'"
                    class="btn btn-sm d-inline-flex align-items-center gap-1.5 py-1 px-3">
                    <i class="bi bi-bookmark-check"></i>
                    <span>Topik TA Saya</span>
                </button>

                <button type="button"
                    @click="activeTab = 'topik'"
                    :class="activeTab === 'topik' ? 'btn-dark' : 'btn-light text-secondary border-0'"
                    class="btn btn-sm d-inline-flex align-items-center gap-1.5 py-1 px-3">
                    <i class="bi bi-grid"></i>
                    <span>Daftar Topik</span>
                </button>

                @if ($myProposals->isNotEmpty())
                    <button type="button"
                        @click="activeTab = 'proposalku'"
                        :class="activeTab === 'proposalku' ? 'btn-dark' : 'btn-light text-secondary border-0'"
                        class="btn btn-sm d-inline-flex align-items-center gap-1.5 py-1 px-3 position-relative">
                        <i class="bi bi-file-earmark-text"></i>
                        <span>Riwayat Proposal</span>
                        <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1">{{ $myProposals->count() }}</span>
                    </button>
                @endif
            @else
                <button type="button"
                    @click="activeTab = 'topik'"
                    :class="activeTab === 'topik' ? 'btn-dark' : 'btn-light text-secondary border-0'"
                    class="btn btn-sm d-inline-flex align-items-center gap-1.5 py-1 px-3">
                    <i class="bi bi-grid"></i>
                    <span>Daftar Topik</span>
                </button>

                <button type="button"
                    @click="activeTab = 'proposalku'"
                    :class="activeTab === 'proposalku' ? 'btn-dark' : 'btn-light text-secondary border-0'"
                    class="btn btn-sm d-inline-flex align-items-center gap-1.5 py-1 px-3 position-relative">
                    <i class="bi bi-file-earmark-text"></i>
                    <span>Proposal Saya</span>
                    @if ($myProposals->isNotEmpty())
                        <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1">{{ $myProposals->count() }}</span>
                    @endif
                </button>
            @endif
        </div>
    </div>

    <!-- INFORMASI TOPIK TA RESMI -->
    @if (($hasTugasAkhir ?? false) && $tugasAkhir)
        <div class="alert alert-success d-flex align-items-start gap-2.5 mb-0 shadow-xs border-success-subtle" role="alert">
            <i class="bi bi-check-circle-fill fs-5 text-success shrink-0 mt-0.5"></i>
            <div class="w-100" style="font-size: 0.8125rem;">
                <strong class="text-success-emphasis d-block mb-0.5">Anda Sudah Memiliki Topik Tugas Akhir Resmi</strong>
                <p class="text-secondary mb-0">
                    Akun Anda telah terdaftar memiliki topik Tugas Akhir resmi dan sedang menjalani proses bimbingan/seminar.
                    <strong>Bagian pengajuan proposal dinonaktifkan untuk akun Anda.</strong>
                    Silakan fokus pada pencatatan logbook dan penjadwalan janji bimbingan.
                </p>
            </div>
        </div>
    @endif

    <!-- INFORMASI PROPOSAL LOLOS -->
    @if (($hasAcceptedProposal ?? false) && !($hasTugasAkhir ?? false))
        <div class="alert alert-success d-flex align-items-center gap-2.5 mb-0 shadow-xs border-success-subtle" role="alert">
            <i class="bi bi-check-circle-fill fs-5 text-success shrink-0"></i>
            <div style="font-size: 0.8125rem;">
                <strong class="text-success-emphasis">Selamat! Anda telah memiliki proposal yang dinyatakan LOLOS seleksi.</strong>
                <span class="text-secondary d-block mt-0.5">
                    Dosen pembimbing resmi telah ditetapkan pada sistem. Anda dapat memantau riwayat pada tab Proposal Saya.
                </span>
            </div>
        </div>
    @endif

    <!-- TAB TOPIK TA SAYA -->
    @if (($hasTugasAkhir ?? false) && $tugasAkhir)
        <div x-show="activeTab === 'topik_saya'" x-cloak>
          <div class="d-flex flex-column gap-3">
            <div class="card shadow-sm border-primary-subtle bg-white">
                <div class="card-body p-3.5 p-md-4">
                    <div class="d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-3 mb-3">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <span class="badge bg-primary text-white">Topik TA Aktif</span>
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $tugasAkhir->prodi }}</span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">TA {{ $tugasAkhir->tahun_ajaran }}</span>
                                <span class="badge bg-light text-dark border">
                                    Status: {{ $tugasAkhir->status === 'selesai' ? 'Selesai' : ucwords(str_replace('_', ' ', $tugasAkhir->status)) }}
                                </span>
                            </div>

                            <h2 class="h5 fw-bold text-dark lh-sm mb-2">{{ $tugasAkhir->judul }}</h2>

                            <div class="d-flex flex-wrap align-items-center gap-3 text-secondary small">
                                <div>
                                    Dosen Pembimbing 1:
                                    <strong class="text-dark">
                                        {{ $tugasAkhir->pembimbing1?->user?->name ?? $tugasAkhir->dosenPembimbing1?->user?->name ?? '-' }}
                                    </strong>
                                </div>

                                @if ($tugasAkhir->pembimbing2 || $tugasAkhir->dosenPembimbing2)
                                    <span>·</span>
                                    <div>
                                        Dosen Pembimbing 2:
                                        <strong class="text-dark">
                                            {{ $tugasAkhir->pembimbing2?->user?->name ?? $tugasAkhir->dosenPembimbing2?->user?->name ?? '-' }}
                                        </strong>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2 shrink-0">
                            <a href="{{ route('dashboard') }}" class="btn btn-outline-dark btn-sm">
                                <i class="bi bi-grid-1x2"></i> Dashboard
                            </a>
                            <a href="{{ route('logbook.index') }}" class="btn btn-dark btn-sm">
                                <i class="bi bi-journal-text"></i> Logbook
                            </a>
                        </div>
                    </div>

                    @if ($tugasAkhir->abstrak)
                        <div class="pt-3 border-top">
                            <span class="text-secondary small fw-bold text-uppercase d-block mb-1" style="font-size: 0.7rem;">
                                Abstrak / Deskripsi Topik Penelitian:
                            </span>
                            <p class="text-secondary small mb-0 lh-base" style="font-size: 0.8125rem;">
                                {{ $tugasAkhir->abstrak }}
                            </p>
                        </div>
                    @endif
                </div>
            </div>
          </div>
        </div>
    @endif

    <!-- TAB KATALOG TOPIK -->
    <div x-show="activeTab === 'topik'" x-cloak>
      <div class="d-flex flex-column gap-3">

        <!-- PENCARIAN TOPIK -->
        <div class="card shadow-sm border-light-subtle">
            <div class="card-body p-3">
                <form action="{{ route('topik.index') }}" method="GET" class="d-flex flex-column flex-sm-row align-items-sm-center gap-2">
                    <div class="input-group input-group-sm flex-grow-1">
                        <span class="input-group-text bg-white border-end-0 text-secondary">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="Cari judul atau deskripsi topik penelitian..."
                            class="form-control border-start-0">
                    </div>

                    <div class="d-flex gap-2 flex-shrink-0">
                        <button type="submit" class="btn btn-dark btn-sm px-3">Cari</button>

                        @if (request()->filled('search'))
                            <a href="{{ route('topik.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset Pencarian">
                                Reset
                            </a>
                        @endif

                        @if (!($hasTugasAkhir ?? false) && !($hasAcceptedProposal ?? false) && isset($enrolledBatches) && $enrolledBatches->isNotEmpty())
                            <button type="button"
                                    @click="mandiriModalOpen = true"
                                    class="btn btn-outline-dark btn-sm text-nowrap">
                                <i class="bi bi-plus-lg"></i>
                                <span>Topik Sendiri</span>
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <!-- DAFTAR TOPIK (LIST VERTIKAL KE BAWAH) -->
        <div class="card shadow-sm border-light-subtle bg-white overflow-hidden">
            @if ($topikList->isEmpty())
                <div class="card-body py-5 text-center">
                    <i class="bi bi-folder-x fs-1 text-secondary mb-2 d-block"></i>
                    <h3 class="h6 fw-bold text-dark">Belum ada topik TA yang tersedia</h3>
                    <p class="text-secondary small mb-0">
                        Koordinator TA sedang menyusun daftar topik. Silakan cek kembali secara berkala.
                    </p>
                </div>
            @else
                <div class="list-group list-group-flush">
                    @foreach ($topikList as $topik)
                        @php
                            $alreadyApplied = ($proposalsAttemptIni ?? $myProposals)->contains(fn ($p) => $p->topik_ta_id === $topik->id);
                            $topikDosens = ($topik->dosens && $topik->dosens->isNotEmpty()
                                ? $topik->dosens
                                : ($topik->dosen ? collect([$topik->dosen]) : collect()))
                                ->map(fn ($d) => $d->user?->name)
                                ->filter()
                                ->values();
                        @endphp

                        <div class="list-group-item px-3 px-md-4 py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 {{ $alreadyApplied ? 'bg-primary-subtle bg-opacity-10' : 'bg-white' }}">
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <h2 class="h6 fw-bold text-dark mb-0" style="font-size: 0.9375rem;">
                                        {{ $topik->judul_topik }}
                                    </h2>
                                    @if ($alreadyApplied)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-medium" style="font-size: 0.7rem;">
                                            Sudah Diajukan
                                        </span>
                                    @endif
                                </div>

                                <p class="text-secondary small mb-1.5 lh-sm" style="font-size: 0.8125rem;">
                                    {{ Str::limit($topik->deskripsi ?: 'Tidak ada deskripsi rinci untuk topik ini.', 180) }}
                                </p>

                                @if ($topikDosens->isNotEmpty())
                                    <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1.5" style="font-size: 0.78rem;">
                                        <span class="text-secondary">Calon Dosen Pembimbing:</span>
                                        @foreach ($topikDosens as $namaDosen)
                                            <span class="badge bg-light text-dark border fw-medium">{{ $namaDosen }}</span>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="d-flex flex-wrap align-items-center gap-2 text-secondary" style="font-size: 0.75rem;">
                                    <span>{{ $topik->batchTa->nama ?? $topik->prodi }}</span>
                                    <span>&middot;</span>
                                    <span>Kelompok Diterima: <strong class="text-dark">{{ $topik->jumlahLolos() }}</strong></span>
                                </div>
                            </div>

                            <div class="flex-shrink-0">
                                @if ($hasTugasAkhir ?? false)
                                    <button type="button" disabled class="btn btn-light border text-secondary btn-sm text-nowrap" style="cursor: not-allowed;">
                                        <i class="bi bi-lock"></i> Ajukan
                                    </button>
                                @elseif ($hasAcceptedProposal)
                                    <button type="button" disabled class="btn btn-light border text-secondary btn-sm text-nowrap">
                                        <i class="bi bi-check2-all"></i> Sudah Diterima
                                    </button>
                                @elseif (! ($kesempatanPengajuanTersedia ?? true))
                                    <button type="button" disabled class="btn btn-light border text-secondary btn-sm text-nowrap">
                                        <i class="bi bi-lock"></i> Batch 2 Selesai
                                    </button>
                                @elseif ($alreadyApplied)
                                    <button type="button" disabled class="btn btn-outline-primary btn-sm text-nowrap">
                                        <i class="bi bi-check-circle"></i> Sudah Diajukan
                                    </button>
                                @else
                                    <button type="button"
                                        @click="openSubmit({
                                            id: {{ $topik->id }},
                                            batch_ta_id: {{ (int) $topik->batch_ta_id }},
                                            batch_nama: @js($topik->batchTa->nama ?? ''),
                                            judul_topik: @js($topik->judul_topik),
                                            prodi: @js($topik->prodi),
                                            owner_dosen_id: {{ (int) ($topik->dosen_id ?: ($topik->dosens->first()?->id ?? 0)) }},
                                            owner_dosen_name: @js($topik->dosen?->user?->name ?? ($topik->dosens->first()?->user?->name ?? '-')),
                                            dosens: @js($topikDosens->all())
                                        })"
                                        class="btn btn-dark btn-sm text-nowrap">
                                        <i class="bi bi-pencil-square"></i>
                                        <span>Ajukan</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($topikList->hasPages())
            <div class="d-flex justify-content-center pt-2">
                {{ $topikList->links() }}
            </div>
        @endif
      </div>
    </div>

    <!-- TAB PROPOSAL SAYA -->
    <div x-show="activeTab === 'proposalku'" x-cloak>
      <div class="d-flex flex-column gap-3">
        <div class="card shadow-sm border-light-subtle">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold text-dark mb-0">Riwayat Proposal Topik TA</h2>
                <p class="text-secondary small mb-0">
                    Pantau perkembangan pengajuan dan catatan evaluasi dosen.
                </p>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
                    <thead class="table-light">
                        <tr>
                            <th class="py-2.5 px-3">Judul Proposal & Topik</th>
                            <th class="py-2.5 px-3">Anggota Kelompok</th>
                            <th class="py-2.5 px-3">Tgl Pengajuan</th>
                            <th class="py-2.5 px-3">Berkas / Dokumen</th>
                            <th class="py-2.5 px-3">Status Seleksi</th>
                            <th class="py-2.5 px-3">Catatan Dosen Evaluator</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($myProposals as $proposal)
                            @php
                                $badge = $proposal->status_badge;
                            @endphp

                            <tr class="{{ $proposal->isLolos() ? 'table-success' : ($proposal->isTidakLolos() ? 'table-danger' : '') }}">
                                <td class="px-3 py-3">
                                    <p class="fw-bold text-dark mb-1">{{ $proposal->judul_proposal }}</p>

                                    <span class="text-secondary small d-block">
                                        @if ($proposal->isRondeExtra())
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle me-1">Ronde Extra FIFO</span>
                                        @elseif ($proposal->isTopikMandiri())
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle me-1">Topik Mandiri</span>
                                        @else
                                            Topik:
                                            <span class="fw-medium text-dark">
                                                {{ $proposal->topik->judul_topik ?? '-' }}
                                            </span>
                                        @endif
                                    </span>

                                    @if ($proposal->kandidatDosen && $proposal->kandidatDosen->isNotEmpty())
                                        <div class="d-flex flex-wrap gap-1 mt-1.5">
                                            @foreach ($proposal->kandidatDosen as $kand)
                                                @php
                                                    $kClass = match ($kand->status) {
                                                        'diterima' => 'bg-success-subtle text-success border border-success-subtle',
                                                        'ditolak' => 'bg-danger-subtle text-danger border border-danger-subtle',
                                                        default => 'bg-light text-dark border',
                                                    };
                                                @endphp
                                                <span class="badge {{ $kClass }} fw-normal" style="font-size: 0.68rem;">
                                                    #{{ $kand->urutan }} {{ $kand->dosen?->user?->name ?? '-' }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if ($proposal->ringkasan)
                                        <p class="text-secondary small mt-1 mb-0 fst-italic text-truncate" style="max-width: 320px;">
                                            "{{ $proposal->ringkasan }}"
                                        </p>
                                    @endif
                                </td>

                                <td class="px-3 py-3">
                                    <div class="d-flex flex-column gap-1">
                                        @forelse ($proposal->anggota as $anggota)
                                            <span class="small text-dark">
                                                <i class="bi bi-person me-1 text-secondary"></i>
                                                {{ $anggota->user->name ?? 'Mahasiswa' }}

                                                @if (($anggota->pivot->peran ?? '') === 'ketua')
                                                    <span class="badge bg-primary-subtle text-primary">Ketua</span>
                                                @else
                                                    <span class="badge bg-light text-secondary border">Anggota</span>
                                                @endif
                                            </span>
                                        @empty
                                            <span class="text-secondary small">Belum ada data anggota.</span>
                                        @endforelse
                                    </div>
                                </td>

                                <td class="px-3 py-3 text-nowrap text-secondary">
                                    {{ $proposal->created_at->format('d M Y, H:i') }} WIB
                                </td>

                                <td class="px-3 py-3 text-nowrap">
                                    <div class="d-flex flex-column gap-1">
                                        @if ($proposal->file_proposal)
                                            <a href="{{ asset('storage/' . $proposal->file_proposal) }}" target="_blank"
                                                class="small text-primary text-decoration-none fw-semibold">
                                                <i class="bi bi-file-earmark-arrow-down me-1"></i>Unduh Berkas
                                            </a>
                                        @endif

                                        @if ($proposal->link_ecourse)
                                            <a href="{{ $proposal->link_ecourse }}" target="_blank"
                                                class="small text-secondary text-decoration-none">
                                                <i class="bi bi-box-arrow-up-right me-1"></i>Tautan Pengumpulan
                                            </a>
                                        @endif

                                        @if (!$proposal->file_proposal && !$proposal->link_ecourse)
                                            <span class="text-secondary small">-</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-3 py-3 text-nowrap">
                                    <span class="badge {{ $badge['class'] }} d-inline-flex align-items-center gap-1 py-1 px-2">
                                        <i class="bi {{ $badge['icon'] }}"></i>
                                        <span>{{ $badge['label'] }}</span>
                                    </span>

                                    @if ($proposal->tanggal_keputusan)
                                        <span class="d-block text-secondary small mt-1" style="font-size: 0.7rem;">
                                            {{ $proposal->tanggal_keputusan->format('d M Y') }}
                                        </span>
                                    @endif
                                </td>

                                <td class="px-3 py-3">
                                    @if ($proposal->catatan_dosen)
                                        <div class="p-2 rounded bg-light border text-dark small" style="white-space: pre-line;">
                                            {{ $proposal->catatan_dosen }}
                                        </div>
                                    @else
                                        <span class="text-secondary small fst-italic">Belum ada catatan evaluasi.</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-4 text-center text-secondary">
                                    Anda belum pernah mengajukan Proposal Topik.
                                    Silakan pilih topik yang diminati pada tab Daftar Topik.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
      </div>
    </div>

    <!-- MODAL PENGAJUAN PROPOSAL TOPIK -->
    @if (!($hasTugasAkhir ?? false))
        <div x-show="submitModalOpen" x-cloak class="modal-backdrop-custom">
            <div class="modal-dialog modal-dialog-centered w-100 mx-3"
                style="max-width: 560px;"
                @click.away="submitModalOpen = false">

                <div class="modal-content bg-white shadow-lg border-0 rounded-3">

                    <div class="modal-header border-bottom py-3 px-4">
                        <div>
                            <h5 class="modal-title fs-6 fw-bold text-dark mb-0">Ajukan Proposal Topik TA</h5>
                            <p class="text-secondary small mb-0">
                                Isi informasi proposal dan anggota kelompok Anda.
                            </p>
                        </div>

                        <button type="button" class="btn-close" @click="submitModalOpen = false"></button>
                    </div>

                    <template x-if="selectedTopik">
                        <form :action="'/topik/' + selectedTopik.id + '/proposal'"
                            method="POST"
                            enctype="multipart/form-data">

                            @csrf

                            <div class="modal-body p-4 d-flex flex-column gap-3"
                                style="font-size: 0.8125rem; max-height: 70vh; overflow-y: auto;">

                                <!-- INFORMASI TOPIK -->
                                <div class="p-3 rounded bg-light border border-light-subtle">
                                    <span class="text-secondary small fw-bold text-uppercase d-block mb-1"
                                        style="font-size: 0.65rem;">
                                        Topik Penelitian yang Dipilih:
                                    </span>

                                    <p class="fw-bold text-dark mb-1" x-text="selectedTopik.judul_topik"></p>

                                    <div class="d-flex flex-wrap align-items-center gap-1.5 mt-1">
                                        <span class="badge bg-white text-dark border" x-text="selectedTopik.batch_nama || selectedTopik.prodi"></span>
                                        <template x-for="namaDosen in (selectedTopik.dosens || [])" :key="namaDosen">
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-normal" x-text="namaDosen"></span>
                                        </template>
                                    </div>
                                </div>

                                <!-- JUDUL PROPOSAL -->
                                <div>
                                    <label class="form-label fw-semibold text-dark small mb-1">
                                        Judul Proposal Topik <span class="text-danger">*</span>
                                    </label>

                                    <input type="text"
                                        name="judul_proposal"
                                        value="{{ old('judul_proposal') }}"
                                        required
                                        maxlength="255"
                                        placeholder="Masukkan judul proposal penelitian..."
                                        class="form-control form-control-sm">

                                    @error('judul_proposal')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <!-- RINGKASAN -->
                                <div>
                                    <label class="form-label fw-semibold text-dark small mb-1">
                                        Ringkasan / Rumusan Masalah Singkat
                                    </label>

                                    <textarea name="ringkasan"
                                        rows="3"
                                        placeholder="Tuliskan latar belakang singkat dan metodologi penyelesaian..."
                                        class="form-control form-control-sm">{{ old('ringkasan') }}</textarea>

                                    @error('ringkasan')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <!-- 3 KANDIDAT DOSEN PEMBIMBING (KANDIDAT 1 TERKUNCI) -->
                                <div class="p-3 rounded bg-light border d-flex flex-column gap-2">
                                    <span class="text-dark fw-semibold small">Urutan 3 Kandidat Dosen Pembimbing</span>
                                    <div>
                                        <label class="form-label small text-secondary mb-0.5">Kandidat #1 (Terkunci - Pemilik Topik)</label>
                                        <input type="text" class="form-control form-control-sm bg-white" :value="selectedTopik.owner_dosen_name" disabled>
                                    </div>
                                    <div>
                                        <label class="form-label small text-dark mb-0.5">Kandidat #2 <span class="text-danger">*</span></label>
                                        <select name="kandidat_2_id" class="form-select form-select-sm" required>
                                            <option value="">Pilih Kandidat #2...</option>
                                            @foreach (($allDosenList ?? collect()) as $dosenOpt)
                                                <option value="{{ $dosenOpt->id }}" :disabled="Number({{ $dosenOpt->id }}) === Number(selectedTopik.owner_dosen_id)">
                                                    {{ $dosenOpt->user->name ?? '-' }} ({{ $dosenOpt->kode_dosen ?? '-' }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label small text-dark mb-0.5">Kandidat #3 <span class="text-danger">*</span></label>
                                        <select name="kandidat_3_id" class="form-select form-select-sm" required>
                                            <option value="">Pilih Kandidat #3...</option>
                                            @foreach (($allDosenList ?? collect()) as $dosenOpt)
                                                <option value="{{ $dosenOpt->id }}" :disabled="Number({{ $dosenOpt->id }}) === Number(selectedTopik.owner_dosen_id)">
                                                    {{ $dosenOpt->user->name ?? '-' }} ({{ $dosenOpt->kode_dosen ?? '-' }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <!-- ANGGOTA KELOMPOK (PENCARIAN NAMA / NIM — KHUSUS ENROLLED) -->
                                <div>
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                        <label class="form-label fw-semibold text-dark small mb-0">
                                            Anggota Kelompok Tambahan (Opsional, Maks. 2)
                                        </label>
                                        <span class="badge bg-light text-dark border" style="font-size: 0.7rem;"
                                              x-text="selectedAnggotaIds.length + '/2 dipilih'"></span>
                                    </div>

                                    <!-- Hidden inputs untuk anggota_ids[] -->
                                    <template x-for="id in selectedAnggotaIds" :key="'hidden-anggota-' + id">
                                        <input type="hidden" name="anggota_ids[]" :value="id">
                                    </template>

                                    <!-- Chip teman yang sudah dipilih -->
                                    <div class="d-flex flex-wrap gap-1.5 mb-2" x-show="selectedTeammates().length > 0">
                                        <template x-for="member in selectedTeammates()" :key="'chip-' + member.id">
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle d-inline-flex align-items-center gap-1.5 py-1 px-2 fw-normal">
                                                <span class="font-monospace fw-semibold" x-text="member.nim"></span>
                                                <span x-text="member.name"></span>
                                                <button type="button"
                                                        @click="removeTeammate(member.id)"
                                                        class="btn-close"
                                                        style="font-size: 0.55rem;"
                                                        aria-label="Hapus anggota"></button>
                                            </span>
                                        </template>
                                    </div>

                                    <!-- Kolom pencarian teman berdasarkan Nama atau NIM -->
                                    <div class="input-group input-group-sm mb-2">
                                        <span class="input-group-text bg-white text-secondary">
                                            <i class="bi bi-search"></i>
                                        </span>
                                        <input type="text"
                                               x-model="teammateSearch"
                                               placeholder="Cari teman satu kelompok berdasarkan nama atau NIM..."
                                               class="form-control">
                                    </div>

                                    <!-- Daftar mahasiswa yang sudah enroll di ruang TA yang sama -->
                                    <div class="border rounded p-2 bg-white d-flex flex-column gap-1.5"
                                         style="max-height: 185px; overflow-y: auto;">
                                        <template x-if="teammatesForCurrentBatch().length === 0">
                                            <div class="text-secondary small text-center py-2">
                                                Belum ada mahasiswa lain yang sudah enroll pada ruang TA ini.
                                            </div>
                                        </template>

                                        <template x-if="teammatesForCurrentBatch().length > 0 && filteredTeammates().length === 0">
                                            <div class="text-secondary small text-center py-2">
                                                Tidak ada teman enrolled yang cocok dengan pencarian "<span x-text="teammateSearch"></span>".
                                            </div>
                                        </template>

                                        <template x-for="mhs in filteredTeammates()" :key="'opt-' + mhs.id">
                                            <label class="d-flex align-items-center justify-content-between gap-2 px-2.5 py-1.5 rounded border mb-0"
                                                   :class="isTeammateSelected(mhs.id) ? 'border-primary bg-primary-subtle bg-opacity-25' : 'border-light-subtle bg-light bg-opacity-25'"
                                                   :style="!isTeammateSelected(mhs.id) && selectedAnggotaIds.length >= 2 ? 'opacity: 0.55; cursor: not-allowed;' : 'cursor: pointer;'">
                                                <div class="d-flex align-items-center gap-2 min-w-0">
                                                    <input type="checkbox"
                                                           class="form-check-input mt-0 flex-shrink-0"
                                                           :checked="isTeammateSelected(mhs.id)"
                                                           :disabled="!isTeammateSelected(mhs.id) && selectedAnggotaIds.length >= 2"
                                                           @change="toggleTeammate(mhs.id)">
                                                    <div class="min-w-0">
                                                        <span class="fw-medium text-dark d-block text-truncate" x-text="mhs.name"></span>
                                                        <span class="text-secondary font-monospace" style="font-size: 0.72rem;" x-text="mhs.nim"></span>
                                                    </div>
                                                </div>
                                                <span class="badge bg-white text-secondary border fw-normal flex-shrink-0"
                                                      style="font-size: 0.68rem;"
                                                      x-text="isTeammateSelected(mhs.id) ? 'Dipilih' : 'Enrolled'"></span>
                                            </label>
                                        </template>
                                    </div>

                                    <small class="text-secondary d-block mt-1" style="font-size: 0.72rem;">
                                        Anda otomatis tercatat sebagai ketua kelompok. Hanya teman yang sudah enroll di ruang TA yang sama yang muncul di daftar ini.
                                    </small>

                                    @error('anggota_ids')
                                        <small class="text-danger d-block">{{ $message }}</small>
                                    @enderror

                                    @error('anggota_ids.*')
                                        <small class="text-danger d-block">{{ $message }}</small>
                                    @enderror
                                </div>

                                <!-- FILE PROPOSAL (CLEAN DROPZONE) -->
                                <div x-data="{ fileName: '' }">
                                    <label class="form-label">
                                        Dokumen Proposal Topik <span class="text-danger">*</span>
                                    </label>

                                    <label class="clean-dropzone position-relative mb-0">
                                        <input type="file"
                                               name="file_proposal"
                                               accept=".pdf,.docx"
                                               required
                                               class="position-absolute opacity-0"
                                               style="width: 1px; height: 1px; pointer-events: none;"
                                               @change="fileName = $event.target.files[0]?.name || ''">
                                        <i class="bi bi-cloud-arrow-up fs-5 text-secondary d-block mb-1"></i>
                                        <span class="d-block fw-medium text-dark small"
                                              x-text="fileName || 'Pilih file dokumen proposal (wajib)'"></span>
                                        <span class="d-block text-secondary mt-0.5" style="font-size: 0.72rem;">
                                            PDF atau DOCX, ukuran maksimal 25 MB
                                        </span>
                                    </label>

                                    @error('file_proposal')
                                        <small class="text-danger d-block mt-1">{{ $message }}</small>
                                    @enderror
                                </div>

                                <!-- LINK ECOURSE -->
                                <div>
                                    <label class="form-label fw-semibold text-dark small mb-1">
                                        Tautan Pengumpulan eCourse / Google Drive (Opsional)
                                    </label>

                                    <input type="url"
                                        name="link_ecourse"
                                        value="{{ old('link_ecourse') }}"
                                        placeholder="https://ecourse.del.ac.id/... atau https://drive.google.com/..."
                                        class="form-control form-control-sm">

                                    @error('link_ecourse')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                            </div>

                            <div class="modal-footer d-flex justify-content-end gap-2">
                                <button type="button"
                                    @click="submitModalOpen = false"
                                    class="btn btn-outline-secondary btn-sm">
                                    Batal
                                </button>

                                <button type="submit"
                                    class="btn btn-dark btn-sm">
                                    Kirim
                                </button>
                            </div>
                        </form>
                    </template>
                </div>
            </div>
        </div>

        <!-- MODAL PROPOSAL TOPIK BUATAN SENDIRI (MANDIRI) -->
        @if (isset($enrolledBatches) && $enrolledBatches->isNotEmpty())
            @php $defaultMandiriBatch = $enrolledBatches->first(); @endphp
            <div x-show="mandiriModalOpen" x-cloak class="modal-backdrop-custom">
                <div class="modal-dialog modal-dialog-centered w-100 mx-3"
                     style="max-width: 560px;"
                     @click.away="mandiriModalOpen = false">
                    <div class="modal-content bg-white shadow-lg border-0 rounded-3">
                        <div class="modal-header border-bottom py-3 px-4">
                            <div>
                                <h5 class="modal-title fs-6 fw-bold text-dark mb-0">Ajukan Topik Buatan Sendiri</h5>
                                <p class="text-secondary small mb-0">Ruang: <strong>{{ $defaultMandiriBatch->nama }}</strong>. Pilih 3 kandidat dosen berurutan.</p>
                            </div>
                            <button type="button" class="btn-close" @click="mandiriModalOpen = false"></button>
                        </div>
                        <form action="{{ route('proposal.store-mandiri', $defaultMandiriBatch) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="modal-body p-4 d-flex flex-column gap-3" style="font-size: 0.8125rem; max-height: 70vh; overflow-y: auto;">
                                <div>
                                    <label class="form-label fw-semibold text-dark small mb-1">Judul Proposal Mandiri <span class="text-danger">*</span></label>
                                    <input type="text" name="judul_proposal" required maxlength="255" placeholder="Masukkan judul topik usulan Anda..." class="form-control form-control-sm">
                                </div>
                                <div>
                                    <label class="form-label fw-semibold text-dark small mb-1">Ringkasan / Rumusan Masalah</label>
                                    <textarea name="ringkasan" rows="3" placeholder="Ringkasan latar belakang dan metodologi..." class="form-control form-control-sm"></textarea>
                                </div>
                                <div class="p-3 rounded bg-light border d-flex flex-column gap-2">
                                    <span class="text-dark fw-semibold small">Pilih 3 Kandidat Dosen Pembimbing (Berurutan)</span>
                                    @for ($k = 1; $k <= 3; $k++)
                                        <div>
                                            <label class="form-label small text-dark mb-0.5">Kandidat #{{ $k }} <span class="text-danger">*</span></label>
                                            <select name="kandidat_dosen_ids[]" class="form-select form-select-sm" required>
                                                <option value="">Pilih Kandidat #{{ $k }}...</option>
                                                @foreach (($allDosenList ?? collect()) as $dosenOpt)
                                                    <option value="{{ $dosenOpt->id }}">{{ $dosenOpt->user->name ?? '-' }} ({{ $dosenOpt->kode_dosen ?? '-' }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endfor
                                </div>
                                <div>
                                    <label class="form-label fw-semibold text-dark small mb-1">Dokumen Proposal (PDF / DOCX) <span class="text-danger">*</span></label>
                                    <input type="file" name="file_proposal" accept=".pdf,.docx" required class="form-control form-control-sm">
                                </div>
                            </div>
                            <div class="modal-footer d-flex justify-content-end gap-2">
                                <button type="button" @click="mandiriModalOpen = false" class="btn btn-outline-secondary btn-sm">Batal</button>
                                <button type="submit" class="btn btn-dark btn-sm">Kirim</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        <!-- MODAL RONDE EXTRA (FIFO - 1 JAM) -->
        @if (isset($rondeExtraBatches) && $rondeExtraBatches->isNotEmpty())
            @foreach ($rondeExtraBatches as $extraBatch)
                @php $extraQuotas = $rondeExtraQuotas[$extraBatch->id] ?? collect(); @endphp
                <div x-show="extraModalOpen && selectedExtraBatchId === {{ $extraBatch->id }}" x-cloak class="modal-backdrop-custom">
                    <div class="modal-dialog modal-dialog-centered w-100 mx-3"
                         style="max-width: 540px;"
                         @click.away="extraModalOpen = false">
                        <div class="modal-content bg-white shadow-lg border-0 rounded-3">
                            <div class="modal-header border-bottom py-3 px-4">
                                <div>
                                    <h5 class="modal-title fs-6 fw-bold text-dark mb-0">Ronde Extra (Gel. 4 FIFO)</h5>
                                    <p class="text-secondary small mb-0">{{ $extraBatch->nama }} — siapa cepat dia dapat sesuai sisa kuota.</p>
                                </div>
                                <button type="button" class="btn-close" @click="extraModalOpen = false"></button>
                            </div>
                            <form action="{{ route('proposal.ronde-extra.store', $extraBatch) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="modal-body p-4 d-flex flex-column gap-3" style="font-size: 0.8125rem;">
                                    <div>
                                        <label class="form-label fw-semibold text-dark small mb-1">Dosen Pembimbing (Sisa Kuota &gt; 0) <span class="text-danger">*</span></label>
                                        <select name="dosen_id" class="form-select form-select-sm" required>
                                            <option value="">Pilih dosen...</option>
                                            @foreach ($extraQuotas as $qItem)
                                                <option value="{{ $qItem->dosen_id }}">
                                                    {{ $qItem->dosen?->user?->name ?? '-' }} — Sisa kuota: {{ $qItem->sisa_kuota }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label fw-semibold text-dark small mb-1">Judul Proposal <span class="text-danger">*</span></label>
                                        <input type="text" name="judul_proposal" required maxlength="255" class="form-control form-control-sm">
                                    </div>
                                    <div>
                                        <label class="form-label fw-semibold text-dark small mb-1">Ringkasan</label>
                                        <textarea name="ringkasan" rows="2" class="form-control form-control-sm"></textarea>
                                    </div>
                                    <div>
                                        <label class="form-label fw-semibold text-dark small mb-1">Dokumen Proposal (PDF / DOCX) <span class="text-danger">*</span></label>
                                        <input type="file" name="file_proposal" accept=".pdf,.docx" required class="form-control form-control-sm">
                                    </div>
                                </div>
                                <div class="modal-footer d-flex justify-content-end gap-2">
                                    <button type="button" @click="extraModalOpen = false" class="btn btn-outline-secondary btn-sm">Batal</button>
                                    <button type="submit" class="btn btn-dark btn-sm">Ambil</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
    @endif

</div>
@endsection
