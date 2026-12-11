@extends('layouts.notion')

@section('title', $batchTa->nama)
@section('breadcrumb', 'Daftar TA / ' . $batchTa->nama)

@section('content')
@php
  $badge = $batchTa->statusBadge;
@endphp
<div class="d-flex flex-column gap-4">

  <!-- Header Ruang eCourse TA -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-body p-3 p-md-4">
      <div class="d-flex flex-column flex-lg-row align-items-lg-start justify-content-between gap-3">
        <div>
          <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="badge bg-light text-dark border fw-semibold">Tahun Ajaran {{ $batchTa->tahun_ajaran }}</span>
            <span class="badge {{ $badge['class'] }} d-inline-flex align-items-center gap-1">
              <i class="bi {{ $badge['icon'] }}"></i>
              <span>{{ $badge['label'] }}</span>
            </span>
            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
              {{ $enrolledCount ?? 0 }} Enrolled
            </span>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
              {{ $tugasAkhirList->count() }} Kelompok TA
            </span>
            <span class="badge bg-light text-secondary border">
              {{ $topikList->count() }} Topik Terdaftar
            </span>
          </div>

          <h1 class="h4 fw-bold text-dark mb-1">{{ $batchTa->nama }}</h1>
          <p class="text-secondary small mb-2">
            {{ $batchTa->deskripsi ?: 'Ruang pelaksanaan Tugas Akhir terstruktur FITE Institut Teknologi Del.' }}
          </p>
          <div class="text-secondary small">
            Pengelola: <strong class="text-dark">{{ $batchTa->creator->name ?? 'Koordinator TA' }}</strong>
            <span class="mx-1">·</span>
            Diperbarui: <span class="text-dark">{{ $batchTa->updated_at?->format('d M Y, H:i') }}</span>
          </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2 shrink-0">
          <a href="{{ route('koordinator.batch-ta.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
            <i class="bi bi-arrow-left"></i>
            <span>Daftar TA</span>
          </a>
          <a href="{{ route('koordinator.batch-ta.topik.index', $batchTa) }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-lightbulb"></i>
            <span>Kelola Topik &amp; Dospem</span>
          </a>
          <a href="{{ route('koordinator.batch-ta.monitoring.index', $batchTa) }}" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-diagram-3"></i>
            <span>Monitoring Kelompok TA</span>
          </a>
          <a href="{{ route('koordinator.batch-ta.edit', $batchTa) }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1">
            <i class="bi bi-pencil"></i>
            <span>Edit</span>
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Kartu Enrollment Key (Penentu Akses Mahasiswa) -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-body p-3 p-md-4 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1">
          <h2 class="h6 fw-bold text-dark mb-0">Enrollment Key Pendaftaran</h2>
          @if ($batchTa->isBuka())
            <span class="badge bg-success-subtle text-success border border-success-subtle">Pendaftaran Aktif</span>
          @else
            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Arsip / Ditutup</span>
          @endif
        </div>
        <p class="text-secondary small mb-0">
          @if ($batchTa->isBuka())
            Ruang ini sedang dibuka. Mahasiswa TA dapat bergabung ke periode {{ $batchTa->tahun_ajaran }} menggunakan kunci akses berikut.
          @else
            Enrollment key kosong sehingga mahasiswa baru tidak dapat mendaftar ke ruang ini (mode arsip / periode lalu).
          @endif
        </p>
      </div>

      @if ($batchTa->isBuka())
        <div class="d-flex flex-wrap align-items-center gap-2 shrink-0">
          <div class="px-3 py-1.5 rounded bg-light border">
            <code id="detail-enroll-key" class="fw-bold text-dark fs-6">{{ $batchTa->enroll_key }}</code>
          </div>

          <button
            type="button"
            class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5 js-copy-key"
            data-copy-key="{{ $batchTa->enroll_key }}">
            <i class="bi bi-clipboard"></i>
            <span class="js-copy-label">Salin Key</span>
          </button>

          <form method="POST"
                action="{{ route('koordinator.batch-ta.regenerate-key', $batchTa) }}"
                class="m-0"
                onsubmit="return confirm('Buat enrollment key baru? Key lama tidak akan berlaku lagi.');">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5">
              <i class="bi bi-arrow-repeat"></i>
              <span>Regenerate Key</span>
            </button>
          </form>

          <form method="POST"
                action="{{ route('koordinator.batch-ta.update-status', $batchTa) }}"
                class="m-0"
                onsubmit="return confirm('Tutup pendaftaran ruang TA ini? Enrollment key akan dihapus.');">
            @csrf
            @method('PATCH')
            <input type="hidden" name="action" value="close">
            <button type="submit" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1.5">
              <i class="bi bi-lock"></i>
              <span>Tutup Pendaftaran</span>
            </button>
          </form>
        </div>
      @else
        <div class="shrink-0">
          <form method="POST" action="{{ route('koordinator.batch-ta.update-status', $batchTa) }}" class="m-0">
            @csrf
            @method('PATCH')
            <input type="hidden" name="action" value="open">
            <button type="submit" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
              <i class="bi bi-unlock"></i>
              <span>Buka Pendaftaran (Buat Enrollment Key)</span>
            </button>
          </form>
        </div>
      @endif
    </div>
  </div>

  <!-- Bagian 1: Daftar Topik & Calon Dosen Pembimbing -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
      <div>
        <h2 class="h6 fw-bold text-dark mb-0">Daftar Topik &amp; Calon Dosen Pembimbing</h2>
        <p class="text-secondary small mb-0">Koordinator bebas menetapkan satu atau beberapa dosen pembimbing sesuai topik penelitian.</p>
      </div>
      <div class="d-flex align-items-center gap-2 shrink-0">
        <span class="badge bg-light text-dark border">{{ $topikList->count() }} Topik</span>
        <a href="{{ route('koordinator.batch-ta.topik.index', $batchTa) }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-lightbulb"></i>
          <span>Kelola Topik &amp; Dospem</span>
        </a>
      </div>
    </div>

    @if ($topikList->isEmpty())
      <div class="card-body p-4 text-center">
        <div class="mx-auto mb-2 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
          <i class="bi bi-lightbulb text-secondary fs-5"></i>
        </div>
        <p class="fw-semibold text-dark small mb-1">Belum ada topik pada ruang TA ini</p>
        <p class="text-secondary small mb-3">
          Daftar topik beserta calon dosen pembimbing untuk periode {{ $batchTa->tahun_ajaran }} akan ditampilkan di sini.
        </p>
        <a href="{{ route('koordinator.batch-ta.topik.index', $batchTa) }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-lightbulb"></i>
          <span>Kelola Topik &amp; Dospem</span>
        </a>
      </div>
    @else
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Judul Topik &amp; Bidang</th>
              <th class="py-2.5 px-3">Program Studi</th>
              <th class="py-2.5 px-3">Calon Dosen Pembimbing</th>
              <th class="py-2.5 px-3">Proposal Masuk / Diterima</th>
              <th class="py-2.5 px-3">Status</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($topikList as $topik)
              @php
                $topikBadge = $topik->statusBadge;
                $assignedDosens = $topik->dosens && $topik->dosens->isNotEmpty()
                    ? $topik->dosens
                    : ($topik->dosen ? collect([$topik->dosen]) : collect());
              @endphp
              <tr>
                <td class="px-3 py-2.5" style="max-width: 360px;">
                  <p class="fw-semibold text-dark mb-0">{{ $topik->judul_topik }}</p>
                  <span class="text-secondary small">{{ $topik->bidang ?: 'Umum' }}</span>
                </td>
                <td class="px-3 py-2.5 text-nowrap">{{ $topik->prodi }}</td>
                <td class="px-3 py-2.5">
                  <div class="d-flex flex-wrap gap-1">
                    @forelse ($assignedDosens as $idx => $dospem)
                      <span class="badge bg-light text-dark border fw-normal">
                        <span class="fw-semibold text-primary">#{{ $dospem->pivot->urutan ?? ($idx + 1) }}</span>
                        {{ $dospem->user->name ?? '-' }}
                      </span>
                    @empty
                      <span class="text-secondary small">-</span>
                    @endforelse
                  </div>
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <span class="badge bg-light text-dark border">{{ $topik->proposals_count ?? 0 }} Masuk</span>
                  <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $topik->lolos_count ?? 0 }} Diterima</span>
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <span class="badge {{ $topikBadge['class'] }}">{{ $topikBadge['label'] }}</span>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>

  <!-- Bagian 2: Daftar Kelompok & Mahasiswa Tugas Akhir -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
      <div>
        <h2 class="h6 fw-bold text-dark mb-0">Kelompok &amp; Mahasiswa Tugas Akhir ({{ $batchTa->tahun_ajaran }})</h2>
        <p class="text-secondary small mb-0">Rekap seluruh kelompok mahasiswa TA, pembimbing, dan capaian bimbingan pada periode ini.</p>
      </div>
      <div class="d-flex align-items-center gap-2 shrink-0">
        <span class="badge bg-light text-dark border">{{ $tugasAkhirList->count() }} Kelompok</span>
        <a href="{{ route('koordinator.batch-ta.monitoring.index', $batchTa) }}" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-diagram-3"></i>
          <span>Monitoring Kelompok TA</span>
        </a>
      </div>
    </div>

    @if ($tugasAkhirList->isEmpty())
      <div class="card-body p-4 text-center">
        <div class="mx-auto mb-2 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
          <i class="bi bi-people text-secondary fs-5"></i>
        </div>
        <p class="fw-semibold text-dark small mb-1">Belum ada mahasiswa atau kelompok terdaftar</p>
        <p class="text-secondary small mb-3">
          Kelompok mahasiswa yang enroll dan diterima pada periode {{ $batchTa->tahun_ajaran }} akan muncul secara otomatis di sini.
        </p>
        <a href="{{ route('koordinator.batch-ta.monitoring.index', $batchTa) }}" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-diagram-3"></i>
          <span>Monitoring Kelompok TA</span>
        </a>
      </div>
    @else
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Anggota Kelompok</th>
              <th class="py-2.5 px-3">Judul Tugas Akhir</th>
              <th class="py-2.5 px-3">Pembimbing 1</th>
              <th class="py-2.5 px-3">Pembimbing 2</th>
              <th class="py-2.5 px-3">Logbook</th>
              <th class="py-2.5 px-3">Tahap</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($tugasAkhirList as $ta)
              @php
                $members = $ta->anggota && $ta->anggota->isNotEmpty()
                  ? $ta->anggota
                  : ($ta->mahasiswa ? collect([$ta->mahasiswa]) : collect());
              @endphp
              <tr>
                <td class="px-3 py-2.5">
                  <div class="d-flex flex-wrap gap-1 mb-1">
                    @foreach ($members as $member)
                      <span class="badge bg-light text-dark border">
                        <span class="fw-semibold">{{ $member->user->name ?? '-' }}</span>
                        <span class="text-secondary">({{ $member->nim }})</span>
                      </span>
                    @endforeach
                  </div>
                  <span class="text-secondary small">{{ $ta->prodi }}</span>
                </td>
                <td class="px-3 py-2.5" style="max-width: 300px;">
                  <p class="fw-medium text-dark mb-0">{{ $ta->judul }}</p>
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <span class="fw-medium text-dark">{{ $ta->pembimbing1->user->name ?? '-' }}</span>
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <span class="text-secondary">{{ $ta->pembimbing2->user->name ?? '-' }}</span>
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $ta->logbooks->count() }} Sesi</span>
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle text-uppercase">
                    {{ str_replace('_', ' ', $ta->status) }}
                  </span>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>

</div>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-copy-key').forEach(function (button) {
      button.addEventListener('click', function () {
        const key = button.getAttribute('data-copy-key');
        const label = button.querySelector('.js-copy-label');
        if (!key) return;

        navigator.clipboard?.writeText(key).then(function () {
          if (label) {
            const original = label.textContent;
            label.textContent = 'Tersalin';
            setTimeout(function () {
              label.textContent = original;
            }, 1800);
          }
        });
      });
    });
  });
</script>
@endpush
