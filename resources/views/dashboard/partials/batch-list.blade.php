<section class="card shadow-sm border-light-subtle mb-4" aria-labelledby="batch-enrollments-heading">
  <div class="card-header bg-white py-3">
    <h2 id="batch-enrollments-heading" class="h6 fw-bold text-dark mb-1">Ruang Tugas Akhir</h2>
    <p class="text-secondary small mb-0">Pilih ruang periode TA yang dibuka atau lanjutkan ke ruang yang sudah Anda ikuti.</p>
  </div>
  <div class="card-body">
    @if ($batchTaDiikuti->isNotEmpty())
      <h3 class="small fw-bold text-dark mb-2">Ruang yang Anda ikuti</h3>
      <div class="row g-3 mb-4">
        @foreach ($batchTaDiikuti as $batch)
          <div class="col-12 col-md-6 col-xl-4">
            <div class="border rounded p-3 h-100 d-flex flex-column">
              <span class="badge bg-light text-dark border align-self-start mb-2">TA {{ $batch->tahun_ajaran }}</span>
              <h4 class="h6 fw-bold text-dark mb-1">{{ $batch->nama }}</h4>
              <p class="small text-secondary mb-3">{{ $batch->deskripsi ?: 'Ruang pelaksanaan Tugas Akhir FITE.' }}</p>
              <a href="{{ route('batch.enroll.form', $batch) }}" class="btn btn-dark btn-sm mt-auto align-self-start">
                Masuk ke Ruang TA
              </a>
            </div>
          </div>
        @endforeach
      </div>
    @endif

    @if ($batchTaTerbuka->isNotEmpty())
      <h3 class="small fw-bold text-dark mb-2">Ruang yang dibuka</h3>
      <div class="row g-3">
        @foreach ($batchTaTerbuka as $batch)
          <div class="col-12 col-md-6 col-xl-4">
            <div class="border rounded p-3 h-100 d-flex flex-column">
              <span class="badge bg-success-subtle text-success border border-success-subtle align-self-start mb-2">TA {{ $batch->tahun_ajaran }} · Pendaftaran aktif</span>
              <h4 class="h6 fw-bold text-dark mb-1">{{ $batch->nama }}</h4>
              <p class="small text-secondary mb-3">{{ $batch->deskripsi ?: 'Ruang pelaksanaan Tugas Akhir FITE.' }}</p>
              <a href="{{ route('batch.enroll.form', $batch) }}" class="btn btn-outline-dark btn-sm mt-auto align-self-start">
                Lihat dan enroll
              </a>
            </div>
          </div>
        @endforeach
      </div>
    @elseif ($batchTaDiikuti->isEmpty())
      <p class="small text-secondary mb-0">Belum ada ruang Tugas Akhir yang dibuka untuk pendaftaran.</p>
    @endif
  </div>
</section>
