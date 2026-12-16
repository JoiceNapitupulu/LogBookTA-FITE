@extends('layouts.notion')

@section('title', 'Seleksi Proposal Topik')
@section('breadcrumb', 'Seleksi Proposal Topik')

@section('content')
<div class="d-flex flex-column gap-4" x-data="{
    evalModalOpen: false,
    selectedProposal: null,
    openEval(proposal) {
        this.selectedProposal = proposal;
        this.evalModalOpen = true;
    }
}">

  <!-- Header Halaman -->
  <div class="pb-3 border-bottom">
    <h1 class="h4 fw-bold text-dark mb-1">Seleksi Proposal Topik</h1>
    <p class="text-secondary small mb-0">Tinjau, terima, atau tolak Proposal Topik mahasiswa untuk topik yang menugaskan Anda sebagai calon dosen pembimbing.</p>
  </div>

  <!-- Ringkasan Statistik Dosen -->
  @php
    $totalDiterima = $incomingProposals->filter(fn ($p) => $p->isDiterima())->count();
    $selectedBatchId = $selectedBatchId ?? null;
    $selectedStatus = $selectedStatus ?? '';
    $availableBatches = $availableBatches ?? collect();
  @endphp
  <div class="row g-3">
    <div class="col-6 col-md-3">
      <div class="card shadow-sm border-light-subtle h-100 p-3 bg-white">
        <span class="text-secondary small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">Topik Ditugaskan</span>
        <p class="h4 fw-bold text-dark mb-0">{{ $myTopik->count() }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Oleh Koordinator TA</span>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card shadow-sm border-light-subtle h-100 p-3 bg-white">
        <span class="text-secondary small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">Proposal Masuk</span>
        <p class="h4 fw-bold text-dark mb-0">{{ $incomingProposals->count() }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Sesuai filter aktif</span>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card shadow-sm border-warning-subtle h-100 p-3 bg-white">
        <span class="text-warning-emphasis small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">Menunggu Keputusan</span>
        <p class="h4 fw-bold text-warning-emphasis mb-0">{{ $pendingProposalsCount ?? 0 }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Perlu evaluasi seleksi</span>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card shadow-sm border-success-subtle h-100 p-3 bg-white">
        <span class="text-success-emphasis small fw-semibold text-uppercase d-block mb-1" style="font-size: 0.7rem;">Proposal Diterima</span>
        <p class="h4 fw-bold text-success mb-0">{{ $totalDiterima }}</p>
        <span class="text-secondary small" style="font-size: 0.75rem;">Terhubung ke Bimbingan TA</span>
      </div>
    </div>
  </div>

  <!-- Daftar Proposal Masuk (Seleksi & Keputusan Dosen) -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-header bg-white py-3 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <h2 class="h6 fw-bold text-dark mb-0">Daftar Proposal Masuk untuk Topik Anda</h2>
        @if (($pendingProposalsCount ?? 0) > 0)
          <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
            {{ $pendingProposalsCount }} menunggu review
          </span>
        @endif
      </div>

      <form method="GET" action="{{ route('dosen.proposal.index') }}" class="d-flex flex-wrap align-items-center gap-2">
        @if ($availableBatches->isNotEmpty())
          <select name="batch_ta_id" class="form-select form-select-sm" style="width: auto;">
            <option value="">Semua Ruang TA</option>
            @foreach ($availableBatches as $batchOpt)
              <option value="{{ $batchOpt->id }}" @selected((int) $selectedBatchId === (int) $batchOpt->id)>
                {{ $batchOpt->nama }}
              </option>
            @endforeach
          </select>
        @endif

        <select name="status" class="form-select form-select-sm" style="width: auto;">
          <option value="">Semua Status</option>
          <option value="menunggu" @selected($selectedStatus === 'menunggu')>Menunggu Keputusan</option>
          <option value="diterima" @selected($selectedStatus === 'diterima')>Diterima</option>
          <option value="ditolak" @selected($selectedStatus === 'ditolak')>Ditolak</option>
        </select>

        <button type="submit" class="btn btn-sm btn-outline-dark">Filter</button>

        @if ($selectedBatchId || $selectedStatus !== '')
          <a href="{{ route('dosen.proposal.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        @endif
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
        <thead class="table-light">
          <tr>
            <th class="py-2.5 px-3">Mahasiswa</th>
            <th class="py-2.5 px-3">Topik &amp; Ruang TA</th>
            <th class="py-2.5 px-3">Judul &amp; Berkas Proposal</th>
            <th class="py-2.5 px-3">Status</th>
            <th class="py-2.5 px-3 text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($incomingProposals as $proposal)
            @php
              $badge = $proposal->status_badge;
              $catatanTampil = $proposal->catatan_review ?? $proposal->catatan_dosen;
              $proposalMembers = ($proposal->anggota && $proposal->anggota->isNotEmpty()
                  ? $proposal->anggota
                  : ($proposal->mahasiswa ? collect([$proposal->mahasiswa]) : collect()))->values();
              $memberCount = max($proposalMembers->count(), 1);
              $evalPayload = [
                  'id' => $proposal->id,
                  'judul_proposal' => $proposal->judul_proposal,
                  'topik_judul' => $proposal->topik->judul_topik ?? '-',
                  'jumlah_anggota' => $memberCount,
                  'catatan' => $catatanTampil ?? '',
              ];
            @endphp
            <tr>
              <td class="px-3 py-2.5 text-nowrap">
                @if ($proposal->isDiterima())
                  <div class="d-flex flex-column gap-1">
                    @foreach ($proposalMembers as $member)
                      <div>
                        <span class="font-monospace text-secondary me-1">{{ $member->nim ?? '-' }}</span>
                        <span class="text-dark fw-medium">{{ $member->user->name ?? '-' }}</span>
                      </div>
                    @endforeach
                  </div>
                @else
                  <div class="d-flex align-items-center gap-1.5 text-secondary">
                    <i class="bi bi-incognito"></i>
                    <span class="fw-medium text-dark">Kelompok Pengaju (Anonim)</span>
                  </div>
                  <span class="text-secondary small">{{ $memberCount }} Mahasiswa</span>
                @endif
              </td>
              <td class="px-3 py-2.5" style="min-width: 200px; max-width: 280px;">
                <span class="fw-semibold text-dark d-block">{{ Str::limit($proposal->topik->judul_topik ?? '-', 65) }}</span>
                <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                  @if ($proposal->batchTa ?? $proposal->topik?->batchTa)
                    <span class="badge bg-light text-dark border fw-normal" style="font-size: 0.68rem;">
                      {{ ($proposal->batchTa ?? $proposal->topik->batchTa)->nama }}
                    </span>
                  @endif
                  @if ((int) ($proposal->attempt ?? 1) === 2)
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.68rem;">Batch 2</span>
                  @endif
                </div>
              </td>
              <td class="px-3 py-2.5" style="min-width: 220px; max-width: 320px;">
                <p class="fw-semibold text-dark mb-1">{{ $proposal->judul_proposal }}</p>
                @if ($proposal->ringkasan)
                  <p class="text-secondary small mb-1 text-truncate" style="max-width: 280px;">{{ $proposal->ringkasan }}</p>
                @endif
                <div class="d-flex flex-wrap align-items-center gap-2">
                  @if ($proposal->file_proposal)
                    <a href="{{ asset('storage/' . $proposal->file_proposal) }}" target="_blank" class="small text-primary text-decoration-none fw-semibold">
                      <i class="bi bi-file-earmark-arrow-down me-1"></i>Unduh Berkas
                    </a>
                  @endif
                  @if ($proposal->link_ecourse)
                    <a href="{{ $proposal->link_ecourse }}" target="_blank" class="small text-secondary text-decoration-none">
                      <i class="bi bi-box-arrow-up-right me-1"></i>Tautan
                    </a>
                  @endif
                </div>
              </td>
              <td class="px-3 py-2.5 text-nowrap">
                <span class="badge {{ $badge['class'] }} d-inline-flex align-items-center gap-1 py-1 px-2">
                  <i class="bi {{ $badge['icon'] }}"></i>
                  <span>{{ $badge['label'] }}</span>
                </span>
                @if ($proposal->isDiterima())
                  <div class="text-success small fw-medium mt-1" style="font-size: 0.72rem;">
                    Terhubung ke Bimbingan TA
                  </div>
                @endif
                @if ($catatanTampil)
                  <div class="text-secondary small mt-1 text-truncate" style="max-width: 180px;" title="{{ $catatanTampil }}">
                    Catatan: {{ $catatanTampil }}
                  </div>
                @endif
              </td>
              <td class="px-3 py-2.5 text-end text-nowrap">
                @if ($proposal->isDiajukan() || $proposal->isTahap1Direview())
                  <button type="button"
                          @click='openEval(@json($evalPayload))'
                          class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1">
                    <i class="bi bi-clipboard-check"></i>
                    <span>Review</span>
                  </button>
                @else
                  <span class="text-secondary small">
                    Diputuskan{{ $proposal->reviewer?->user?->name ? ' oleh ' . $proposal->reviewer->user->name : '' }}
                  </span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="py-5 text-center text-secondary">
                Belum ada proposal yang masuk untuk topik Anda.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- MODAL: EVALUASI / KEPUTUSAN PROPOSAL (DOSEN) -->
  <div x-show="evalModalOpen" x-cloak class="modal-backdrop-custom">
    <div class="modal-dialog modal-dialog-centered w-100 mx-3" style="max-width: 520px;" @click.away="evalModalOpen = false">
      <div class="modal-content bg-white shadow-lg border-0 rounded-3">

        <div class="modal-header border-bottom py-3 px-4">
          <div>
            <h5 class="modal-title fs-6 fw-bold text-dark mb-0">Evaluasi Keputusan Proposal Topik</h5>
            <p class="text-secondary small mb-0">Tentukan apakah proposal ini diterima untuk Anda bimbing.</p>
          </div>
          <button type="button" class="btn-close" @click="evalModalOpen = false"></button>
        </div>

        <template x-if="selectedProposal">
          <form :action="'/proposal/' + selectedProposal.id + '/keputusan'" method="POST">
            @csrf
            @method('PATCH')

            <div class="modal-body p-4 d-flex flex-column gap-3" style="font-size: 0.8125rem;">

              <!-- Profil Kelompok Anonim & Proposal -->
              <div class="p-3 rounded bg-light border border-light-subtle">
                <span class="text-secondary small fw-bold text-uppercase d-block mb-1" style="font-size: 0.65rem;">Pengaju:</span>
                <p class="fw-semibold text-dark mb-2" x-text="'Kelompok Pengaju (Anonim) · ' + (selectedProposal.jumlah_anggota || 1) + ' Mahasiswa'"></p>

                <span class="text-secondary small fw-bold text-uppercase d-block mb-1" style="font-size: 0.65rem;">Topik Penelitian:</span>
                <p class="text-secondary small mb-2" x-text="selectedProposal.topik_judul"></p>

                <span class="text-secondary small fw-bold text-uppercase d-block mb-1" style="font-size: 0.65rem;">Judul Proposal:</span>
                <p class="text-dark small fw-semibold mb-0" x-text="selectedProposal.judul_proposal"></p>
              </div>

              <!-- Pilihan Keputusan -->
              <div>
                <label class="form-label fw-semibold text-dark small mb-2">Keputusan Seleksi <span class="text-danger">*</span></label>
                <div class="d-flex gap-2">
                  <label class="btn btn-outline-success btn-sm flex-fill d-flex align-items-center justify-content-center gap-2 py-2" style="cursor: pointer;">
                    <input type="radio" name="keputusan" value="diterima" checked class="form-check-input mt-0">
                    <span class="fw-semibold">Accept / Terima</span>
                  </label>
                  <label class="btn btn-outline-danger btn-sm flex-fill d-flex align-items-center justify-content-center gap-2 py-2" style="cursor: pointer;">
                    <input type="radio" name="keputusan" value="ditolak" class="form-check-input mt-0">
                    <span class="fw-semibold">Reject / Tolak</span>
                  </label>
                </div>
                <div class="alert alert-light border mt-2 mb-0 py-2 px-3 small text-secondary" style="font-size: 0.75rem;">
                  <i class="bi bi-info-circle me-1 text-primary"></i>
                  Jika <strong>Accept</strong>, kelompok mahasiswa otomatis terhubung ke daftar bimbingan Tugas Akhir dengan Anda sebagai Pembimbing 1.
                </div>
              </div>

              <!-- Catatan Evaluasi Dosen -->
              <div>
                <label class="form-label fw-semibold text-dark small mb-1">Catatan Evaluasi / Masukan Dosen (Opsional)</label>
                <textarea name="catatan_dosen" rows="3" :value="selectedProposal.catatan || ''" placeholder="Tuliskan catatan perbaikan rumusan masalah, metodologi, atau alasan penolakan..." class="form-control form-control-sm"></textarea>
              </div>

            </div>

            <div class="modal-footer border-top py-2 px-4 d-flex justify-content-end gap-2">
              <button type="button" @click="evalModalOpen = false" class="btn btn-outline-secondary btn-sm">Batal</button>
              <button type="submit" class="btn btn-dark btn-sm">Simpan Keputusan</button>
            </div>
          </form>
        </template>

      </div>
    </div>
  </div>

</div>
@endsection
