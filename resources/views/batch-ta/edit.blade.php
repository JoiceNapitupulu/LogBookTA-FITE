@extends('layouts.notion')

@section('title', 'Edit Ruang Tugas Akhir')
@section('breadcrumb', 'Daftar TA / Edit')

@section('content')
<div class="d-flex flex-column gap-4" style="max-width: 920px;">

  <!-- Header -->
  <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 pb-3 border-bottom">
    <div>
      <h1 class="h4 fw-bold text-dark mb-1">Edit Ruang Tugas Akhir</h1>
      <p class="text-secondary small mb-0">
        Perbarui informasi, tahun ajaran, atau enrollment key untuk <strong class="text-dark">{{ $batchTa->nama }}</strong>.
      </p>
    </div>

    <a href="{{ route('koordinator.batch-ta.show', $batchTa) }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5 shrink-0">
      <i class="bi bi-arrow-left"></i>
      <span>Kembali ke Ruang TA</span>
    </a>
  </div>

  <!-- Card Form Edit -->
  <div class="card shadow-sm border-light-subtle">
    <div class="card-header bg-white py-3">
      <h2 class="h6 fw-bold text-dark mb-0">Pengaturan Ruang Tugas Akhir</h2>
      <p class="text-secondary small mb-0">Kosongkan Enrollment Key apabila periode ini sudah selesai dan ingin ditutup.</p>
    </div>

    <form method="POST" action="{{ route('koordinator.batch-ta.update', $batchTa) }}">
      @csrf
      @method('PUT')
      <div class="card-body p-3 p-md-4">
        @include('batch-ta._form', ['isEdit' => true, 'batchTa' => $batchTa])
      </div>

      <div class="card-footer bg-light py-3 px-3 px-md-4 d-flex align-items-center justify-content-end gap-2">
        <a href="{{ route('koordinator.batch-ta.show', $batchTa) }}" class="btn btn-outline-secondary btn-sm">Batal</a>
        <button type="submit" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-check-lg"></i>
          <span>Simpan Perubahan</span>
        </button>
      </div>
    </form>
  </div>

  <!-- Opsi Hapus Ruang Kosong -->
  <div class="card shadow-sm border-light-subtle">
    <div class="card-body p-3 p-md-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
      <div>
        <h2 class="h6 fw-bold text-dark mb-1">Penghapusan Ruang TA</h2>
        @if (! ($hasTugasAkhir ?? false))
          <p class="text-secondary small mb-0">Ruang ini belum memiliki data Tugas Akhir mahasiswa sehingga aman untuk dihapus permanen.</p>
        @else
          <p class="text-secondary small mb-0">Ruang ini sudah memiliki data Tugas Akhir mahasiswa sehingga tidak dapat dihapus demi menjaga histori akademik.</p>
        @endif
      </div>

      @if (! ($hasTugasAkhir ?? false))
        <form method="POST"
              action="{{ route('koordinator.batch-ta.destroy', $batchTa) }}"
              class="m-0 shrink-0"
              onsubmit="return confirm('Hapus permanen ruang TA kosong ini?');">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-trash"></i>
            <span>Hapus Ruang TA</span>
          </button>
        </form>
      @endif
    </div>
  </div>

</div>
@endsection
