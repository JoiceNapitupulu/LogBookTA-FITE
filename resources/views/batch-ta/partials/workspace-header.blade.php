@php
  $badge = $batchTa->statusBadge;
  $activePage = $activePage ?? 'ringkasan';
  $heading = $heading ?? $batchTa->nama;
  $subtitle = $subtitle ?? ($batchTa->deskripsi ?: 'Ruang pelaksanaan Tugas Akhir terstruktur FITE Institut Teknologi Del.');
@endphp

<div class="card shadow-sm border-light-subtle bg-white">
  <div class="card-body p-3 p-md-4">
    <!-- Baris Atas: Identitas Ruang & Tombol Aksi Utama Kanan Atas -->
    <div class="d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-3">
      <div class="flex-grow-1" style="min-width: 0;">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
          @if ($activePage !== 'ringkasan')
            <span class="badge bg-light text-dark border fw-semibold">{{ $batchTa->nama }}</span>
          @endif
          <span class="badge bg-light text-dark border fw-semibold">Tahun Ajaran {{ $batchTa->tahun_ajaran }}</span>
          <span class="badge {{ $badge['class'] }} d-inline-flex align-items-center gap-1">
            <i class="bi {{ $badge['icon'] }}"></i>
            <span>{{ $badge['label'] }}</span>
          </span>
          @isset($extraBadges)
            {{ $extraBadges }}
          @endisset
        </div>

        <h1 class="h4 fw-bold text-dark mb-1">{{ $heading }}</h1>
        <p class="text-secondary small mb-0">{!! $subtitle !!}</p>
        @isset($metaLine)
          <div class="text-secondary small mt-2">{!! $metaLine !!}</div>
        @endisset
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
        <a href="{{ route('koordinator.batch-ta.index') }}"
           class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-arrow-left"></i>
          <span>Daftar TA</span>
        </a>
        <a href="{{ route('koordinator.batch-ta.edit', $batchTa) }}"
           class="btn {{ $activePage === 'edit' ? 'btn-dark' : 'btn-outline-dark' }} btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-pencil"></i>
          <span>Edit</span>
        </a>
      </div>
    </div>

    <!-- Baris Bawah: Navigasi Konsisten Sub-Halaman Ruang TA & Slot Aksi Kontekstual -->
    <div class="border-top pt-3 mt-3 d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-2">
      <div class="d-inline-flex flex-wrap flex-md-nowrap align-items-center gap-1 bg-light p-1 rounded border flex-shrink-0">
        <a href="{{ route('koordinator.batch-ta.show', $batchTa) }}"
           class="btn btn-sm text-nowrap {{ $activePage === 'ringkasan' ? 'btn-dark' : 'btn-light text-secondary border-0' }} d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-grid-1x2"></i>
          <span>Ringkasan Ruang</span>
        </a>

        <a href="{{ route('koordinator.batch-ta.topik.index', $batchTa) }}"
           class="btn btn-sm text-nowrap {{ $activePage === 'topik' ? 'btn-dark' : 'btn-light text-secondary border-0' }} d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-lightbulb"></i>
          <span>Kelola Topik &amp; Dospem</span>
        </a>

        <a href="{{ route('koordinator.batch-ta.monitoring.index', $batchTa) }}"
           class="btn btn-sm text-nowrap {{ $activePage === 'monitoring' ? 'btn-dark' : 'btn-light text-secondary border-0' }} d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-diagram-3"></i>
          <span>Monitoring Kelompok TA</span>
        </a>
      </div>

      @isset($contextActions)
        <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
          {{ $contextActions }}
        </div>
      @endisset
    </div>
  </div>
</div>
