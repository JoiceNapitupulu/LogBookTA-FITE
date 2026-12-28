<section class="card mb-4" aria-labelledby="batch-enrollments-heading">
  <div class="card-header">
    <h2 id="batch-enrollments-heading" class="h6 fw-bold text-dark mb-1">Ruang Tugas Akhir</h2>
    <p class="text-secondary small mb-0">Pilih ruang periode TA yang dibuka atau lanjutkan ke ruang yang sudah Anda ikuti.</p>
  </div>
  <div class="card-body">
    @if ($batchTaDiikuti->isNotEmpty())
      <h3 class="small fw-semibold text-secondary text-uppercase mb-3" style="letter-spacing: 0.4px;">Ruang yang Anda ikuti</h3>
      <div class="row g-4 mb-4">
        @foreach ($batchTaDiikuti as $batch)
          @php $mGrad = 'mfg_in_' . $batch->id; @endphp
          <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
            <a href="{{ route('batch.enroll.form', $batch) }}"
               class="text-decoration-none d-flex flex-column align-items-center text-center h-100 p-4 rounded-4"
               style="background-color: #f6f7f9; transition: background-color 0.18s ease;">
              <svg width="144" height="108" viewBox="0 0 152 114" fill="none" xmlns="http://www.w3.org/2000/svg" class="mb-2">
                <defs>
                  <linearGradient id="{{ $mGrad }}_b" x1="14" y1="12" x2="138" y2="104" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#2DD4BF"/>
                    <stop offset="1" stop-color="#0D9488"/>
                  </linearGradient>
                  <linearGradient id="{{ $mGrad }}_f" x1="12" y1="36" x2="140" y2="106" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#5EEAD4"/>
                    <stop offset="0.35" stop-color="#14B8A6"/>
                    <stop offset="1" stop-color="#0F766E"/>
                  </linearGradient>
                </defs>
                <path d="M14 24C14 17.3726 19.3726 12 26 12H58C62.2 12 66.1 14.1 68.4 17.6L71 21.5C72.2 23.3 74.2 24.4 76.4 24.4H126C132.627 24.4 138 29.7726 138 36.4V92C138 98.6274 132.627 104 126 104H26C19.3726 104 14 98.6274 14 92V24Z" fill="url(#{{ $mGrad }}_b)"/>
                <rect x="28" y="16" width="44" height="50" rx="7" transform="rotate(-6 28 16)" fill="#CCFBF1" stroke="#FFFFFF" stroke-width="2"/>
                <rect x="58" y="10" width="46" height="54" rx="7" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.5"/>
                <rect x="67" y="21" width="26" height="4" rx="2" fill="#CBD5E1"/>
                <rect x="67" y="29" width="20" height="4" rx="2" fill="#E2E8F0"/>
                <path d="M12 46C12 40.4772 16.4772 36 22 36H130C135.523 36 140 40.4772 140 46V93C140 99.6274 134.627 105 128 105H24C17.3726 105 12 99.6274 12 93V46Z" fill="url(#{{ $mGrad }}_f)"/>
                <rect x="78" y="75" width="52" height="20" rx="10" fill="#FFFFFF" fill-opacity="0.28"/>
                <text x="104" y="88" text-anchor="middle" fill="#FFFFFF" font-family="Inter, sans-serif" font-size="9.5" font-weight="600">Terdaftar</text>
              </svg>
              <h4 class="fw-semibold text-dark mb-1" style="font-size: 0.95rem;">{{ $batch->nama }}</h4>
              @if ($batch->prodi)
                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle mb-1" style="font-size: 0.68rem;">{{ $batch->prodi }}</span>
              @endif
              <span class="small text-secondary">TA {{ $batch->tahun_ajaran }} &middot; Masuk Ruang</span>
            </a>
          </div>
        @endforeach
      </div>
    @endif

    @if ($batchTaTerbuka->isNotEmpty())
      <h3 class="small fw-semibold text-secondary text-uppercase mb-3" style="letter-spacing: 0.4px;">Ruang yang dibuka</h3>
      <div class="row g-4">
        @foreach ($batchTaTerbuka as $batch)
          @php $mGrad = 'mfg_op_' . $batch->id; @endphp
          <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
            <a href="{{ route('batch.enroll.form', $batch) }}"
               class="text-decoration-none d-flex flex-column align-items-center text-center h-100 p-4 rounded-4"
               style="background-color: #f6f7f9; transition: background-color 0.18s ease;">
              <svg width="144" height="108" viewBox="0 0 152 114" fill="none" xmlns="http://www.w3.org/2000/svg" class="mb-2">
                <defs>
                  <linearGradient id="{{ $mGrad }}_b" x1="14" y1="12" x2="138" y2="104" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#60A5FA"/>
                    <stop offset="1" stop-color="#3B82F6"/>
                  </linearGradient>
                  <linearGradient id="{{ $mGrad }}_f" x1="12" y1="36" x2="140" y2="106" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#93C5FD"/>
                    <stop offset="0.35" stop-color="#60A5FA"/>
                    <stop offset="1" stop-color="#3B82F6"/>
                  </linearGradient>
                </defs>
                <path d="M14 24C14 17.3726 19.3726 12 26 12H58C62.2 12 66.1 14.1 68.4 17.6L71 21.5C72.2 23.3 74.2 24.4 76.4 24.4H126C132.627 24.4 138 29.7726 138 36.4V92C138 98.6274 132.627 104 126 104H26C19.3726 104 14 98.6274 14 92V24Z" fill="url(#{{ $mGrad }}_b)"/>
                <rect x="28" y="16" width="44" height="50" rx="7" transform="rotate(-6 28 16)" fill="#E0F2FE" stroke="#FFFFFF" stroke-width="2"/>
                <rect x="58" y="10" width="46" height="54" rx="7" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.5"/>
                <rect x="67" y="21" width="26" height="4" rx="2" fill="#CBD5E1"/>
                <rect x="67" y="29" width="20" height="4" rx="2" fill="#E2E8F0"/>
                <rect x="88" y="16" width="38" height="46" rx="7" transform="rotate(8 88 16)" fill="#FDE68A" stroke="#FFFFFF" stroke-width="2"/>
                <path d="M12 46C12 40.4772 16.4772 36 22 36H130C135.523 36 140 40.4772 140 46V93C140 99.6274 134.627 105 128 105H24C17.3726 105 12 99.6274 12 93V46Z" fill="url(#{{ $mGrad }}_f)"/>
                <rect x="86" y="75" width="44" height="20" rx="10" fill="#FFFFFF" fill-opacity="0.28"/>
                <text x="108" y="88" text-anchor="middle" fill="#FFFFFF" font-family="Inter, sans-serif" font-size="9.5" font-weight="600">Dibuka</text>
              </svg>
              <h4 class="fw-semibold text-dark mb-1" style="font-size: 0.95rem;">{{ $batch->nama }}</h4>
              @if ($batch->prodi)
                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle mb-1" style="font-size: 0.68rem;">{{ $batch->prodi }}</span>
              @endif
              <span class="small text-secondary">TA {{ $batch->tahun_ajaran }} &middot; Lihat dan enroll</span>
            </a>
          </div>
        @endforeach
      </div>
    @elseif ($batchTaDiikuti->isEmpty())
      <p class="small text-secondary mb-0">Belum ada ruang Tugas Akhir yang dibuka untuk pendaftaran.</p>
    @endif
  </div>
</section>
