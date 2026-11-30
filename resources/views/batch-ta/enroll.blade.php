@extends('layouts.notion')

@section('title', $batchTa->nama)
@section('breadcrumb', 'Dashboard / ' . $batchTa->nama)

@section('content')
<div class="d-flex flex-column gap-4">
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-body p-3 p-md-4">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        <span class="badge bg-light text-dark border fw-semibold">Tahun Ajaran {{ $batchTa->tahun_ajaran }}</span>
        @if ($batchTa->isBuka())
          <span class="badge bg-success-subtle text-success border border-success-subtle">Pendaftaran Aktif</span>
        @else
          <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Pendaftaran Ditutup</span>
        @endif
      </div>
      <h1 class="h4 fw-bold text-dark mb-1">{{ $batchTa->nama }}</h1>
      <p class="text-secondary small mb-3">{{ $batchTa->deskripsi ?: 'Ruang pelaksanaan Tugas Akhir FITE.' }}</p>

      @if ($isEnrolled)
        <div class="alert alert-success mb-3" role="status">
          Anda sudah terdaftar di ruang TA ini. Ruang ini menjadi pintu masuk Anda untuk periode tersebut.
        </div>
        <a href="{{ route('dashboard') }}" class="btn btn-dark btn-sm">Kembali ke Dashboard</a>
      @else
        <p class="small text-secondary">Masukkan enrollment key yang diberikan Koordinator TA untuk bergabung.</p>
        <form method="POST" action="{{ route('batch.enroll', $batchTa) }}" class="mt-3" novalidate>
          @csrf
          <div class="mb-3" style="max-width: 28rem;">
            <label for="enroll_key" class="form-label fw-semibold">Enrollment key</label>
            <input
              id="enroll_key"
              name="enroll_key"
              type="text"
              value="{{ old('enroll_key') }}"
              maxlength="32"
              required
              autocomplete="off"
              class="form-control @error('enroll_key') is-invalid @enderror">
            @error('enroll_key')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>
          <div class="d-flex align-items-center gap-2">
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
            <button type="submit" class="btn btn-dark btn-sm">Enroll ke Ruang TA</button>
          </div>
        </form>
      @endif
    </div>
  </div>
</div>
@endsection
