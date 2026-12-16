<section class="card shadow-sm border-light-subtle mb-4" aria-labelledby="batch-enrollments-heading">
  <div class="card-header bg-white py-3">
    <h2 id="batch-enrollments-heading" class="h6 fw-bold text-dark mb-1">Ruang Tugas Akhir</h2>
    <p class="text-secondary small mb-0">Pilih ruang periode TA yang dibuka atau lanjutkan ke ruang yang sudah Anda ikuti.</p>
  </div>
  <div class="card-body">
    @if ($batchTaDiikuti->isNotEmpty())
      <h3 class="small fw-semibold text-secondary text-uppercase mb-2" style="letter-spacing: 0.4px;">Ruang yang Anda ikuti</h3>
      <div class="row g-3 mb-4">
        @foreach ($batchTaDiikuti as $batch)
          <div class="col-12 col-md-6 col-xl-4">
            <a href="{{ route('batch.enroll.form', $batch) }}" class="text-decoration-none d-block h-100">
              <div class="border rounded-3 bg-white h-100 d-flex flex-column overflow-hidden shadow-sm">
                <div style="height: 96px; background-color: #0d9488; background-image: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='360' height='120' viewBox='0 0 360 120'%3E%3Crect width='360' height='120' fill='%230d9488'/%3E%3Cpolygon points='0,0 90,0 45,60' fill='%2314b8a6' fill-opacity='0.55'/%3E%3Cpolygon points='90,0 180,0 135,60' fill='%230f766e' fill-opacity='0.45'/%3E%3Cpolygon points='180,0 270,0 225,60' fill='%232dd4bf' fill-opacity='0.35'/%3E%3Cpolygon points='270,0 360,0 315,60' fill='%230f766e' fill-opacity='0.5'/%3E%3Cpolygon points='45,60 135,60 90,120' fill='%2314b8a6' fill-opacity='0.45'/%3E%3Cpolygon points='225,60 315,60 270,120' fill='%232dd4bf' fill-opacity='0.3'/%3E%3C/svg%3E&quot;); background-size: cover; position: relative;">
                  <span class="position-absolute top-0 end-0 m-2 px-2 py-1 rounded-pill bg-white text-success fw-semibold" style="font-size: 11px; opacity: 0.94;">
                    Terdaftar
                  </span>
                </div>
                <div class="p-3 d-flex flex-column flex-grow-1">
                  <h4 class="fw-semibold mb-1 text-truncate" style="font-size: 0.95rem; color: #0f4c81;">{{ $batch->nama }}</h4>
                  <span class="small text-secondary">TA {{ $batch->tahun_ajaran }}</span>
                  <div class="mt-auto pt-3 d-flex align-items-center justify-content-between small text-secondary">
                    <span>Masuk ke Ruang TA</span>
                    <i class="bi bi-arrow-right"></i>
                  </div>
                </div>
              </div>
            </a>
          </div>
        @endforeach
      </div>
    @endif

    @if ($batchTaTerbuka->isNotEmpty())
      <h3 class="small fw-semibold text-secondary text-uppercase mb-2" style="letter-spacing: 0.4px;">Ruang yang dibuka</h3>
      <div class="row g-3">
        @foreach ($batchTaTerbuka as $batch)
          <div class="col-12 col-md-6 col-xl-4">
            <a href="{{ route('batch.enroll.form', $batch) }}" class="text-decoration-none d-block h-100">
              <div class="border rounded-3 bg-white h-100 d-flex flex-column overflow-hidden shadow-sm">
                <div style="height: 96px; background-color: #3b82f6; background-image: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='360' height='120' viewBox='0 0 360 120'%3E%3Crect width='360' height='120' fill='%233b82f6'/%3E%3Cpolygon points='0,0 90,0 45,60' fill='%2360a5fa' fill-opacity='0.5'/%3E%3Cpolygon points='90,0 180,0 135,60' fill='%232563eb' fill-opacity='0.45'/%3E%3Cpolygon points='180,0 270,0 225,60' fill='%2393c5fd' fill-opacity='0.35'/%3E%3Cpolygon points='270,0 360,0 315,60' fill='%231d4ed8' fill-opacity='0.45'/%3E%3Cpolygon points='45,60 135,60 90,120' fill='%2360a5fa' fill-opacity='0.4'/%3E%3Cpolygon points='225,60 315,60 270,120' fill='%2393c5fd' fill-opacity='0.3'/%3E%3C/svg%3E&quot;); background-size: cover; position: relative;">
                  <span class="position-absolute top-0 end-0 m-2 px-2 py-1 rounded-pill bg-white text-primary fw-semibold" style="font-size: 11px; opacity: 0.94;">
                    Dibuka
                  </span>
                </div>
                <div class="p-3 d-flex flex-column flex-grow-1">
                  <h4 class="fw-semibold mb-1 text-truncate" style="font-size: 0.95rem; color: #0f4c81;">{{ $batch->nama }}</h4>
                  <span class="small text-secondary">TA {{ $batch->tahun_ajaran }}</span>
                  <div class="mt-auto pt-3 d-flex align-items-center justify-content-between small text-secondary">
                    <span>Lihat dan enroll</span>
                    <i class="bi bi-arrow-right"></i>
                  </div>
                </div>
              </div>
            </a>
          </div>
        @endforeach
      </div>
    @elseif ($batchTaDiikuti->isEmpty())
      <p class="small text-secondary mb-0">Belum ada ruang Tugas Akhir yang dibuka untuk pendaftaran.</p>
    @endif
  </div>
</section>
