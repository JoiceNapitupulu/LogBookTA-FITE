@extends('layouts.notion')

@section('title', $stage['full_title'] . ' - Pre-TA')
@section('breadcrumb', 'Kelola TA / ' . $stage['title'])

@section('content')
@php
  $latestUjian = $stage['latest_ujian'];
  $badgeClass = match ($stage['status']) {
      'selesai' => 'bg-success text-white',
      'proses' => 'bg-primary-subtle text-primary border border-primary-subtle',
      default => 'bg-light text-secondary border',
  };
  $badgeIcon = match ($stage['status']) {
      'selesai' => 'bi-check-circle-fill',
      'proses' => 'bi-clock-history',
      default => 'bi-circle',
  };
@endphp

<div class="d-flex flex-column gap-4">

  {{-- Internal Navbar Kelola TA | Progres TA --}}
  <div class="card shadow-sm border-light-subtle">
    <div class="card-body py-2.5 px-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
      <ul class="nav nav-pills gap-1.5">
        <li class="nav-item">
          <a href="{{ route('dashboard', ['tab' => 'kelola']) }}"
             class="nav-link btn-sm py-1.5 px-3 d-inline-flex align-items-center gap-2 fw-semibold active bg-dark text-white">
            <i class="bi bi-grid-1x2"></i>
            <span>Kelola TA</span>
          </a>
        </li>
        <li class="nav-item">
          <a href="{{ route('dashboard', ['tab' => 'progres']) }}"
             class="nav-link btn-sm py-1.5 px-3 d-inline-flex align-items-center gap-2 fw-semibold text-secondary bg-light">
            <i class="bi bi-list-check"></i>
            <span>Progres TA</span>
          </a>
        </li>
      </ul>

      <div class="d-flex flex-wrap align-items-center gap-1.5">
        @foreach ($formalStages as $item)
          <a href="{{ $item['url'] }}"
             class="btn btn-sm {{ $item['slug'] === $stage['slug'] ? 'btn-dark' : 'btn-outline-secondary' }}">
            {{ $item['title'] }}
          </a>
        @endforeach
      </div>
    </div>
  </div>

  {{-- Header Detail Tahap --}}
  <div class="card shadow-sm border-light-subtle">
    <div class="card-body p-3 p-md-4">
      <div class="d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-3">
        <div>
          <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="badge bg-light text-dark border">Tahap Formal {{ $stage['order'] }} dari 4</span>
            <span class="badge {{ $badgeClass }} d-inline-flex align-items-center gap-1">
              <i class="bi {{ $badgeIcon }}"></i>
              <span>Status: {{ $stage['status_label'] }}</span>
            </span>
            @if ($tugasAkhir->batchTa)
              <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                {{ $tugasAkhir->batchTa->nama }}
              </span>
            @endif
          </div>
          <h1 class="h4 fw-bold text-dark mb-1">{{ $stage['full_title'] }}</h1>
          <p class="text-secondary small mb-3">{{ $stage['description'] }}</p>

          <div class="p-3 rounded bg-light border small">
            <div class="fw-semibold text-dark mb-1">{{ $tugasAkhir->judul }}</div>
            <div class="d-flex flex-wrap gap-3 text-secondary">
              <span>Pembimbing 1: <strong class="text-dark">{{ $tugasAkhir->pembimbing1->user->name ?? '-' }}</strong></span>
              <span>Pembimbing 2: <strong class="text-dark">{{ $tugasAkhir->pembimbing2->user->name ?? '-' }}</strong></span>
            </div>
          </div>
        </div>

        <a href="{{ route('dashboard', ['tab' => 'kelola']) }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5 shrink-0">
          <i class="bi bi-arrow-left"></i>
          <span>Kembali ke Kelola TA</span>
        </a>
      </div>
    </div>
  </div>

  {{-- Detail Pelaksanaan & Aksi Lanjutan --}}
  <div class="row g-4">
    <div class="col-12 col-lg-8">
      <div class="card shadow-sm border-light-subtle h-100">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
          <div>
            <h2 class="h6 fw-bold text-dark mb-0">Status Pendaftaran &amp; Berkas {{ $stage['doc_label'] }}</h2>
            <p class="text-secondary small mb-0">
              @if ($stage['slug'] === 'sempro')
                Berkas pada tahap ini adalah <strong>Proposal Formal</strong> untuk Seminar Proposal (terpisah dari Proposal Topik).
              @else
                Informasi pengajuan, verifikasi dokumen, persetujuan pembimbing, dan jadwal pelaksanaan.
              @endif
            </p>
          </div>
          <span class="badge bg-light text-dark border">{{ $stage['ujian_count'] }} Pengajuan</span>
        </div>

        <div class="card-body p-3 p-md-4">
          @if ($latestUjian)
            <div class="row g-3 mb-4">
              <div class="col-12 col-sm-4">
                <div class="p-3 rounded border bg-light h-100">
                  <span class="d-block text-secondary small mb-1">Verifikasi Berkas</span>
                  <strong class="text-dark text-capitalize">
                    {{ str_replace('_', ' ', (string) ($latestUjian->status_dokumen ?? 'menunggu_verifikasi')) }}
                  </strong>
                </div>
              </div>
              <div class="col-12 col-sm-4">
                <div class="p-3 rounded border bg-light h-100">
                  <span class="d-block text-secondary small mb-1">Izin Pembimbing</span>
                  <strong class="text-dark text-capitalize">
                    {{ str_replace('_', ' ', (string) ($latestUjian->status_persetujuan_pembimbing ?? 'menunggu_verifikasi')) }}
                  </strong>
                </div>
              </div>
              <div class="col-12 col-sm-4">
                <div class="p-3 rounded border bg-light h-100">
                  <span class="d-block text-secondary small mb-1">Status Pelaksanaan</span>
                  <strong class="text-dark text-capitalize">
                    {{ str_replace('_', ' ', (string) ($latestUjian->status_ujian ?? 'diajukan')) }}
                  </strong>
                </div>
              </div>
            </div>

            <div class="border rounded p-3 mb-4 small">
              <div class="row g-2">
                <div class="col-12 col-sm-6">
                  <span class="text-secondary d-block">Tanggal &amp; Waktu</span>
                  <strong class="text-dark">
                    @if ($latestUjian->tanggal_ujian)
                      {{ $latestUjian->tanggal_ujian->format('d M Y') }}
                      @if ($latestUjian->jam_mulai)
                        · {{ $latestUjian->jam_mulai }}{{ $latestUjian->jam_selesai ? ' - ' . $latestUjian->jam_selesai : '' }}
                      @endif
                    @else
                      Menunggu penetapan jadwal
                    @endif
                  </strong>
                </div>
                <div class="col-12 col-sm-6">
                  <span class="text-secondary d-block">Ruangan / Tautan</span>
                  <strong class="text-dark">
                    {{ $latestUjian->ruangan ?: ($latestUjian->link_zoom ?: 'Belum dialokasikan BAAK') }}
                  </strong>
                </div>
                <div class="col-12 col-sm-6">
                  <span class="text-secondary d-block">Penguji 1</span>
                  <strong class="text-dark">{{ $latestUjian->penguji1->user->name ?? '-' }}</strong>
                </div>
                <div class="col-12 col-sm-6">
                  <span class="text-secondary d-block">Penguji 2</span>
                  <strong class="text-dark">{{ $latestUjian->penguji2->user->name ?? '-' }}</strong>
                </div>
              </div>
              @if ($latestUjian->catatan_verifikasi_ta)
                <div class="mt-3 pt-2 border-top text-secondary">
                  <strong class="text-dark">Catatan Verifikasi:</strong> {{ $latestUjian->catatan_verifikasi_ta }}
                </div>
              @endif
            </div>
          @else
            <div class="alert alert-light border d-flex align-items-start gap-3 mb-4" role="status">
              <i class="bi bi-info-circle text-primary fs-5 mt-0.5"></i>
              <div class="small">
                <strong class="d-block text-dark mb-1">Belum ada pengajuan {{ $stage['full_title'] }}</strong>
                <span class="text-secondary">
                  Silakan ajukan pendaftaran dan unggah berkas {{ $stage['doc_label'] }} melalui halaman Manajemen Seminar TA.
                </span>
              </div>
            </div>
          @endif

          <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('ujian.index', in_array($stage['slug'], ['sempro', 'ta-1', 'semhas'], true) ? ['jenis_ujian' => $stage['jenis_ujian']] : []) }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
              <i class="bi bi-mortarboard"></i>
              <span>
                @if ($stage['slug'] === 'sempro')
                  Unggah Proposal Formal Sempro
                @elseif ($stage['slug'] === 'ta-1')
                  Unggah Laporan TA 1
                @elseif ($stage['slug'] === 'semhas')
                  Unggah Naskah Semhas
                @else
                  Kelola Pendaftaran & Berkas Seminar
                @endif
              </span>
            </a>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-4">
      <div class="card shadow-sm border-light-subtle h-100">
        <div class="card-header bg-white py-3">
          <h2 class="h6 fw-bold text-dark mb-0">Modul Pendukung Terkait</h2>
        </div>
        <div class="card-body p-3 d-flex flex-column gap-3">
          <div>
            <span class="small fw-semibold text-secondary d-block mb-2">Logbook Bab Terkait</span>
            <div class="d-flex flex-wrap gap-2">
              @foreach ($stage['related_babs'] as $bab)
                <a href="{{ route('logbook.index', ['bab' => $bab]) }}" class="btn btn-outline-dark btn-sm">
                  <i class="bi bi-journal-text me-1"></i>{{ $bab }}
                </a>
              @endforeach
            </div>
          </div>

          <div class="pt-3 border-top d-flex flex-column gap-2">
            <a href="{{ route('logbook.index') }}" class="btn btn-light border btn-sm d-inline-flex align-items-center justify-content-between">
              <span>Buka Semua Logbook</span>
              <i class="bi bi-arrow-right"></i>
            </a>
            <a href="{{ route('bimbingan.index') }}" class="btn btn-light border btn-sm d-inline-flex align-items-center justify-content-between">
              <span>Ajukan Janji Bimbingan</span>
              <i class="bi bi-arrow-right"></i>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>

</div>
@endsection
