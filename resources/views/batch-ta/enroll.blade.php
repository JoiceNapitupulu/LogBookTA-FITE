@extends('layouts.app')

@section('title', $batchTa->nama)
@section('breadcrumb', 'Dashboard / ' . $batchTa->nama)

@section('content')
<div class="d-flex flex-column gap-4">
  @if ($isEnrolled)
    @include('batch-ta.partials.student-course-header', ['batchTa' => $batchTa, 'activeStudentTab' => 'ringkasan'])
  @else
    <!-- Header Ruang eCourse Sebelum Enroll -->
    <div class="d-flex flex-column gap-2 pb-3 border-bottom">
      <div class="d-flex flex-wrap align-items-center gap-2 small text-secondary">
        <a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary d-inline-flex align-items-center gap-1">
          <i class="bi bi-arrow-left"></i>
          <span>Dashboard</span>
        </a>
        <span>&middot;</span>
        <span>TA {{ $batchTa->tahun_ajaran }}</span>
        @if ($batchTa->prodi)
          <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-medium" style="font-size: 11px;">{{ $batchTa->prodi }}</span>
        @endif
        @if ($batchTa->isBuka())
          <span class="badge bg-success-subtle text-success border border-success-subtle fw-medium" style="font-size: 11px;">Dibuka</span>
        @else
          <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle fw-medium" style="font-size: 11px;">Ditutup</span>
        @endif
      </div>

      <h1 class="h3 fw-bold text-dark mb-0">{{ $batchTa->nama }}</h1>

      <div class="text-secondary small">
        Pengelola: <strong class="text-dark">{{ $batchTa->creator->name ?? 'Koordinator TA' }}</strong>
      </div>
    </div>
  @endif

  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-body p-3 p-md-4">
      @if ($isEnrolled)
        <div class="alert alert-success border border-success-subtle d-flex align-items-start gap-2.5 mb-3" role="status">
          <i class="bi bi-check-circle-fill text-success fs-5 flex-shrink-0 mt-0.5"></i>
          <div class="small">
            <strong class="d-block text-success-emphasis">Anda sudah terdaftar di ruang TA ini.</strong>
            <span class="text-secondary">Ruang ini menjadi pintu masuk Anda untuk memilih topik, mengajukan Proposal Topik, dan memantau progres Tugas Akhir periode {{ $batchTa->tahun_ajaran }}.</span>
          </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
          @if ($hasTugasAkhir ?? false)
            <a href="{{ route('pre-ta.index') }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
              <i class="bi bi-kanban"></i>
              <span>Progres TA</span>
            </a>
            <a href="{{ route('topik.index') }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5">
              <i class="bi bi-bookmark-check"></i>
              <span>Topik TA</span>
            </a>
          @else
            <a href="{{ route('topik.index') }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
              <i class="bi bi-lightbulb"></i>
              <span>Pilih Topik</span>
            </a>
          @endif
          <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm">Dashboard</a>
        </div>
      @else
        <p class="small text-secondary mb-3">Masukkan enrollment key yang diberikan Koordinator TA untuk bergabung ke ruang {{ $batchTa->nama }}.</p>
        <form method="POST" action="{{ route('batch.enroll', $batchTa) }}" novalidate>
          @csrf
          <div class="mb-3" style="max-width: 28rem;">
            <label for="enroll_key" class="form-label fw-semibold small">Enrollment key</label>
            <input
              id="enroll_key"
              name="enroll_key"
              type="text"
              value="{{ old('enroll_key') }}"
              maxlength="32"
              required
              autocomplete="off"
              placeholder="Contoh: TA2627-FITE"
              class="form-control @error('enroll_key') is-invalid @enderror">
            @error('enroll_key')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>
          <div class="d-flex align-items-center gap-2">
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
            <button type="submit" class="btn btn-dark btn-sm">Enroll</button>
          </div>
        </form>
      @endif
    </div>
  </div>
</div>
@endsection
