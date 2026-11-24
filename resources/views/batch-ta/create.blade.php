@extends('layouts.notion')

@section('title', 'Buat Batch TA Baru')
@section('breadcrumb', 'Batch TA / New TA')

@section('content')
<div class="d-flex flex-column gap-4" style="max-width: 920px;">

  <!-- Header -->
  <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 pb-3 border-bottom">
    <div>
      <h1 class="h4 fw-bold text-dark mb-1">Buat Batch Tugas Akhir Baru</h1>
      <p class="text-secondary small mb-0">
        Siapkan ruang course Tugas Akhir per tahun ajaran beserta enroll key dan batas kuota dosen pembimbing.
      </p>
    </div>

    <a href="{{ route('koordinator.batch-ta.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5 shrink-0">
      <i class="bi bi-arrow-left"></i>
      <span>Kembali ke Daftar Batch</span>
    </a>
  </div>

  <!-- Card Form -->
  <div class="card shadow-sm border-light-subtle">
    <div class="card-header bg-white py-3">
      <h2 class="h6 fw-bold text-dark mb-0">Informasi Periode Batch TA</h2>
      <p class="text-secondary small mb-0">Lengkapi metadata dasar batch. Enroll key otomatis dibuat jika dikosongkan.</p>
    </div>

    <form method="POST" action="{{ route('koordinator.batch-ta.store') }}">
      @csrf
      <div class="card-body p-3 p-md-4">
        @include('batch-ta._form', ['isEdit' => false, 'defaultTahunAjaran' => $defaultTahunAjaran])
      </div>

      <div class="card-footer bg-light py-3 px-3 px-md-4 d-flex align-items-center justify-content-end gap-2">
        <a href="{{ route('koordinator.batch-ta.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
        <button type="submit" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-check-lg"></i>
          <span>Simpan Batch TA</span>
        </button>
      </div>
    </form>
  </div>

</div>
@endsection
