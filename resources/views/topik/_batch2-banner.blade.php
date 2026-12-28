{{-- Banner status Carry-Over / Batch 2 untuk mahasiswa TA (di-include dari topik/index-mahasiswa) --}}
@php
    $batch2User = auth()->user();
    $batch2Gagal = $batch2User?->tugasAkhirGagal();
    $batch2Aktif = $batch2User?->tugasAkhir();
@endphp

@if (($batch2Gagal && ! $batch2Aktif) && ($kesempatanPengajuanTersedia ?? true))
  <div class="alert alert-warning small d-flex flex-column gap-1 mb-0" role="alert">
    <div class="fw-semibold">
      <i class="bi bi-arrow-repeat"></i>
      @if ($batch2Gagal->isMengulang())
        Carry-Over Lintas Tahun Ajaran: Anda mengulang dari pengajuan topik
      @else
        Batch 2: Anda mengulang dari pilih topik
      @endif
    </div>
    <div>
      TA sebelumnya
      @if ($batch2Gagal->kode_ta)
        (<strong>{{ $batch2Gagal->kode_ta }}</strong>)
      @endif
      "{{ $batch2Gagal->judul }}"
      ditandai {{ $batch2Gagal->isMengulang() ? 'mengulang' : 'ditolak formal' }} pada
      {{ $batch2Gagal->batch_restart_at?->format('d M Y') ?? '-' }}.
      Seluruh riwayat sebelumnya tetap tersimpan.
    </div>
    @if ($batch2Gagal->batch_restart_catatan)
      <div class="text-secondary">
        Catatan Koordinator: {{ $batch2Gagal->batch_restart_catatan }}
      </div>
    @endif
  </div>
@elseif ($batch2Aktif && $batch2Aktif->previous_tugas_akhir_id)
  <div class="alert alert-info small mb-0" role="alert">
    <i class="bi bi-link-45deg"></i>
    TA aktif <strong>{{ $batch2Aktif->kode_ta ?? '-' }}</strong> merupakan lanjutan (Carry-Over) dari riwayat periode sebelumnya.
  </div>
@elseif ($batch2Aktif && (int) $batch2Aktif->attempt > 1)
  <div class="alert alert-info small mb-0" role="alert">
    <i class="bi bi-flag"></i>
    Batch pengajuan: <strong>Batch {{ $batch2Aktif->attempt }}</strong> (attempt {{ $batch2Aktif->attempt }}).
  </div>
@endif
