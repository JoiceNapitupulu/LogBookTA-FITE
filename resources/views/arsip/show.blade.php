@extends('layouts.notion')

@section('title', 'Detail Arsip Tugas Akhir')
@section('breadcrumb', 'Pustaka Arsip TA / Detail')

@section('content')
<div class="d-flex flex-column gap-3">

  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 pb-3 border-bottom">
    <div class="min-w-0">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $arsip->prodi }}</span>
        <span class="badge bg-light text-dark border">Lulus {{ $arsip->tahun_lulus }}</span>
        @if ($arsip->perpustakaan_clear_at)
          <span class="badge bg-success-subtle text-success border border-success-subtle">
            <i class="bi bi-patch-check me-1"></i>Clear &amp; Final Perpustakaan
          </span>
        @endif
      </div>
      <h1 class="h4 fw-bold text-dark mb-0 lh-sm">{{ $arsip->judul }}</h1>
    </div>

    <div class="d-flex align-items-center gap-2 flex-shrink-0">
      <a href="{{ route('arsip.index') }}"
         class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5"
         style="height: 34px;">
        <i class="bi bi-arrow-left"></i>
        <span>Kembali</span>
      </a>
      <a href="{{ route('arsip.download', $arsip) }}"
         class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5"
         style="height: 34px;">
        <i class="bi bi-download"></i>
        <span>Unduh PDF</span>
      </a>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-12 col-lg-8">
      <div class="card shadow-sm border-light-subtle h-100">
        <div class="card-header bg-white border-bottom py-2.5 px-3 px-md-4">
          <h2 class="h6 fw-bold text-dark mb-0">Abstrak</h2>
        </div>
        <div class="card-body p-3 p-md-4">
          <p class="text-dark mb-4" style="font-size: 0.9rem; line-height: 1.7; white-space: pre-line;">{{ $arsip->abstrak }}</p>

          <div class="pt-3 border-top">
            <div class="small fw-semibold text-secondary mb-2">Kata Kunci</div>
            <div class="d-flex flex-wrap gap-1.5">
              @foreach (array_filter(array_map('trim', explode(',', (string) $arsip->kata_kunci))) as $kw)
                <span class="badge bg-light text-secondary border px-2.5 py-1.5 fw-normal">{{ $kw }}</span>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-4">
      <div class="card shadow-sm border-light-subtle h-100">
        <div class="card-header bg-white border-bottom py-2.5 px-3 px-md-4">
          <h2 class="h6 fw-bold text-dark mb-0">Informasi Naskah</h2>
        </div>
        <div class="card-body p-3 p-md-4 d-flex flex-column gap-3" style="font-size: 0.85rem;">
          <div>
            <div class="small text-secondary mb-0.5">Penulis</div>
            <div class="fw-semibold text-dark">{{ $arsip->penulis }}</div>
            <div class="small text-secondary">{{ $arsip->nim }}</div>
          </div>

          <div>
            <div class="small text-secondary mb-0.5">Program Studi</div>
            <div class="fw-medium text-dark">{{ $arsip->prodi }}</div>
          </div>

          <div>
            <div class="small text-secondary mb-0.5">Tahun Lulus</div>
            <div class="fw-medium text-dark">{{ $arsip->tahun_lulus }}</div>
          </div>

          <div>
            <div class="small text-secondary mb-0.5">Dosen Pembimbing</div>
            <div class="fw-medium text-dark">{{ $arsip->nama_dospem_1 }}</div>
            @if ($arsip->nama_dospem_2)
              <div class="text-secondary small mt-0.5">{{ $arsip->nama_dospem_2 }}</div>
            @endif
          </div>

          @if ($arsip->perpustakaan_clear_at)
            <div class="pt-2 border-top">
              <div class="small text-secondary mb-0.5">Verifikasi Perpustakaan</div>
              <div class="fw-medium text-success">Clear &amp; Final ({{ $arsip->perpustakaan_clear_at->format('d M Y, H:i') }})</div>
              @if ($arsip->tugasAkhir?->perpustakaanVerifiedBy)
                <div class="small text-secondary mt-0.5">Oleh: {{ $arsip->tugasAkhir->perpustakaanVerifiedBy->name }}</div>
              @endif
              @if ($arsip->tugasAkhir?->catatan_perpustakaan)
                <div class="small text-secondary mt-1">{{ $arsip->tugasAkhir->catatan_perpustakaan }}</div>
              @endif
            </div>
          @endif

          <div class="pt-2 border-top">
            <div class="small text-secondary mb-0.5">Diarsipkan Oleh</div>
            <div class="fw-medium text-dark">{{ $arsip->uploadedBy?->name ?? 'Teaching Assistant' }}</div>
            <div class="small text-secondary">{{ $arsip->created_at?->format('d M Y, H:i') }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>

</div>
@endsection
