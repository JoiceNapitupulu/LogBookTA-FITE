@extends('layouts.app')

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
    $pendingPembimbingInvitations = $pendingPembimbingInvitations ?? collect();
    $pendingKoordinatorInvitations = $pendingKoordinatorInvitations ?? collect();
  @endphp

  @if ($pendingPembimbingInvitations->isNotEmpty())
    <div class="card shadow-sm border-primary-subtle bg-white">
      <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold text-dark mb-0">Usulan Pembimbing 2 ({{ $pendingPembimbingInvitations->count() }})</h2>
        <p class="text-secondary small mb-0">Konfirmasi kesediaan atas usulan dari Pembimbing 1 sebelum ditetapkan Koordinator TA.</p>
      </div>
      <div class="list-group list-group-flush">
        @foreach ($pendingPembimbingInvitations as $inv)
          <div class="list-group-item px-3 py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="small">
              <p class="fw-semibold text-dark mb-0.5">{{ $inv->tugasAkhir->judul ?? '-' }}</p>
              <span class="text-secondary">Diusulkan oleh <strong class="text-dark">{{ $inv->invitedBy?->user?->name ?? '-' }}</strong></span>
              @if ($inv->catatan)
                <span class="d-block text-secondary fst-italic mt-0.5">"{{ $inv->catatan }}"</span>
              @endif
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
              <form method="POST" action="{{ route('pembimbing-invitations.respond', $inv) }}" class="m-0">
                @csrf
                @method('PATCH')
                <input type="hidden" name="keputusan" value="diterima">
                <button type="submit" class="btn btn-dark btn-sm">Bersedia</button>
              </form>
              <form method="POST" action="{{ route('pembimbing-invitations.respond', $inv) }}" class="m-0">
                @csrf
                @method('PATCH')
                <input type="hidden" name="keputusan" value="ditolak">
                <button type="submit" class="btn btn-outline-danger btn-sm">Tolak</button>
              </form>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  @endif

  @if ($pendingKoordinatorInvitations->isNotEmpty())
    <div class="card shadow-sm border-warning-subtle bg-white">
      <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold text-dark mb-0">Penetapan Usulan Pembimbing 2 ({{ $pendingKoordinatorInvitations->count() }})</h2>
        <p class="text-secondary small mb-0">Calon Pembimbing 2 telah menyatakan bersedia. Tetapkan atau tolak usulan dari Pembimbing 1.</p>
      </div>
      <div class="list-group list-group-flush">
        @foreach ($pendingKoordinatorInvitations as $inv)
          <div class="list-group-item px-3 py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="small">
              <p class="fw-semibold text-dark mb-0.5">{{ $inv->tugasAkhir->judul ?? '-' }}</p>
              <span class="text-secondary">
                Diusulkan oleh <strong class="text-dark">{{ $inv->invitedBy?->user?->name ?? '-' }}</strong>
                &rarr; Calon Pembimbing 2: <strong class="text-dark">{{ $inv->invitedDosen?->user?->name ?? '-' }}</strong>
                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle ms-1">Bersedia</span>
              </span>
              @if ($inv->catatan)
                <span class="d-block text-secondary fst-italic mt-0.5">"{{ $inv->catatan }}"</span>
              @endif
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
              <form method="POST" action="{{ route('koordinator.pembimbing-invitations.decide', $inv) }}" class="m-0">
                @csrf
                @method('PATCH')
                <input type="hidden" name="keputusan" value="diterima">
                <button type="submit" class="btn btn-dark btn-sm">Tetapkan</button>
              </form>
              <form method="POST" action="{{ route('koordinator.pembimbing-invitations.decide', $inv) }}" class="m-0">
                @csrf
                @method('PATCH')
                <input type="hidden" name="keputusan" value="ditolak">
                <button type="submit" class="btn btn-outline-danger btn-sm">Tolak</button>
              </form>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  @endif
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
                  'ringkasan' => $proposal->ringkasan ?? '',
                  'file_proposal_url' => $proposal->file_proposal ? asset('storage/' . $proposal->file_proposal) : null,
                  'file_proposal_name' => $proposal->file_proposal ? basename($proposal->file_proposal) : null,
                  'link_ecourse' => $proposal->link_ecourse ?: null,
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
                <span class="fw-semibold text-dark d-block">{{ $proposal->isTopikMandiri() ? 'Topik Mandiri (Usulan Mahasiswa)' : Str::limit($proposal->topik->judul_topik ?? '-', 65) }}</span>
                <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                  @if ($proposal->isTopikMandiri())
                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.68rem;">Mandiri</span>
                  @endif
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

  <!-- MODAL: EVALUASI / KEPUTUSAN PROPOSAL (CLEAN MINIMALIST) -->
  <div x-show="evalModalOpen" x-cloak class="modal-backdrop-custom">
    <div class="modal-dialog modal-dialog-centered w-100 mx-3" style="max-width: 500px;" @click.away="evalModalOpen = false">
      <div class="modal-content bg-white" style="max-height: calc(100vh - 2rem); display: flex; flex-direction: column;">

        <div class="modal-header d-flex align-items-start justify-content-between gap-3 flex-shrink-0">
          <div>
            <h5 class="modal-title fs-6 fw-bold text-dark mb-1">Review Proposal Topik</h5>
            <p class="text-secondary small mb-0">Identitas pengaju dirahasiakan hingga proposal diterima.</p>
          </div>
          <button type="button" class="btn-close mt-0.5" @click="evalModalOpen = false" aria-label="Tutup"></button>
        </div>

        <template x-if="selectedProposal">
          <form :action="'/proposal/' + selectedProposal.id + '/keputusan'"
                method="POST"
                x-data="{ decision: 'diterima' }"
                style="display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; overflow: hidden;">
            @csrf
            @method('PATCH')

            <div class="modal-body d-flex flex-column gap-3" style="flex: 1 1 auto; min-height: 0; overflow-y: auto;">
              <div>
                <label class="form-label">Pengaju</label>
                <div class="px-3 py-2 rounded-2 border small text-dark fw-medium"
                     style="background-color: #f9fafb; border-color: #e5e7eb !important;"
                     x-text="'Kelompok Anonim · ' + (selectedProposal.jumlah_anggota || 1) + ' Mahasiswa'"></div>
              </div>

              <div>
                <label class="form-label">Topik Penelitian</label>
                <div class="px-3 py-2 rounded-2 border small text-secondary"
                     style="background-color: #f9fafb; border-color: #e5e7eb !important;"
                     x-text="selectedProposal.topik_judul"></div>
              </div>

              <div>
                <label class="form-label">Judul Proposal</label>
                <div class="px-3 py-2 rounded-2 border small text-dark fw-semibold"
                     style="background-color: #f9fafb; border-color: #e5e7eb !important;"
                     x-text="selectedProposal.judul_proposal"></div>
              </div>

              <div x-show="selectedProposal.ringkasan">
                <label class="form-label">Ringkasan</label>
                <div class="px-3 py-2 rounded-2 border small text-secondary"
                     style="background-color: #f9fafb; border-color: #e5e7eb !important; white-space: pre-line;"
                     x-text="selectedProposal.ringkasan"></div>
              </div>

              <div>
                <label class="form-label">Dokumen Proposal Topik</label>
                <div class="px-3 py-2.5 rounded-2 border d-flex flex-wrap align-items-center gap-2"
                     style="background-color: #f9fafb; border-color: #e5e7eb !important;">
                  <template x-if="selectedProposal.file_proposal_url">
                    <a :href="selectedProposal.file_proposal_url"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5">
                      <i class="bi bi-file-earmark-pdf text-danger"></i>
                      <span x-text="selectedProposal.file_proposal_name || 'Lihat / Unduh Dokumen'"></span>
                    </a>
                  </template>
                  <template x-if="selectedProposal.link_ecourse">
                    <a :href="selectedProposal.link_ecourse"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1.5">
                      <i class="bi bi-box-arrow-up-right"></i>
                      <span>Tautan</span>
                    </a>
                  </template>
                  <template x-if="!selectedProposal.file_proposal_url && !selectedProposal.link_ecourse">
                    <span class="text-secondary small fst-italic">Dokumen proposal belum tersedia.</span>
                  </template>
                </div>
              </div>

              <div>
                <label class="form-label">Keputusan <span class="text-danger">*</span></label>
                <div class="row g-2">
                  <div class="col-6">
                    <label class="decision-option d-flex align-items-center gap-2 w-100 mb-0"
                           :class="{ 'is-accept': decision === 'diterima' }">
                      <input type="radio" name="keputusan" value="diterima" x-model="decision" class="form-check-input mt-0">
                      <div>
                        <span class="d-block fw-semibold text-dark small">Terima</span>
                        <span class="d-block text-secondary" style="font-size: 0.72rem;">Tetapkan sebagai bimbingan</span>
                      </div>
                    </label>
                  </div>
                  <div class="col-6">
                    <label class="decision-option d-flex align-items-center gap-2 w-100 mb-0"
                           :class="{ 'is-reject': decision === 'ditolak' }">
                      <input type="radio" name="keputusan" value="ditolak" x-model="decision" class="form-check-input mt-0">
                      <div>
                        <span class="d-block fw-semibold text-dark small">Tolak</span>
                        <span class="d-block text-secondary" style="font-size: 0.72rem;">Mahasiswa pilih topik lain</span>
                      </div>
                    </label>
                  </div>
                </div>
              </div>

              <div>
                <label class="form-label">Catatan Evaluasi <span class="text-secondary fw-normal">(Opsional)</span></label>
                <textarea name="catatan_dosen"
                          rows="3"
                          :value="selectedProposal.catatan || ''"
                          placeholder="Tambahkan masukan singkat atau alasan keputusan..."
                          class="form-control"></textarea>
              </div>
            </div>

            <div class="modal-footer d-flex justify-content-end gap-2 flex-shrink-0">
              <button type="button" @click="evalModalOpen = false" class="btn btn-outline-secondary btn-sm">Batal</button>
              <button type="submit" class="btn btn-dark btn-sm">Simpan</button>
            </div>
          </form>
        </template>

      </div>
    </div>
  </div>

</div>
@endsection
