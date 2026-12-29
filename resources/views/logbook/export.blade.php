<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rekap Notula Bimbingan TA - {{ $tahapLabel }}</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      font-size: 13px;
      color: #111827;
      background-color: #f3f4f6;
    }
    .sheet {
      max-width: 960px;
      margin: 24px auto;
      background: #ffffff;
      border: 1px solid #e5e7eb;
      border-radius: 8px;
      padding: 36px 40px;
    }
    .table th, .table td {
      vertical-align: top;
      border-color: #d1d5db;
    }
    @media print {
      body {
        background: #ffffff;
        font-size: 11px;
      }
      .no-print {
        display: none !important;
      }
      .sheet {
        max-width: 100%;
        margin: 0;
        border: none;
        border-radius: 0;
        padding: 0;
      }
      tr {
        page-break-inside: avoid;
      }
    }
  </style>
</head>
<body>
  @php
    $members = ($tugasAkhir->anggota && $tugasAkhir->anggota->isNotEmpty())
        ? $tugasAkhir->anggota
        : ($tugasAkhir->mahasiswa ? collect([$tugasAkhir->mahasiswa]) : collect());
    $tahapOptions = \App\Models\Logbook::TAHAP_SEMINAR_OPTIONS;
  @endphp

  <!-- Toolbar Aksi (Disembunyikan saat cetak / simpan PDF) -->
  <div class="no-print bg-white border-bottom py-2.5 px-3 sticky-top">
    <div class="mx-auto d-flex flex-wrap align-items-center justify-content-between gap-2" style="max-width: 960px;">
      <a href="{{ route('logbook.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5">
        <i class="bi bi-arrow-left"></i>
        <span>Kembali</span>
      </a>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <form method="GET" action="{{ route('logbook.export') }}" class="d-flex align-items-center gap-2 m-0">
          @if (auth()->user()->isDosen())
            <input type="hidden" name="tugas_akhir_id" value="{{ $tugasAkhir->id }}">
          @endif
          <select name="tahap" onchange="this.form.submit()" class="form-select form-select-sm" style="width: auto;">
            <option value="">Semua Tahap Seminar</option>
            @foreach ($tahapOptions as $tKey => $tLabel)
              <option value="{{ $tKey }}" @selected($selectedTahap === $tKey)>{{ $tLabel }}</option>
            @endforeach
          </select>
        </form>
        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-printer"></i>
          <span>Cetak / PDF</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Lembar Dokumen Cetak -->
  <div class="sheet">
    <div class="border-bottom pb-3 mb-4 d-flex justify-content-between align-items-start gap-3">
      <div>
        <div class="text-uppercase text-secondary fw-semibold small" style="letter-spacing: 0.6px;">
          Fakultas Informatika dan Teknik Elektro &middot; Institut Teknologi Del
        </div>
        <h1 class="h4 fw-bold text-dark mt-1 mb-1">Rekapitulasi Notula Bimbingan Tugas Akhir</h1>
        <p class="text-secondary small mb-0">
          Lampiran Surat Siap Maju &mdash; Tahap: <strong class="text-dark">{{ $tahapLabel }}</strong>
        </p>
      </div>
      <div class="text-end small text-nowrap">
        @if ($tugasAkhir->kode_ta)
          <div class="fw-bold font-monospace text-dark">{{ $tugasAkhir->kode_ta }}</div>
        @endif
        <div class="text-secondary">TA {{ $tugasAkhir->tahun_ajaran }}</div>
        <div class="text-secondary">{{ $tugasAkhir->prodi }}</div>
      </div>
    </div>

    <!-- Identitas Tugas Akhir -->
    <table class="table table-sm table-bordered mb-4">
      <tbody>
        <tr>
          <th class="bg-light" style="width: 24%;">Judul Tugas Akhir</th>
          <td class="fw-semibold">{{ $tugasAkhir->judul }}</td>
        </tr>
        <tr>
          <th class="bg-light">Kelompok Mahasiswa</th>
          <td>
            @foreach ($members as $member)
              <div>
                <span class="fw-semibold">{{ $member->user->name ?? '-' }}</span>
                <span class="text-secondary">({{ $member->nim }})</span>
              </div>
            @endforeach
          </td>
        </tr>
        <tr>
          <th class="bg-light">Dosen Pembimbing 1</th>
          <td>{{ $tugasAkhir->pembimbing1?->user?->name ?? '-' }}</td>
        </tr>
        <tr>
          <th class="bg-light">Dosen Pembimbing 2</th>
          <td>{{ $tugasAkhir->pembimbing2?->user?->name ?? '-' }}</td>
        </tr>
        <tr>
          <th class="bg-light">Total Notula Disetujui</th>
          <td><strong>{{ $notulaList->count() }}</strong> sesi terverifikasi</td>
        </tr>
      </tbody>
    </table>

    <!-- Tabel Notula Bimbingan Disetujui -->
    <h2 class="h6 fw-bold text-dark mb-2">Daftar Notula Bimbingan Terverifikasi</h2>
    <table class="table table-bordered table-sm mb-4">
      <thead class="table-light">
        <tr>
          <th class="text-center" style="width: 40px;">No</th>
          <th style="width: 110px;">Tanggal</th>
          <th style="width: 180px;">Topik &amp; Tahap</th>
          <th>Notula Bimbingan &amp; Rencana</th>
          <th style="width: 210px;">Catatan &amp; Status Verifikasi</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($notulaList as $index => $item)
          <tr>
            <td class="text-center">{{ $index + 1 }}</td>
            <td class="text-nowrap">{{ $item->tanggal?->format('d M Y') ?? '-' }}</td>
            <td>
              <div class="fw-semibold">{{ $item->displayTopik() }}</div>
              @if ($item->tahapLabel())
                <div class="text-secondary small">{{ $item->tahapLabel() }}</div>
              @endif
              @if ($item->dosen?->user)
                <div class="text-secondary small">Pembimbing: {{ $item->dosen->user->name }}</div>
              @endif
            </td>
            <td>
              <div style="white-space: pre-line;">{{ $item->displayNotula() }}</div>
              @if ($item->rencana_berikutnya)
                <div class="small text-secondary mt-1"><strong>Rencana:</strong> {{ $item->rencana_berikutnya }}</div>
              @endif
            </td>
            <td>
              <span class="badge bg-success-subtle text-success border border-success-subtle mb-1">Disetujui</span>
              @if ($item->catatan_dosen)
                <div class="small">{{ $item->catatan_dosen }}</div>
              @endif
              @if ($item->verifiedBy?->user)
                <div class="small text-secondary mt-1">&mdash; {{ $item->verifiedBy->user->name }}</div>
              @endif
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5" class="text-center py-4 text-secondary">
              Belum ada notula bimbingan berstatus disetujui untuk filter tahap ini.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>

    <!-- Pengesahan -->
    <div class="row mt-5 pt-2 text-center small">
      <div class="col-6">
        <div class="text-secondary mb-5">Mengetahui,<br>Dosen Pembimbing 1</div>
        <div class="fw-semibold text-dark text-decoration-underline">
          {{ $tugasAkhir->pembimbing1?->user?->name ?? '___________________________' }}
        </div>
      </div>
      <div class="col-6">
        <div class="text-secondary mb-5">Dicetak pada {{ now()->format('d M Y') }}<br>Dosen Pembimbing 2</div>
        <div class="fw-semibold text-dark text-decoration-underline">
          {{ $tugasAkhir->pembimbing2?->user?->name ?? '___________________________' }}
        </div>
      </div>
    </div>
  </div>
</body>
</html>
