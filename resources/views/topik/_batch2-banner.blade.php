{{-- Banner status Batch 2 untuk mahasiswa TA (di-include dari topik/index-mahasiswa) --}}
@php
    $batch2User = auth()->user();
    $batch2Gagal = $batch2User?->tugasAkhirGagal();
    $batch2Aktif = $batch2User?->tugasAkhir();
    $batch2ProposalDitolak = $proposalBatch2Ditolak ?? null;
@endphp

@if ((($batch2Gagal || $batch2ProposalDitolak) && ! $batch2Aktif) && ($kesempatanPengajuanTersedia ?? true))
  <div class="alert alert-warning small d-flex flex-column gap-1 mb-3" role="alert">
    <div class="fw-semibold">
      <i class="bi bi-arrow-repeat"></i> Batch 2: Anda mengulang dari pilih topik
    </div>
    <div>
      @if ($batch2Gagal)
        TA Batch 1 ("{{ $batch2Gagal->judul }}") ditolak formal pada
        {{ $batch2Gagal->batch_restart_at?->format('d M Y') ?? '-' }}.
      @else
        Proposal Topik "{{ $batch2ProposalDitolak->judul_proposal }}" ditolak dosen pemilik topik.
      @endif
      Pilih topik, ajukan Proposal Topik, lalu tunggu review dosen pembimbing.
      Riwayat Batch 1 tetap tersimpan.
    </div>
    @if ($batch2Gagal?->batch_restart_catatan || $batch2ProposalDitolak?->catatan_review)
      <div class="text-secondary">
        Catatan review: {{ $batch2Gagal?->batch_restart_catatan ?? $batch2ProposalDitolak?->catatan_review }}
      </div>
    @endif
  </div>
@elseif (! ($kesempatanPengajuanTersedia ?? true))
  <div class="alert alert-secondary small mb-3" role="alert">
    Batch 2 sudah digunakan. Hubungi Koordinator TA untuk tindak lanjut.
  </div>
@elseif ($batch2Aktif && (int) $batch2Aktif->attempt > 1)
  <div class="alert alert-info small mb-3" role="alert">
    <i class="bi bi-flag"></i>
    Batch pengajuan: <strong>Batch {{ $batch2Aktif->attempt }}</strong> (attempt {{ $batch2Aktif->attempt }}).
  </div>
@endif
