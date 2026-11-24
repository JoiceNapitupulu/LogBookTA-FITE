@extends('layouts.notion')

@section('title', $batchTa->nama)
@section('breadcrumb', 'Batch TA / Detail')

@section('content')
@php
  $badge = $batchTa->statusBadge;
@endphp
<div class="d-flex flex-column gap-4">

  <!-- Course-style Hero Header -->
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
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
              Kuota Maks. {{ $batchTa->max_kuota_dospem }} Kelompok / Dospem
            </span>
          </div>

          <h1 class="h4 fw-bold text-dark mb-1">{{ $batchTa->nama }}</h1>
          <p class="text-secondary small mb-2">
            {{ $batchTa->deskripsi ?: 'Periode pelaksanaan Tugas Akhir terstruktur FITE Institut Teknologi Del.' }}
          </p>
          <div class="text-secondary small">
            Dikelola oleh: <strong class="text-dark">{{ $batchTa->creator->name ?? 'Koordinator TA' }}</strong>
            <span class="mx-1">·</span>
            Diperbarui: <span class="text-dark">{{ $batchTa->updated_at?->format('d M Y, H:i') }}</span>
          </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2 shrink-0">
          <a href="{{ route('koordinator.batch-ta.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
            <i class="bi bi-arrow-left"></i>
            <span>Daftar Batch</span>
          </a>
          <a href="{{ route('koordinator.batch-ta.edit', $batchTa) }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1">
            <i class="bi bi-pencil"></i>
            <span>Edit Batch</span>
          </a>
        </div>
      </div>

      <!-- Kontrol Status Cepat -->
      <div class="pt-3 mt-3 border-top d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
        <span class="small fw-semibold text-secondary">Kontrol Status Batch:</span>
        <div class="d-flex flex-wrap align-items-center gap-2">
          @foreach ([
            \App\Models\BatchTa::STATUS_DRAFT => ['label' => 'Set Draft', 'active' => 'btn-warning', 'inactive' => 'btn-outline-secondary'],
            \App\Models\BatchTa::STATUS_BUKA => ['label' => 'Buka Batch', 'active' => 'btn-success', 'inactive' => 'btn-outline-success'],
            \App\Models\BatchTa::STATUS_TUTUP => ['label' => 'Tutup Batch', 'active' => 'btn-secondary', 'inactive' => 'btn-outline-secondary'],
          ] as $statusValue => $btnConfig)
            <form method="POST" action="{{ route('koordinator.batch-ta.update-status', $batchTa) }}" class="m-0">
              @csrf
              @method('PATCH')
              <input type="hidden" name="status" value="{{ $statusValue }}">
              <button
                type="submit"
                @if ($batchTa->status === $statusValue) disabled @endif
                class="btn btn-sm {{ $batchTa->status === $statusValue ? $btnConfig['active'] : $btnConfig['inactive'] }}">
                {{ $btnConfig['label'] }}
              </button>
            </form>
          @endforeach
        </div>
      </div>
    </div>
  </div>

  <!-- Row Enroll Key & Ringkasan Kuota -->
  <div class="row g-3">
    <div class="col-12 col-lg-7">
      <div class="card shadow-sm border-light-subtle h-100 bg-white">
        <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between gap-3">
          <div>
            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
              <h2 class="h6 fw-bold text-dark mb-0">Enroll Key Mahasiswa</h2>
              <span class="badge bg-light text-secondary border">Rahasia Peserta Batch</span>
            </div>
            <p class="text-secondary small mb-0">
              Bagikan kode ini hanya kepada mahasiswa TA yang berhak mengikuti periode {{ $batchTa->tahun_ajaran }}.
            </p>
          </div>

          <div class="p-3 rounded bg-light border d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
            <div>
              <span class="d-block text-secondary text-uppercase fw-semibold mb-1" style="font-size: 10px;">
                Kode Akses Enroll
              </span>
              <code id="detail-enroll-key" class="h4 fw-bold text-dark mb-0">{{ $batchTa->enroll_key }}</code>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 shrink-0">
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
                    onsubmit="return confirm('Generate enroll key baru? Key lama tidak akan bisa dipakai lagi untuk pendaftaran baru.');">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5">
                  <i class="bi bi-arrow-repeat"></i>
                  <span>Regenerate Key</span>
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-5">
      <div class="card shadow-sm border-light-subtle h-100 bg-white">
        <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between gap-3">
          <div>
            <h2 class="h6 fw-bold text-dark mb-1">Parameter Seleksi & Kuota</h2>
            <p class="text-secondary small mb-0">Aturan kapasitas pembimbingan pada periode batch ini.</p>
          </div>

          <div class="row g-2">
            <div class="col-6">
              <div class="p-2.5 rounded bg-light border h-100">
                <span class="d-block text-secondary small">Kuota Maks. Dospem</span>
                <span class="h5 fw-bold text-dark mb-0">{{ $batchTa->max_kuota_dospem }}</span>
                <span class="d-block text-secondary" style="font-size: 11px;">Kelompok / dosen</span>
              </div>
            </div>
            <div class="col-6">
              <div class="p-2.5 rounded bg-light border h-100">
                <span class="d-block text-secondary small">Status Pendaftaran</span>
                <span class="h6 fw-bold text-dark d-block mb-0 mt-1">{{ $badge['label'] }}</span>
                <span class="d-block text-secondary" style="font-size: 11px;">{{ $batchTa->isBuka() ? 'Terbuka untuk enroll' : 'Tidak menerima enroll' }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Slot Placeholder Modular untuk F3 (Topik) dan F2 (Mahasiswa Terdaftar) -->
  <div class="row g-3">
    <div class="col-12 col-lg-6">
      <div class="card shadow-sm border-light-subtle h-100 bg-white">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
          <div>
            <h2 class="h6 fw-bold text-dark mb-0">Daftar Topik & Calon Dospem</h2>
            <p class="text-secondary small mb-0">Katalog topik penelitian dan calon dosen pembimbing untuk batch ini.</p>
          </div>
          <span class="badge bg-light text-secondary border">Slot Modul Topik</span>
        </div>
        <div class="card-body p-4 text-center">
          <div class="mx-auto mb-2 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
            <i class="bi bi-lightbulb text-secondary fs-5"></i>
          </div>
          <p class="fw-semibold text-dark small mb-1">Belum ada topik terhubung ke batch ini</p>
          <p class="text-secondary small mb-0">
            Pengelolaan topik dan pemetaan multi-calon dosen pembimbing dalam batch akan tersedia pada tahap berikutnya.
          </p>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-6">
      <div class="card shadow-sm border-light-subtle h-100 bg-white">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
          <div>
            <h2 class="h6 fw-bold text-dark mb-0">Mahasiswa Terdaftar</h2>
            <p class="text-secondary small mb-0">Peserta Mahasiswa TA yang telah melakukan enroll ke batch ini.</p>
          </div>
          <span class="badge bg-light text-secondary border">Slot Modul Enrollment</span>
        </div>
        <div class="card-body p-4 text-center">
          <div class="mx-auto mb-2 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
            <i class="bi bi-people text-secondary fs-5"></i>
          </div>
          <p class="fw-semibold text-dark small mb-1">Belum ada mahasiswa yang enroll</p>
          <p class="text-secondary small mb-0">
            Mahasiswa TA dapat bergabung menggunakan enroll key setelah fitur pendaftaran batch diaktifkan.
          </p>
        </div>
      </div>
    </div>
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
