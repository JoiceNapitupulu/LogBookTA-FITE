{{-- Banner status Batch 2 untuk mahasiswa TA (di-include dari topik/index-mahasiswa) --}}
@php
    $batch2User = auth()->user();
    $batch2Gagal = $batch2User?->tugasAkhirGagal();
    $batch2Aktif = $batch2User?->tugasAkhir();
@endphp

@if ($batch2Gagal && ! $batch2Aktif)
  <div class="alert alert-warning small d-flex flex-column gap-1 mb-3" role="alert">
    <div class="fw-semibold">
      <i class="bi bi-arrow-repeat"></i> Batch 2: Anda mengulang dari pilih topik
    </div>
    <div>
      TA Batch 1 ("{{ $batch2Gagal->judul }}") ditolak formal pada
      {{ $batch2Gagal->batch_restart_at?->format('d M Y') ?? '-' }}.
      Pilih topik, ajukan Proposal Topik, lalu tunggu review dosen pembimbing.
      Riwayat Batch 1 tetap tersimpan.
    </div>
    @if ($batch2Gagal->batch_restart_catatan)
      <div class="text-secondary">
        Catatan Koordinator: {{ $batch2Gagal->batch_restart_catatan }}
      </div>
    @endif
  </div>
@elseif ($batch2Aktif && (int) $batch2Aktif->attempt > 1)
  <div class="alert alert-info small mb-3" role="alert">
    <i class="bi bi-flag"></i>
    Batch pengajuan: <strong>Batch {{ $batch2Aktif->attempt }}</strong> (attempt {{ $batch2Aktif->attempt }}).
  </div>
@endif