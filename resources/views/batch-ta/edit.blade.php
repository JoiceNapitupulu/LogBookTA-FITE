@extends('layouts.notion')

@section('title', 'Edit Batch TA')
@section('breadcrumb', 'Batch TA / Edit')

@section('content')
<div class="d-flex flex-column gap-4" style="max-width: 920px;">

  <!-- Header -->
  <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 pb-3 border-bottom">
    <div>
      <h1 class="h4 fw-bold text-dark mb-1">Edit Batch Tugas Akhir</h1>
      <p class="text-secondary small mb-0">
        Perbarui informasi, enroll key, status akses, atau kuota pembimbing pada batch <strong class="text-dark">{{ $batchTa->nama }}</strong>.
      </p>
    </div>

    <a href="{{ route('koordinator.batch-ta.show', $batchTa) }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5 shrink-0">
      <i class="bi bi-arrow-left"></i>
      <span>Kembali ke Detail</span>
    </a>
  </div>

  <!-- Card Form Edit -->
  <div class="card shadow-sm border-light-subtle">
    <div class="card-header bg-white py-3">
      <h2 class="h6 fw-bold text-dark mb-0">Pengaturan Batch TA</h2>
      <p class="text-secondary small mb-0">Pastikan perubahan enroll key disampaikan ke mahasiswa apabila batch sedang dibuka.</p>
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

  <!-- Zona Hapus Draft -->
  <div class="card shadow-sm border-light-subtle">
    <div class="card-body p-3 p-md-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
      <div>
        <h2 class="h6 fw-bold text-dark mb-1">Penghapusan Batch</h2>
        @if ($batchTa->isDraft())
          <p class="text-secondary small mb-0">Batch masih berstatus <strong>Draft</strong> sehingga aman untuk dihapus permanen.</p>
        @else
          <p class="text-secondary small mb-0">Batch berstatus <strong>{{ $batchTa->statusLabel() }}</strong> tidak dapat dihapus demi menjaga integritas data historis.</p>
        @endif
      </div>

      @if ($batchTa->isDraft())
        <form method="POST"
              action="{{ route('koordinator.batch-ta.destroy', $batchTa) }}"
              class="m-0 shrink-0"
              onsubmit="return confirm('Hapus permanen batch draft ini?');">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-trash"></i>
            <span>Hapus Batch Draft</span>
          </button>
        </form>
      @endif
    </div>
  </div>

</div>
@endsection
