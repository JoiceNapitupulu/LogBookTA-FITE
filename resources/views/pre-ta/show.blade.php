@extends('layouts.notion')

@section('title', $stage['full_title'] . ' - Pre-TA')
@section('breadcrumb', 'Kelola TA / ' . $stage['title'])

@section('content')
@php
  $latestUjian = $stage['latest_ujian'];
  $badgeClass = match ($stage['status']) {
      'selesai' => 'bg-success text-white',
      'proses' => 'bg-primary-subtle text-primary border border-primary-subtle',
      default => 'bg-light text-secondary border',
  };
  $badgeIcon = match ($stage['status']) {
      'selesai' => 'bi-check-circle-fill',
      'proses' => 'bi-clock-history',
      default => 'bi-circle',
  };
  $canRegister = $stage['status'] !== 'selesai'
      && (
          $latestUjian === null
          || $latestUjian->status_dokumen === 'berkas_kurang'
          || $latestUjian->status_persetujuan_pembimbing === 'tidak_diizinkan'
          || $latestUjian->status_ujian === 'tidak_lulus'
      );
  $isInCooldown = $latestUjian
      && $latestUjian->status_persetujuan_pembimbing === 'tidak_diizinkan'
      && $latestUjian->pengajuan_ulang_setelah?->isFuture();
@endphp

<div class="d-flex flex-column gap-4">

  {{-- Internal Navbar Kelola TA | Progres TA --}}
  <div class="card shadow-sm border-light-subtle">
    <div class="card-body py-2.5 px-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
      <ul class="nav nav-pills gap-1.5">
        <li class="nav-item">
          <a href="{{ route('dashboard', ['tab' => 'kelola']) }}"
             class="nav-link btn-sm py-1.5 px-3 d-inline-flex align-items-center gap-2 fw-semibold active bg-dark text-white">
            <i class="bi bi-grid-1x2"></i>
            <span>Kelola TA</span>
          </a>
        </li>
        <li class="nav-item">
          <a href="{{ route('dashboard', ['tab' => 'progres']) }}"
             class="nav-link btn-sm py-1.5 px-3 d-inline-flex align-items-center gap-2 fw-semibold text-secondary bg-light">
            <i class="bi bi-list-check"></i>
            <span>Progres TA</span>
          </a>
        </li>
      </ul>

      <div class="d-flex flex-wrap align-items-center gap-1.5">
        @foreach ($formalStages as $item)
          <a href="{{ $item['url'] }}"
             class="btn btn-sm {{ $item['slug'] === $stage['slug'] ? 'btn-dark' : 'btn-outline-secondary' }}">
            {{ $item['title'] }}
          </a>
        @endforeach
      </div>
    </div>
  </div>

  {{-- Header Detail Tahap --}}
  <div class="card shadow-sm border-light-subtle">
    <div class="card-body p-3 p-md-4">
      <div class="d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-3">
        <div>
          <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="badge bg-light text-dark border">Tahap Formal {{ $stage['order'] }} dari 4</span>
            <span class="badge {{ $badgeClass }} d-inline-flex align-items-center gap-1">
              <i class="bi {{ $badgeIcon }}"></i>
              <span>Status: {{ $stage['status_label'] }}</span>
            </span>
            @if ($tugasAkhir->batchTa)
              <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                {{ $tugasAkhir->batchTa->nama }}
              </span>
            @endif
            <span class="badge bg-light text-secondary border">{{ $stage['bab_range_label'] }}</span>
          </div>
          <h1 class="h4 fw-bold text-dark mb-1">{{ $stage['full_title'] }}</h1>
          <p class="text-secondary small mb-3">{{ $stage['description'] }}</p>

          <div class="p-3 rounded bg-light border small">
            <div class="fw-semibold text-dark mb-1">{{ $tugasAkhir->judul }}</div>
            <div class="d-flex flex-wrap gap-3 text-secondary">
              <span>Pembimbing 1: <strong class="text-dark">{{ $tugasAkhir->pembimbing1->user->name ?? '-' }}</strong></span>
              <span>Pembimbing 2: <strong class="text-dark">{{ $tugasAkhir->pembimbing2->user->name ?? '-' }}</strong></span>
            </div>
          </div>
        </div>

        <a href="{{ route('dashboard', ['tab' => 'kelola']) }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5 shrink-0">
          <i class="bi bi-arrow-left"></i>
          <span>Kembali ke Kelola TA</span>
        </a>
      </div>
    </div>
  </div>

  {{-- Konten Utama (Satu Pintu: Status + Form Daftar / Revisi) & Modul Pendukung --}}
  <div class="row g-4">
    <div class="col-12 col-lg-8">
      <div class="card shadow-sm border-light-subtle h-100">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between gap-2">
          <div>
            <h2 class="h6 fw-bold text-dark mb-0">Pelaksanaan &amp; Berkas {{ $stage['doc_label'] }}</h2>
            <p class="text-secondary small mb-0">Pantau status tahapan, kelola pendaftaran, dan unggah perbaikan revisi langsung di halaman ini.</p>
          </div>
          <span class="badge bg-light text-dark border text-nowrap">{{ $stage['ujian_count'] }} Pengajuan</span>
        </div>

        <div class="card-body p-3 p-md-4 d-flex flex-column gap-4">

          {{-- Ringkasan 4 Langkah Tahap Ini (Bila sudah ada pengajuan) --}}
          @if ($latestUjian)
            <div class="row g-3">
              <div class="col-12 col-sm-6">
                <div class="p-3 rounded border bg-light h-100">
                  <span class="d-block text-secondary small mb-1">1. Form Siap Maju (Pembimbing)</span>
                  <strong class="text-dark">
                    @if ($latestUjian->status_persetujuan_pembimbing === 'diizinkan')
                      Diizinkan
                    @elseif ($latestUjian->status_persetujuan_pembimbing === 'tidak_diizinkan')
                      Belum Diizinkan
                    @else
                      Menunggu Persetujuan
                    @endif
                  </strong>
                  @if ($latestUjian->catatan_persetujuan_pembimbing)
                    <div class="small text-secondary mt-1">{{ $latestUjian->catatan_persetujuan_pembimbing }}</div>
                  @endif
                </div>
              </div>

              <div class="col-12 col-sm-6">
                <div class="p-3 rounded border bg-light h-100">
                  <span class="d-block text-secondary small mb-1">2. Verifikasi Berkas (Koordinator)</span>
                  <strong class="text-dark">
                    @if ($latestUjian->status_dokumen === 'berkas_lengkap')
                      Lengkap &amp; Valid
                    @elseif ($latestUjian->status_dokumen === 'berkas_kurang')
                      Berkas Kurang
                    @else
                      Menunggu Verifikasi
                    @endif
                  </strong>
                  @if ($latestUjian->catatan_verifikasi_ta)
                    <div class="small text-secondary mt-1">{{ $latestUjian->catatan_verifikasi_ta }}</div>
                  @endif
                </div>
              </div>

              <div class="col-12 col-sm-6">
                <div class="p-3 rounded border bg-light h-100">
                  <span class="d-block text-secondary small mb-1">3. Jadwal &amp; Ruangan (BAAK)</span>
                  <strong class="text-dark">
                    @if ($latestUjian->tanggal_ujian)
                      {{ $latestUjian->tanggal_ujian->format('d M Y') }}
                      @if ($latestUjian->jam_mulai)
                        · {{ substr((string) $latestUjian->jam_mulai, 0, 5) }}{{ $latestUjian->jam_selesai ? ' - ' . substr((string) $latestUjian->jam_selesai, 0, 5) : '' }}
                      @endif
                    @else
                      Belum Dijadwalkan
                    @endif
                  </strong>
                  @if ($latestUjian->ruangan || $latestUjian->link_zoom)
                    <div class="small text-secondary mt-1">
                      {{ $latestUjian->ruangan ?: 'Daring' }}
                      @if ($latestUjian->link_zoom)
                        · <a href="{{ $latestUjian->link_zoom }}" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-none">Tautan Zoom</a>
                      @endif
                    </div>
                  @endif
                </div>
              </div>

              <div class="col-12 col-sm-6">
                <div class="p-3 rounded border bg-light h-100">
                  <span class="d-block text-secondary small mb-1">4. Hasil Ujian</span>
                  <strong class="text-dark">
                    @if (in_array($latestUjian->status_ujian, ['lulus', 'revisi', 'tidak_lulus'], true))
                      {{ $latestUjian->hasil_ujian_label }}
                    @else
                      <span class="text-capitalize">{{ str_replace('_', ' ', (string) ($latestUjian->status_ujian ?? 'diajukan')) }}</span>
                    @endif
                  </strong>
                </div>
              </div>
            </div>

            {{-- Dewan Penguji & Berkas Terkirim --}}
            <div class="border rounded p-3 small d-flex flex-column gap-3">
              <div class="row g-2">
                <div class="col-12 col-sm-6">
                  <span class="text-secondary d-block">Penguji 1</span>
                  <strong class="text-dark">{{ $latestUjian->penguji1->user->name ?? '-' }}</strong>
                </div>
                <div class="col-12 col-sm-6">
                  <span class="text-secondary d-block">Penguji 2</span>
                  <strong class="text-dark">{{ $latestUjian->penguji2->user->name ?? '-' }}</strong>
                </div>
              </div>

              <div class="pt-2 border-top d-flex flex-wrap align-items-center gap-2">
                <span class="text-secondary fw-semibold me-1">Berkas Terkirim:</span>
                @if ($latestUjian->file_persyaratan)
                  <a href="{{ asset('storage/' . $latestUjian->file_persyaratan) }}" target="_blank" class="btn btn-outline-dark btn-sm py-0.5 px-2">
                    <i class="bi bi-file-earmark-pdf text-danger me-1"></i>Naskah Utama
                  </a>
                @endif
                @if ($latestUjian->link_artefak)
                  <a href="{{ $latestUjian->link_artefak }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm py-0.5 px-2">
                    <i class="bi bi-folder2-open me-1"></i>Folder Artefak
                  </a>
                @endif
                @if ($latestUjian->file_bukti_plagiarisme)
                  <a href="{{ asset('storage/' . $latestUjian->file_bukti_plagiarisme) }}" target="_blank" class="btn btn-outline-secondary btn-sm py-0.5 px-2">
                    <i class="bi bi-shield-check me-1"></i>Bukti Similarity / AI
                  </a>
                @endif
              </div>
            </div>
          @endif

          {{-- Kondisi 1: Tahap Sudah Selesai --}}
          @if ($stage['status'] === 'selesai')
            <div class="alert alert-success d-flex align-items-start gap-2.5 small mb-0" role="status">
              <i class="bi bi-check-circle-fill fs-5 flex-shrink-0"></i>
              <div>
                <strong class="d-block">Tahap {{ $stage['full_title'] }} telah selesai.</strong>
                <span>
                  @if ($latestUjian?->tanggal_ujian)
                    Dinyatakan lulus pada {{ $latestUjian->tanggal_ujian->format('d M Y') }}.
                  @else
                    Seluruh kewajiban pada tahap ini telah diselesaikan.
                  @endif
                  @if ($latestUjian?->status_revisi === 'revisi_disetujui')
                    Perbaikan revisi pasca-ujian telah disetujui oleh Dosen Penguji.
                  @endif
                </span>
              </div>
            </div>

          {{-- Kondisi 2: Menunggu Revisi Pasca-Ujian (Minor / Mayor) --}}
          @elseif ($latestUjian && $latestUjian->status_revisi === 'menunggu_revisi')
            <div class="border border-warning-subtle rounded p-3 bg-warning-subtle/20 d-flex flex-column gap-3">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                  <h3 class="h6 fw-bold text-dark mb-0">Unggah Perbaikan Revisi {{ $stage['full_title'] }}</h3>
                  <p class="small text-secondary mb-0">Tindak lanjuti catatan revisi penguji dan unggah berkas perbaikan untuk diverifikasi.</p>
                </div>
                <span class="badge {{ $latestUjian->tingkat_revisi === 'mayor' ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}">
                  {{ $latestUjian->tingkat_revisi === 'mayor' ? 'Perbaikan Mayor' : 'Perbaikan Minor' }}
                </span>
              </div>

              @if ($latestUjian->catatan_revisi_penguji)
                <div class="p-2.5 rounded bg-white border small">
                  <strong class="text-dark d-block mb-0.5">Catatan Penguji:</strong>
                  <span class="text-secondary">{{ $latestUjian->catatan_revisi_penguji }}</span>
                </div>
              @endif

              @if ($latestUjian->file_revisi_mahasiswa || $latestUjian->link_revisi_mahasiswa)
                <div class="d-flex flex-wrap align-items-center gap-2 small">
                  <span class="fw-semibold text-dark">Perbaikan telah dikirim dan menunggu persetujuan Dosen Penguji.</span>
                  @if ($latestUjian->file_revisi_mahasiswa)
                    <a href="{{ asset('storage/' . $latestUjian->file_revisi_mahasiswa) }}" target="_blank" class="btn btn-outline-dark btn-sm py-0.5 px-2">
                      <i class="bi bi-file-earmark-arrow-down me-1"></i>Lihat Berkas
                    </a>
                  @endif
                  @if ($latestUjian->link_revisi_mahasiswa)
                    <a href="{{ $latestUjian->link_revisi_mahasiswa }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm py-0.5 px-2">
                      <i class="bi bi-box-arrow-up-right me-1"></i>Buka Tautan
                    </a>
                  @endif
                </div>
              @else
                <form action="{{ route('ujian.revisi.store', $latestUjian) }}" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-3 small">
                  @csrf
                  <div>
                    <label class="form-label fw-semibold text-dark mb-1">Unggah Berkas Revisi (PDF / DOCX / ZIP, maks 50MB)</label>
                    <input type="file" name="file_revisi_mahasiswa" accept=".pdf,.docx,.zip" class="form-control form-control-sm">
                    @error('file_revisi_mahasiswa')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                  </div>
                  <div>
                    <label class="form-label fw-semibold text-dark mb-1">Atau Tautkan Dokumen Perbaikan (Google Drive / OneDrive)</label>
                    <input type="url" name="link_revisi_mahasiswa" value="{{ old('link_revisi_mahasiswa') }}" placeholder="https://drive.google.com/..." class="form-control form-control-sm">
                    @error('link_revisi_mahasiswa')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                  </div>
                  <div>
                    <button type="submit" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
                      <i class="bi bi-send"></i>
                      <span>Kirim Perbaikan ke Penguji</span>
                    </button>
                  </div>
                </form>
              @endif
            </div>

          {{-- Kondisi 3: Bisa Daftar / Kirim Ulang --}}
          @elseif ($canRegister)
            @if (! $previousStageCompleted)
              <div class="alert alert-light border d-flex align-items-start gap-2.5 small mb-0" role="status">
                <i class="bi bi-lock text-secondary fs-5 flex-shrink-0"></i>
                <div>
                  <strong class="d-block text-dark">Tahap belum terbuka</strong>
                  <span class="text-secondary">Selesaikan tahap <strong>{{ $previousStageTitle }}</strong> terlebih dahulu sebelum mendaftar {{ $stage['full_title'] }}.</span>
                </div>
              </div>
            @else
              <div class="border rounded p-3 p-md-4 bg-white">
                <h3 class="h6 fw-bold text-dark mb-1">
                  @if ($latestUjian && $latestUjian->status_persetujuan_pembimbing === 'tidak_diizinkan')
                    Pengajuan Ulang {{ $stage['full_title'] }} · Batch {{ ($latestUjian->batch_pengajuan ?? 1) + 1 }}
                  @elseif ($latestUjian && $latestUjian->status_dokumen === 'berkas_kurang')
                    Perbaikan Berkas {{ $stage['full_title'] }}
                  @elseif ($latestUjian && $latestUjian->status_ujian === 'tidak_lulus')
                    Pendaftaran Ulang {{ $stage['full_title'] }}
                  @else
                    Form Pendaftaran {{ $stage['full_title'] }}
                  @endif
                </h3>
                <p class="text-secondary small mb-3">
                  Lengkapi naskah utama, tautan folder artefak eksternal (untuk file besar/video), dan bukti pemeriksaan similarity/AI.
                </p>

                <form action="{{ route('ujian.store') }}" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-3 small">
                  @csrf
                  <input type="hidden" name="tugas_akhir_id" value="{{ $tugasAkhir->id }}">
                  <input type="hidden" name="jenis_ujian" value="{{ $stage['jenis_ujian'] }}">

                  <div>
                    <label class="form-label fw-semibold text-dark mb-1">
                      Naskah Utama ({{ $stage['doc_label'] }} — PDF) <span class="text-danger">*</span>
                    </label>
                    <input type="file" name="file_persyaratan" required accept=".pdf,.zip,.rar" class="form-control form-control-sm">
                    <div class="form-text">Format PDF (maks 35MB). File ZIP/RAR juga tetap didukung bila diperlukan.</div>
                    @error('file_persyaratan')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                  </div>

                  <div>
                    <label class="form-label fw-semibold text-dark mb-1">
                      Link Folder Artefak (Google Drive / OneDrive)
                    </label>
                    <input type="url" name="link_artefak" value="{{ old('link_artefak') }}" placeholder="https://drive.google.com/drive/folders/..." class="form-control form-control-sm">
                    <div class="form-text">Berisi berkas pendukung (.docx, .bib, referensi, slide, video presentasi/demo, paper/poster) sesuai Lampiran A.</div>
                    @error('link_artefak')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                  </div>

                  <div>
                    <label class="form-label fw-semibold text-dark mb-1">
                      Bukti Cek Similarity / AI Detector (PDF, Opsional)
                    </label>
                    <input type="file" name="file_bukti_plagiarisme" accept=".pdf" class="form-control form-control-sm">
                    <div class="form-text">Diverifikasi manual oleh Koordinator TA (batas Turnitin &amp; AI detector sesuai pedoman).</div>
                    @error('file_bukti_plagiarisme')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                  </div>

                  <div class="form-check pt-1">
                    <input class="form-check-input" type="checkbox" name="konfirmasi_persetujuan_pembimbing" value="1" id="konfirmasi_persetujuan_pembimbing" required>
                    <label class="form-check-label text-secondary" for="konfirmasi_persetujuan_pembimbing">
                      Saya menyatakan naskah dan artefak sudah siap diajukan untuk persetujuan Form Siap Maju Dosen Pembimbing.
                    </label>
                    @error('konfirmasi_persetujuan_pembimbing')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                  </div>

                  <div class="pt-1">
                    <button type="submit" @disabled($isInCooldown) class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
                      <i class="bi bi-send"></i>
                      <span>Kirim Pendaftaran {{ $stage['title'] }}</span>
                    </button>
                    @if ($isInCooldown)
                      <span class="text-danger small ms-2">
                        Dapat mengajukan ulang setelah {{ $latestUjian->pengajuan_ulang_setelah->format('d M Y H:i') }}.
                      </span>
                    @endif
                  </div>
                </form>
              </div>
            @endif

          {{-- Kondisi 4: Sudah daftar dan sedang diproses / terjadwal --}}
          @else
            <div class="alert alert-info d-flex align-items-start gap-2.5 small mb-0" role="status">
              <i class="bi bi-info-circle-fill fs-5 flex-shrink-0"></i>
              <div>
                <strong class="d-block text-dark">Pengajuan {{ $stage['full_title'] }} sedang berjalan</strong>
                <span class="text-secondary">{{ $stage['summary'] }}</span>
              </div>
            </div>
          @endif

        </div>
      </div>
    </div>

    {{-- Kolom Kanan: Modul Pendukung Terkait --}}
    <div class="col-12 col-lg-4">
      <div class="card shadow-sm border-light-subtle h-100">
        <div class="card-header bg-white py-3">
          <h2 class="h6 fw-bold text-dark mb-0">Modul Pendukung Terkait</h2>
        </div>
        <div class="card-body p-3 d-flex flex-column gap-3">
          <div>
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="small fw-semibold text-secondary">Logbook Bab Terkait ({{ $stage['bab_range_label'] }})</span>
              <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">
                {{ $stage['logbook_approved'] }}/{{ $stage['logbook_total'] }} disetujui
              </span>
            </div>
            <div class="d-flex flex-wrap gap-2">
              @foreach ($stage['related_babs'] as $bab)
                <a href="{{ route('logbook.index', ['bab' => $bab]) }}" class="btn btn-outline-dark btn-sm">
                  <i class="bi bi-journal-text me-1"></i>{{ $bab }}
                </a>
              @endforeach
            </div>
          </div>

          <div class="pt-3 border-top d-flex flex-column gap-2">
            <a href="{{ route('logbook.index') }}" class="btn btn-light border btn-sm d-inline-flex align-items-center justify-content-between">
              <span>Buka Semua Logbook</span>
              <i class="bi bi-arrow-right"></i>
            </a>
            <a href="{{ route('bimbingan.index') }}" class="btn btn-light border btn-sm d-inline-flex align-items-center justify-content-between">
              <span>Ajukan Janji Bimbingan</span>
              <i class="bi bi-arrow-right"></i>
            </a>
            <a href="{{ route('ujian.index') }}" class="btn btn-light border btn-sm d-inline-flex align-items-center justify-content-between">
              <span>Riwayat Semua Ujian</span>
              <i class="bi bi-arrow-right"></i>
            </a>
            <a href="{{ route('tugas-akhir.perubahan.index') }}" class="btn btn-light border btn-sm d-inline-flex align-items-center justify-content-between">
              <span>Ajukan Perubahan TA</span>
              <i class="bi bi-arrow-right"></i>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>

</div>
@endsection
