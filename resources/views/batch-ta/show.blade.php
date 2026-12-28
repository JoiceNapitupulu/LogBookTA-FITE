@extends('layouts.notion')

@section('title', $batchTa->nama)
@section('breadcrumb', 'Daftar TA / ' . $batchTa->nama)

@section('content')
@php
  $canManage = $batchTa->isManagedBy(auth()->user());
@endphp
<div class="d-flex flex-column gap-4">

  <!-- Header Ruang eCourse TA -->
  @include('batch-ta.partials.workspace-header', [
      'batchTa' => $batchTa,
      'activePage' => 'ringkasan',
      'heading' => $batchTa->nama,
      'subtitle' => e($batchTa->deskripsi ?: 'Ruang pelaksanaan Tugas Akhir terstruktur FITE Institut Teknologi Del.'),
      'extraBadges' => new \Illuminate\Support\HtmlString(
          '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">' . ($enrolledCount ?? 0) . ' Enrolled</span>' .
          '<span class="badge bg-primary-subtle text-primary border border-primary-subtle">' . $tugasAkhirList->count() . ' Kelompok TA</span>' .
          '<span class="badge bg-light text-secondary border">' . $topikList->count() . ' Topik Terdaftar</span>' .
          (($pendingUjianCount ?? 0) > 0
              ? '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">' . $pendingUjianCount . ' Ujian Menunggu Verifikasi</span>'
              : '')
      ),
      'metaLine' => new \Illuminate\Support\HtmlString(
          'Pengelola: <strong class="text-dark">' . e($batchTa->creator->name ?? 'Koordinator TA') . '</strong><span class="mx-1">&middot;</span>Diperbarui: <span class="text-dark">' . e($batchTa->updated_at?->format('d M Y, H:i') ?? '-') . '</span>'
      ),
  ])

  <!-- Bagian 0 (General): Enrollment Key Pendaftaran -->
  <div class="ecourse-section-card">
    <div class="px-3 px-md-4 py-3 d-flex align-items-center justify-content-between gap-2">
      <div class="d-flex align-items-center gap-2.5 min-w-0">
        <button
          type="button"
          class="ecourse-section-toggle js-section-toggle"
          data-target="section-general"
          aria-expanded="true"
          aria-controls="section-general"
          aria-label="Toggle Enrollment Key">
          <i class="bi bi-chevron-down"></i>
        </button>
        <div class="d-flex flex-wrap align-items-center gap-2 min-w-0">
          <h2 class="h6 fw-bold text-dark mb-0">Enrollment Key Pendaftaran</h2>
          @if ($batchTa->isBuka())
            <span class="badge bg-success-subtle text-success border border-success-subtle">Pendaftaran Aktif</span>
          @else
            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Arsip / Ditutup</span>
          @endif
        </div>
      </div>

      <button
        type="button"
        id="js-toggle-all-sections"
        class="btn btn-link btn-sm text-decoration-none p-0 flex-shrink-0"
        style="color: #0f4c81; font-weight: 500;"
        data-all-expanded="true">
        Tutup semua
      </button>
    </div>

    <div id="section-general" class="ecourse-section-body js-ecourse-section">
      <div class="px-3 px-md-4 pb-3 pt-1 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3"
           @if (! $batchTa->isBuka() && ! $canManage) style="cursor: not-allowed;" title="Pendaftaran ruang TA ini sudah ditutup" @endif>
        <p class="text-secondary small mb-0" @if (! $batchTa->isBuka()) style="cursor: not-allowed;" title="Pendaftaran ruang TA ini sudah ditutup" @endif>
          @if ($batchTa->isBuka())
            Ruang ini sedang dibuka. Mahasiswa TA dapat bergabung ke periode {{ $batchTa->tahun_ajaran }} menggunakan kunci akses berikut.
          @else
            Pendaftaran sudah ditutup.
          @endif
        </p>

        @if ($batchTa->isBuka())
          <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
            <div class="px-3 py-1.5 rounded bg-light border">
              <code id="detail-enroll-key" class="fw-bold text-dark fs-6">{{ $batchTa->enroll_key }}</code>
            </div>

            <button
              type="button"
              class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5 js-copy-key"
              data-copy-key="{{ $batchTa->enroll_key }}">
              <i class="bi bi-clipboard"></i>
              <span class="js-copy-label">Salin</span>
            </button>

            @if ($canManage)
              <form method="POST"
                    action="{{ route('koordinator.batch-ta.regenerate-key', $batchTa) }}"
                    class="m-0"
                    onsubmit="return confirm('Buat enrollment key baru? Key lama tidak akan berlaku lagi.');">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5">
                  <i class="bi bi-arrow-repeat"></i>
                  <span>Buat Ulang Key</span>
                </button>
              </form>

              <form method="POST"
                    action="{{ route('koordinator.batch-ta.update-status', $batchTa) }}"
                    class="m-0"
                    onsubmit="return confirm('Tutup pendaftaran ruang TA ini? Enrollment key akan dihapus.');">
                @csrf
                @method('PATCH')
                <input type="hidden" name="action" value="close">
                <button type="submit" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1.5">
                  <i class="bi bi-lock"></i>
                  <span>Tutup</span>
                </button>
              </form>
            @endif
          </div>
        @elseif ($canManage)
          <div class="flex-shrink-0">
            <form method="POST" action="{{ route('koordinator.batch-ta.update-status', $batchTa) }}" class="m-0">
              @csrf
              @method('PATCH')
              <input type="hidden" name="action" value="open">
              <button type="submit" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
                <i class="bi bi-unlock"></i>
                <span>Buka Pendaftaran</span>
              </button>
            </form>
          </div>
        @else
          <span class="btn btn-light btn-sm border text-secondary d-inline-flex align-items-center gap-1.5 flex-shrink-0"
                style="cursor: not-allowed; opacity: 0.75;"
                title="Pendaftaran ruang TA ini sudah ditutup"
                aria-disabled="true">
            <i class="bi bi-lock-fill"></i>
            <span>Sudah Ditutup</span>
          </span>
        @endif
      </div>
    </div>
  </div>

  <!-- Bagian 0B: Manajemen 4 Ronde Seleksi (Ronde 1-3 + Ronde Extra FIFO) -->
  <div class="ecourse-section-card">
    <div class="px-3 px-md-4 py-3 d-flex align-items-center justify-content-between gap-2">
      <div class="d-flex align-items-center gap-2.5 min-w-0">
        <button
          type="button"
          class="ecourse-section-toggle js-section-toggle"
          data-target="section-ronde"
          aria-expanded="true"
          aria-controls="section-ronde"
          aria-label="Toggle Manajemen Ronde">
          <i class="bi bi-chevron-down"></i>
        </button>
        <div class="d-flex flex-wrap align-items-center gap-2 min-w-0">
          <h2 class="h6 fw-bold text-dark mb-0">Manajemen 4 Ronde Seleksi</h2>
          <span class="badge {{ $batchTa->ronde_aktif === 'extra' ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : ($batchTa->activeCandidateOrder() ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-light text-secondary border') }}">
            {{ $batchTa->rondeLabel() }}
          </span>
        </div>
      </div>
      @if ($batchTa->ronde_selesai_at)
        <span class="text-secondary small text-nowrap">
          Batas: {{ $batchTa->ronde_selesai_at->format('d M Y, H:i') }}
        </span>
      @endif
    </div>

    <div id="section-ronde" class="ecourse-section-body js-ecourse-section border-top">
      <div class="px-3 px-md-4 py-3 d-flex flex-column gap-3">
        <p class="text-secondary small mb-0">
          Ronde 1-3 berdurasi standar 1 hari (24 jam) per ronde untuk meninjau kandidat dosen berurutan (#1, #2, #3).
          Ronde Extra (Gel. 4) berdurasi 1 jam dengan mekanisme FIFO (siapa cepat dia dapat) berdasarkan sisa kuota dosen.
        </p>

        @if ($canManage)
          <form method="POST" action="{{ route('koordinator.batch-ta.ronde.update', $batchTa) }}" class="row g-2 align-items-end">
            @csrf
            @method('PATCH')
            <div class="col-12 col-md-5">
              <label for="ronde_aktif" class="form-label small fw-semibold text-dark mb-1">Pilih Ronde Aktif</label>
              <select id="ronde_aktif" name="ronde_aktif" class="form-select form-select-sm" required>
                <option value="1" @selected((string) $batchTa->ronde_aktif === '1')>Ronde 1 (Kandidat #1 - 24 jam)</option>
                <option value="2" @selected((string) $batchTa->ronde_aktif === '2')>Ronde 2 (Kandidat #2 - 24 jam)</option>
                <option value="3" @selected((string) $batchTa->ronde_aktif === '3')>Ronde 3 (Kandidat #3 - 24 jam)</option>
                <option value="extra" @selected((string) $batchTa->ronde_aktif === 'extra')>Ronde Extra / Gel. 4 (FIFO - 1 jam)</option>
                <option value="ditutup" @selected((string) $batchTa->ronde_aktif === 'ditutup')>Tutup Seleksi Ronde</option>
              </select>
            </div>
            <div class="col-6 col-md-3">
              <label for="durasi_jam" class="form-label small fw-semibold text-dark mb-1">Durasi (Jam)</label>
              <input id="durasi_jam" type="number" name="durasi_jam" min="1" max="168" class="form-control form-control-sm" placeholder="Otomatis">
            </div>
            <div class="col-6 col-md-4 d-flex justify-content-md-end">
              <button type="submit" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
                <i class="bi bi-check2"></i>
                <span>Terapkan</span>
              </button>
            </div>
          </form>
        @endif
      </div>
    </div>
  </div>

  <!-- Bagian 0C: Kuota Bimbingan Dosen per Tahun Ajaran -->
  <div class="ecourse-section-card">
    <div class="px-3 px-md-4 py-3 d-flex align-items-center justify-content-between gap-2">
      <div class="d-flex align-items-center gap-2.5 min-w-0">
        <button
          type="button"
          class="ecourse-section-toggle js-section-toggle is-collapsed"
          data-target="section-kuota"
          aria-expanded="false"
          aria-controls="section-kuota"
          aria-label="Toggle Kuota Dosen">
          <i class="bi bi-chevron-down"></i>
        </button>
        <div class="min-w-0">
          <h2 class="h6 fw-bold text-dark mb-0">Kuota Dosen Pembimbing ({{ $batchTa->tahun_ajaran }})</h2>
          <p class="text-secondary small mb-0">Kuota berlaku khusus pada periode ini dan tidak bercampur dengan tahun ajaran lain.</p>
        </div>
      </div>
    </div>

    <div id="section-kuota" class="ecourse-section-body js-ecourse-section is-collapsed border-top">
      @if (isset($dosenList) && $dosenList->isNotEmpty())
        <form method="POST" action="{{ route('koordinator.batch-ta.quotas.update', $batchTa) }}">
          @csrf
          @method('PUT')
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
              <thead class="table-light">
                <tr>
                  <th class="py-2.5 px-3">Dosen</th>
                  <th class="py-2.5 px-3">Prodi</th>
                  <th class="py-2.5 px-3 text-center">Kuota Maks</th>
                  <th class="py-2.5 px-3 text-center">Terpakai</th>
                  <th class="py-2.5 px-3 text-center">Sisa Kuota</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($dosenList as $dosenItem)
                  @php
                    $quotaRow = ($dosenQuotas ?? collect())->get($dosenItem->id);
                    $kuotaMaks = $quotaRow?->kuota_maks;
                    $terpakai = $quotaRow ? $quotaRow->terpakai() : 0;
                    $sisaKuota = $quotaRow?->sisa_kuota;
                  @endphp
                  <tr>
                    <td class="px-3 py-2">
                      <span class="fw-semibold text-dark">{{ $dosenItem->user->name ?? '-' }}</span>
                      @if ($dosenItem->kode_dosen)
                        <span class="text-secondary small d-block font-monospace">{{ $dosenItem->kode_dosen }}</span>
                      @endif
                    </td>
                    <td class="px-3 py-2 text-nowrap text-secondary">{{ $dosenItem->prodi ?? '-' }}</td>
                    <td class="px-3 py-2 text-center" style="width: 130px;">
                      @if ($canManage)
                        <input type="number"
                               name="quotas[{{ $dosenItem->id }}]"
                               value="{{ $kuotaMaks }}"
                               min="0"
                               max="50"
                               placeholder="-"
                               class="form-control form-control-sm text-center mx-auto"
                               style="max-width: 90px;">
                      @else
                        <span>{{ $kuotaMaks ?? '-' }}</span>
                      @endif
                    </td>
                    <td class="px-3 py-2 text-center">{{ $quotaRow ? $terpakai : '-' }}</td>
                    <td class="px-3 py-2 text-center">
                      @if ($quotaRow)
                        <span class="badge {{ $sisaKuota > 0 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' }}">
                          {{ $sisaKuota }}
                        </span>
                      @else
                        <span class="text-secondary">-</span>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          @if ($canManage)
            <div class="px-3 px-md-4 py-2.5 border-top bg-light d-flex justify-content-end">
              <button type="submit" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
                <i class="bi bi-check2"></i>
                <span>Simpan</span>
              </button>
            </div>
          @endif
        </form>
      @else
        <div class="p-4 text-center text-secondary small">Belum ada data dosen terdaftar.</div>
      @endif
    </div>
  </div>

  <!-- Bagian 0D: Minimal Notula Disetujui per Tahap Seminar -->
  <div class="ecourse-section-card">
    <div class="px-3 px-md-4 py-3 d-flex align-items-center justify-content-between gap-2">
      <div class="d-flex align-items-center gap-2.5 min-w-0">
        <button
          type="button"
          class="ecourse-section-toggle js-section-toggle is-collapsed"
          data-target="section-min-notula"
          aria-expanded="false"
          aria-controls="section-min-notula"
          aria-label="Toggle Minimal Notula">
          <i class="bi bi-chevron-down"></i>
        </button>
        <div class="min-w-0">
          <h2 class="h6 fw-bold text-dark mb-0">Minimal Notula Bimbingan per Tahap Seminar</h2>
          <p class="text-secondary small mb-0">Syarat jumlah notula berstatus disetujui sebelum mahasiswa mengajukan Form Siap Maju.</p>
        </div>
      </div>
    </div>

    <div id="section-min-notula" class="ecourse-section-body js-ecourse-section is-collapsed border-top">
      <div class="px-3 px-md-4 py-3">
        <form method="POST" action="{{ route('koordinator.batch-ta.min-notula.update', $batchTa) }}" class="row g-2 align-items-end">
          @csrf
          @method('PATCH')
          <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold text-dark mb-1">Sempro</label>
            <input type="number" name="min_notula_sempro" min="0" max="50" class="form-control form-control-sm"
                   value="{{ $batchTa->minNotulaForStage(\App\Models\UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL) }}" @disabled(! $canManage)>
          </div>
          <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold text-dark mb-1">TA 1</label>
            <input type="number" name="min_notula_ta1" min="0" max="50" class="form-control form-control-sm"
                   value="{{ $batchTa->minNotulaForStage(\App\Models\UjianTa::JENIS_UJIAN_TA_1) }}" @disabled(! $canManage)>
          </div>
          <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold text-dark mb-1">Semhas</label>
            <input type="number" name="min_notula_semhas" min="0" max="50" class="form-control form-control-sm"
                   value="{{ $batchTa->minNotulaForStage(\App\Models\UjianTa::JENIS_UJIAN_SEMHAS) }}" @disabled(! $canManage)>
          </div>
          <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold text-dark mb-1">Sidang Akhir</label>
            <input type="number" name="min_notula_sidang" min="0" max="50" class="form-control form-control-sm"
                   value="{{ $batchTa->minNotulaForStage(\App\Models\UjianTa::JENIS_UJIAN_SIDANG_AKHIR) }}" @disabled(! $canManage)>
          </div>
          @if ($canManage)
            <div class="col-12 col-md-4 d-flex justify-content-md-end">
              <button type="submit" class="btn btn-dark btn-sm">Simpan</button>
            </div>
          @endif
        </form>
      </div>
    </div>
  </div>

  <!-- Bagian 1: Daftar Topik & Calon Dosen Pembimbing -->
  <div class="ecourse-section-card">
    <div class="px-3 px-md-4 py-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
      <div class="d-flex align-items-center gap-2.5 min-w-0">
        <button
          type="button"
          class="ecourse-section-toggle js-section-toggle"
          data-target="section-topik"
          aria-expanded="true"
          aria-controls="section-topik"
          aria-label="Toggle Daftar Topik">
          <i class="bi bi-chevron-down"></i>
        </button>
        <div class="min-w-0">
          <h2 class="h6 fw-bold text-dark mb-0">Daftar Topik &amp; Calon Dosen Pembimbing</h2>
          <p class="text-secondary small mb-0">{{ $topikList->count() }} topik terdaftar pada periode {{ $batchTa->tahun_ajaran }}</p>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2 flex-shrink-0">
        <a href="{{ route('koordinator.batch-ta.topik.index', $batchTa) }}" class="btn btn-link btn-sm text-decoration-none p-0 d-inline-flex align-items-center gap-1" style="color: #0f4c81; font-weight: 500;">
          <span>{{ $canManage ? 'Kelola Topik & Dospem' : 'Lihat Topik & Dospem' }}</span>
          <i class="bi bi-arrow-right"></i>
        </a>
      </div>
    </div>

    <div id="section-topik" class="ecourse-section-body js-ecourse-section border-top">
    @if ($topikList->isEmpty())
      <div class="p-4 text-center">
        <div class="mx-auto mb-2 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
          <i class="bi bi-lightbulb text-secondary fs-5"></i>
        </div>
        <p class="fw-semibold text-dark small mb-1">Belum ada topik pada ruang TA ini</p>
        <p class="text-secondary small mb-3">
          Daftar topik beserta calon dosen pembimbing untuk periode {{ $batchTa->tahun_ajaran }} akan ditampilkan di sini.
        </p>
        <a href="{{ route('koordinator.batch-ta.topik.index', $batchTa) }}" class="btn {{ $canManage ? 'btn-dark' : 'btn-outline-secondary' }} btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi {{ $canManage ? 'bi-lightbulb' : 'bi-eye' }}"></i>
          <span>{{ $canManage ? 'Kelola Topik & Dospem' : 'Lihat Topik & Dospem' }}</span>
        </a>
      </div>
    @else
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Judul Topik</th>
              <th class="py-2.5 px-3">Calon Dosen Pembimbing</th>
              <th class="py-2.5 px-3 text-end text-nowrap" style="width: 200px;">Proposal Masuk / Diterima</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($topikList as $topik)
              @php
                $assignedDosens = $topik->dosens && $topik->dosens->isNotEmpty()
                    ? $topik->dosens
                    : ($topik->dosen ? collect([$topik->dosen]) : collect());
              @endphp
              <tr>
                <td class="px-3 py-2.5" style="max-width: 380px;">
                  <p class="fw-semibold text-dark mb-0">{{ $topik->judul_topik }}</p>
                </td>
                <td class="px-3 py-2.5">
                  <div class="d-flex flex-column align-items-start gap-1">
                    @forelse ($assignedDosens as $dospem)
                      <span class="badge bg-light text-dark border fw-normal">
                        {{ $dospem->user->name ?? '-' }}
                      </span>
                    @empty
                      <span class="text-secondary small">-</span>
                    @endforelse
                  </div>
                </td>
                <td class="px-3 py-2.5 text-end text-nowrap">
                  <div class="d-inline-flex align-items-center justify-content-end gap-1.5">
                    <span class="badge bg-light text-dark border text-center" style="min-width: 74px; font-variant-numeric: tabular-nums;">{{ $topik->proposals_count ?? 0 }} Masuk</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle text-center" style="min-width: 84px; font-variant-numeric: tabular-nums;">{{ $topik->lolos_count ?? 0 }} Diterima</span>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
    </div>
  </div>

  <!-- Bagian 2: Daftar Kelompok & Mahasiswa Tugas Akhir -->
  <div class="ecourse-section-card">
    <div class="px-3 px-md-4 py-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
      <div class="d-flex align-items-center gap-2.5 min-w-0">
        <button
          type="button"
          class="ecourse-section-toggle js-section-toggle"
          data-target="section-kelompok"
          aria-expanded="true"
          aria-controls="section-kelompok"
          aria-label="Toggle Kelompok Tugas Akhir">
          <i class="bi bi-chevron-down"></i>
        </button>
        <div class="min-w-0">
          <h2 class="h6 fw-bold text-dark mb-0">Kelompok &amp; Mahasiswa Tugas Akhir ({{ $batchTa->tahun_ajaran }})</h2>
          <p class="text-secondary small mb-0">{{ $tugasAkhirList->count() }} kelompok aktif &middot; rekap pembimbing dan capaian bimbingan</p>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2 flex-shrink-0">
        <a href="{{ route('koordinator.batch-ta.monitoring.index', $batchTa) }}" class="btn btn-link btn-sm text-decoration-none p-0 d-inline-flex align-items-center gap-1" style="color: #0f4c81; font-weight: 500;">
          <span>Monitoring Kelompok TA</span>
          <i class="bi bi-arrow-right"></i>
        </a>
      </div>
    </div>

    <div id="section-kelompok" class="ecourse-section-body js-ecourse-section border-top">
    @if ($tugasAkhirList->isEmpty())
      <div class="p-4 text-center">
        <div class="mx-auto mb-2 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
          <i class="bi bi-people text-secondary fs-5"></i>
        </div>
        <p class="fw-semibold text-dark small mb-1">Belum ada kelompok Tugas Akhir yang disetujui</p>
        <p class="text-secondary small mb-3">
          Kelompok mahasiswa pada periode {{ $batchTa->tahun_ajaran }} akan muncul otomatis di sini setelah Proposal Topik disetujui calon dosen pembimbing.
        </p>
        <a href="{{ route('koordinator.batch-ta.monitoring.index', $batchTa) }}" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-diagram-3"></i>
          <span>Monitoring Kelompok TA</span>
        </a>
      </div>
    @else
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Mahasiswa</th>
              <th class="py-2.5 px-3">Judul Tugas Akhir</th>
              <th class="py-2.5 px-3">Dosen Pembimbing</th>
              <th class="py-2.5 px-3">Status</th>
              <th class="py-2.5 px-3 text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($tugasAkhirList as $ta)
              @php
                $members = ($ta->anggota && $ta->anggota->isNotEmpty()
                  ? $ta->anggota
                  : ($ta->mahasiswa ? collect([$ta->mahasiswa]) : collect()))->values();
                $supervisors = collect([
                    $ta->pembimbing1?->user?->name,
                    $ta->pembimbing2?->user?->name,
                ])->filter()->values();
                $statusDisplay = match ($ta->status) {
                    'selesai' => ['label' => 'Selesai', 'class' => 'bg-success-subtle text-success border border-success-subtle'],
                    'sidang_akhir' => ['label' => 'Sidang Akhir', 'class' => 'bg-primary-subtle text-primary border border-primary-subtle'],
                    'seminar_ta' => ['label' => 'Seminar TA', 'class' => 'bg-info-subtle text-info-emphasis border border-info-subtle'],
                    'sempro' => ['label' => 'Sempro', 'class' => 'bg-info-subtle text-info-emphasis border border-info-subtle'],
                    'revisi' => ['label' => 'Revisi', 'class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
                    'pengerjaan' => ['label' => 'Pengerjaan', 'class' => 'bg-light text-dark border'],
                    default => ['label' => ucwords(str_replace('_', ' ', $ta->status)), 'class' => 'bg-light text-secondary border'],
                };
              @endphp
              <tr>
                <td class="px-3 py-2.5 text-nowrap">
                  <div class="d-flex flex-column gap-1">
                    @foreach ($members as $member)
                      <div>
                        <span class="font-monospace text-secondary me-1">{{ $member->nim }}</span>
                        <span class="text-dark fw-medium">{{ $member->user->name ?? '-' }}</span>
                      </div>
                    @endforeach
                  </div>
                </td>
                <td class="px-3 py-2.5" style="min-width: 260px; max-width: 380px;">
                  <a href="{{ route('koordinator.batch-ta.monitoring.show', ['batchTa' => $batchTa->id, 'tugasAkhir' => $ta->id]) }}"
                     class="fw-semibold text-decoration-none d-block"
                     style="color: #0f4c81;">
                    {{ $ta->judul }}
                  </a>
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <div class="d-flex flex-column gap-1">
                    @forelse ($supervisors as $supervisor)
                      <span class="text-dark fw-medium">{{ $supervisor }}</span>
                    @empty
                      <span class="text-secondary">-</span>
                    @endforelse
                  </div>
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <span class="badge {{ $statusDisplay['class'] }} fw-medium">
                    {{ $statusDisplay['label'] }}
                  </span>
                </td>
                <td class="px-3 py-2.5 text-end text-nowrap">
                  <a href="{{ route('koordinator.batch-ta.monitoring.show', ['batchTa' => $batchTa->id, 'tugasAkhir' => $ta->id]) }}"
                     class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center justify-content-center"
                     style="width: 30px; height: 30px; padding: 0;"
                     title="View Detail"
                     aria-label="View Detail">
                    <i class="bi bi-eye"></i>
                  </a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
    </div>
  </div>

  <!-- Bagian 3: Daftar Mahasiswa Enrolled -->
  <div class="ecourse-section-card">
    <div class="px-3 px-md-4 py-3 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-2">
      <div class="d-flex align-items-center gap-2.5 min-w-0">
        <button
          type="button"
          class="ecourse-section-toggle js-section-toggle"
          data-target="section-enrolled"
          aria-expanded="true"
          aria-controls="section-enrolled"
          aria-label="Toggle Mahasiswa Enrolled">
          <i class="bi bi-chevron-down"></i>
        </button>
        <div class="min-w-0">
          <h2 class="h6 fw-bold text-dark mb-0">Daftar Mahasiswa Enrolled ({{ $batchTa->tahun_ajaran }})</h2>
          <p class="text-secondary small mb-0">
            {{ $enrolledCount }} peserta terdaftar pada ruang TA ini
          </p>
        </div>
      </div>
    </div>

    <div id="section-enrolled" class="ecourse-section-body js-ecourse-section border-top">
    @if ($enrolledStudents->isEmpty())
      <div class="p-4 text-center">
        <div class="mx-auto mb-2 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
          <i class="bi bi-person-check text-secondary fs-5"></i>
        </div>
        <p class="fw-semibold text-dark small mb-1">Belum ada mahasiswa yang melakukan enrollment</p>
        <p class="text-secondary small mb-0">
          Mahasiswa TA yang bergabung ke ruang ini menggunakan enrollment key akan tampil di daftar peserta ini.
        </p>
      </div>
    @else
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Mahasiswa &amp; NIM</th>
              <th class="py-2.5 px-3">Program Studi</th>
              <th class="py-2.5 px-3">Waktu Enroll</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($enrolledStudents as $item)
              @php
                $mhs = $item->mahasiswa;
              @endphp
              <tr>
                <td class="px-3 py-2.5">
                  <p class="fw-semibold text-dark mb-0">{{ $mhs->user->name ?? '-' }}</p>
                  <span class="text-secondary small font-monospace">{{ $mhs->nim }}</span>
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <span class="text-dark">{{ $mhs->prodi }}</span>
                  @if ($mhs->angkatan)
                    <span class="text-secondary small d-block">Angkatan {{ $mhs->angkatan }}</span>
                  @endif
                </td>
                <td class="px-3 py-2.5 text-nowrap text-secondary">
                  {{ $item->enrolled_at ? \Illuminate\Support\Carbon::parse($item->enrolled_at)->format('d M Y, H:i') : '-' }}
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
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

    const sections = Array.from(document.querySelectorAll('.js-ecourse-section'));
    const toggleButtons = Array.from(document.querySelectorAll('.js-section-toggle'));
    const toggleAllBtn = document.getElementById('js-toggle-all-sections');

    function syncToggleAllLabel() {
      if (!toggleAllBtn) return;
      const anyExpanded = sections.some(function (sec) {
        return !sec.classList.contains('is-collapsed');
      });
      toggleAllBtn.setAttribute('data-all-expanded', anyExpanded ? 'true' : 'false');
      toggleAllBtn.textContent = anyExpanded ? 'Tutup semua' : 'Buka semua';
    }

    toggleButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const targetId = btn.getAttribute('data-target');
        const target = targetId ? document.getElementById(targetId) : null;
        if (!target) return;

        const isCollapsed = target.classList.toggle('is-collapsed');
        btn.classList.toggle('is-collapsed', isCollapsed);
        btn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
        syncToggleAllLabel();
      });
    });

    if (toggleAllBtn) {
      toggleAllBtn.addEventListener('click', function () {
        const shouldCollapse = toggleAllBtn.getAttribute('data-all-expanded') === 'true';
        sections.forEach(function (sec) {
          sec.classList.toggle('is-collapsed', shouldCollapse);
        });
        toggleButtons.forEach(function (btn) {
          btn.classList.toggle('is-collapsed', shouldCollapse);
          btn.setAttribute('aria-expanded', shouldCollapse ? 'false' : 'true');
        });
        syncToggleAllLabel();
      });
    }
  });
</script>
@endpush
