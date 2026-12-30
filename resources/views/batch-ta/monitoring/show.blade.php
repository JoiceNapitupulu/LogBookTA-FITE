@extends('layouts.app')

@section('title', 'Detail Kelompok TA - ' . $batchTa->nama)
@section('breadcrumb', 'Daftar TA / ' . $batchTa->nama . ' / Detail Kelompok TA')

@section('content')
<div class="d-flex flex-column gap-4">

  <!-- Header Ruang TA -->
  @include('batch-ta.partials.workspace-header', [
      'batchTa' => $batchTa,
      'activePage' => 'monitoring',
      'heading' => 'Detail Progres & Logbook Kelompok TA',
      'subtitle' => 'Tinjau capaian tahap formal dan riwayat logbook bimbingan kelompok pada ruang <strong>' . e($batchTa->nama) . '</strong>.',
  ])

  <!-- Baris Navigasi Kembali & Status Akses Pembimbing -->
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
    <a href="{{ route('koordinator.batch-ta.monitoring.index', $batchTa) }}"
       class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5 align-self-start">
      <i class="bi bi-arrow-left"></i>
      <span>Kembali</span>
    </a>

    <div class="d-flex flex-wrap align-items-center gap-2">
      @if ($isPembimbingKelompok)
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1.5 d-inline-flex align-items-center gap-1">
          <i class="bi bi-person-check-fill"></i>
          <span>Bimbingan Anda</span>
        </span>
        <a href="{{ route('logbook.index') }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-journal-check"></i>
          <span>Logbook</span>
        </a>
        <a href="{{ route('ujian.index') }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5">
          <i class="bi bi-mortarboard"></i>
          <span>Form Siap Maju</span>
        </a>
      @else
        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1.5 d-inline-flex align-items-center gap-1">
          <i class="bi bi-eye"></i>
          <span>Hanya Lihat (Bukan Bimbingan Anda)</span>
        </span>
      @endif
    </div>
  </div>

  @if (! $isPembimbingKelompok)
    <div class="alert alert-light border border-secondary-subtle d-flex align-items-start gap-2.5 mb-0 py-2.5 px-3" role="alert">
      <i class="bi bi-eye text-secondary fs-6 flex-shrink-0 mt-0.5"></i>
      <div class="small text-secondary">
        <strong class="text-dark">Mode Hanya Lihat (View-Only):</strong>
        Anda bukan dosen pembimbing kelompok Tugas Akhir ini, sehingga hanya dapat melihat tahapan progres TA kelompok ini.
      </div>
    </div>
  @endif

  <!-- Identitas Kelompok & Tim Pembimbing -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-body p-3 p-md-4">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        @if ($tugasAkhir->kode_ta)
          <span class="badge bg-dark text-white font-monospace">{{ $tugasAkhir->kode_ta }}</span>
        @endif
        <span class="badge bg-light text-dark border">{{ $tugasAkhir->prodi }}</span>
        <span class="badge bg-light text-dark border">TA {{ $tugasAkhir->tahun_ajaran }}</span>
        @if ($tugasAkhir->previousTugasAkhir)
          <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
            Carry-Over dari {{ $tugasAkhir->previousTugasAkhir->kode_ta ?? ('TA #' . $tugasAkhir->previousTugasAkhir->id) }}
          </span>
        @endif
        @if ($tugasAkhir->isMengulang())
          <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Mengulang (Read-Only)</span>
        @elseif ($tugasAkhir->status === 'selesai')
          <span class="badge bg-success-subtle text-success border border-success-subtle">
            Selesai
          </span>
        @else
          <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle text-uppercase">
            {{ str_replace('_', ' ', $tugasAkhir->status) }}
          </span>
        @endif
      </div>

      <h2 class="h5 fw-bold text-dark mb-3">{{ $tugasAkhir->judul }}</h2>

      <div class="row g-3 pt-3 border-top">
        <div class="col-12 col-lg-6">
          <span class="text-secondary text-uppercase fw-semibold d-block mb-1.5" style="font-size: 11px; letter-spacing: 0.4px;">
            Anggota Kelompok ({{ $members->count() }} Mahasiswa)
          </span>
          <div class="d-flex flex-wrap gap-1.5">
            @foreach ($members as $member)
              <span class="badge bg-light text-dark border fw-normal py-1.5 px-2">
                <span class="fw-semibold">{{ $member->user->name ?? '-' }}</span>
                <span class="text-secondary">({{ $member->nim }})</span>
              </span>
            @endforeach
          </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
          <span class="text-secondary text-uppercase fw-semibold d-block mb-1" style="font-size: 11px; letter-spacing: 0.4px;">
            Dosen Pembimbing 1
          </span>
          <p class="fw-semibold text-dark small mb-0">{{ $tugasAkhir->pembimbing1->user->name ?? '-' }}</p>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
          <span class="text-secondary text-uppercase fw-semibold d-block mb-1" style="font-size: 11px; letter-spacing: 0.4px;">
            Dosen Pembimbing 2
          </span>
          <p class="fw-semibold text-dark small mb-0">{{ $tugasAkhir->pembimbing2->user->name ?? '-' }}</p>
        </div>
      </div>

      @php
        $latestInvite = $tugasAkhir->pembimbingInvitations?->sortByDesc('id')->first();
      @endphp

      @if ($batchTa->isManagedBy(auth()->user()) && $latestInvite && $latestInvite->isMenungguKoordinator() && $tugasAkhir->dosen_pembimbing_2_id === null)
        <div class="mt-3 pt-3 border-top">
          <div class="alert alert-warning-subtle border border-warning-subtle py-2.5 px-3 small mb-0 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
            <div>
              <strong class="text-dark d-block">Penetapan Usulan Pembimbing 2</strong>
              <span class="text-secondary">
                Calon Pembimbing 2 <strong>{{ $latestInvite->invitedDosen?->user?->name ?? 'Dosen' }}</strong> telah menyatakan bersedia. Menunggu penetapan Koordinator TA.
              </span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
              <form method="POST" action="{{ route('koordinator.pembimbing-invitations.decide', $latestInvite) }}" class="m-0">
                @csrf
                @method('PATCH')
                <input type="hidden" name="keputusan" value="diterima">
                <button type="submit" class="btn btn-dark btn-sm">Tetapkan</button>
              </form>
              <form method="POST" action="{{ route('koordinator.pembimbing-invitations.decide', $latestInvite) }}" class="m-0">
                @csrf
                @method('PATCH')
                <input type="hidden" name="keputusan" value="ditolak">
                <button type="submit" class="btn btn-outline-danger btn-sm">Tolak</button>
              </form>
            </div>
          </div>
        </div>
      @endif

      @if (($isPembimbing1 ?? false) && $tugasAkhir->dosen_pembimbing_2_id === null && ! $tugasAkhir->isMengulang() && ! $tugasAkhir->isGagalBatch1())
        <div class="mt-3 pt-3 border-top">
          <span class="text-secondary text-uppercase fw-semibold d-block mb-2" style="font-size: 11px; letter-spacing: 0.4px;">
            Usulkan Dosen Pembimbing 2 (Opsional)
          </span>
          @if ($latestInvite && $latestInvite->isMenunggu())
            <div class="alert alert-info py-2 px-3 small mb-2 d-flex align-items-center gap-2">
              <i class="bi bi-hourglass-split"></i>
              <span>Menunggu konfirmasi kesediaan dari <strong>{{ $latestInvite->invitedDosen?->user?->name ?? 'Dosen' }}</strong>.</span>
            </div>
          @elseif ($latestInvite && $latestInvite->isMenungguKoordinator())
            <div class="alert alert-warning-subtle border border-warning-subtle py-2 px-3 small mb-2 d-flex align-items-center gap-2">
              <i class="bi bi-clock-history"></i>
              <span>Calon Pembimbing 2 <strong>{{ $latestInvite->invitedDosen?->user?->name ?? 'Dosen' }}</strong> telah menyatakan bersedia. Menunggu penetapan Koordinator TA.</span>
            </div>
          @endif
          <form method="POST" action="{{ route('pembimbing-invitations.store', $tugasAkhir) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-12 col-md-5">
              <select name="invited_dosen_id" class="form-select form-select-sm" required>
                <option value="">Pilih calon Pembimbing 2...</option>
                @foreach (($availableCoSupervisors ?? collect()) as $coDosen)
                  <option value="{{ $coDosen->id }}" @disabled($coDosen->batch_sisa_kuota !== null && $coDosen->batch_sisa_kuota < 1)>
                    {{ $coDosen->user->name ?? '-' }} ({{ $coDosen->kode_dosen ?? '-' }})
                    @if ($coDosen->batch_sisa_kuota !== null)
                      — Sisa kuota: {{ $coDosen->batch_sisa_kuota }}
                    @endif
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-5">
              <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Catatan usulan (opsional)" maxlength="500">
            </div>
            <div class="col-12 col-md-2">
              <button type="submit" class="btn btn-dark btn-sm w-100">Usulkan</button>
            </div>
          </form>
        </div>
      @endif

      @if ($batchTa->isManagedBy(auth()->user()) && ! $tugasAkhir->isLulusFinal() && ! $tugasAkhir->isMengulang() && ! $tugasAkhir->isGagalBatch1())
        <div class="mt-3 pt-3 border-top">
          <form method="POST"
                action="{{ route('koordinator.tugas-akhir.pembimbing.update', $tugasAkhir) }}"
                class="row g-2 align-items-end">
            @csrf
            @method('PATCH')
            <div class="col-12">
              <span class="text-secondary text-uppercase fw-semibold d-block" style="font-size: 11px; letter-spacing: 0.4px;">
                Ganti Dosen Pembimbing (Wewenang Koordinator TA)
              </span>
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label small mb-1">Pembimbing 1</label>
              <select name="dosen_pembimbing_1_id" class="form-select form-select-sm" required>
                @foreach (($allDosenOptions ?? collect()) as $dOpt)
                  <option value="{{ $dOpt->id }}" @selected((int) $tugasAkhir->dosen_pembimbing_1_id === (int) $dOpt->id)>
                    {{ $dOpt->user->name ?? '-' }} ({{ $dOpt->kode_dosen ?? '-' }})
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label small mb-1">Pembimbing 2 (Opsional)</label>
              <select name="dosen_pembimbing_2_id" class="form-select form-select-sm">
                <option value="">Tidak ada</option>
                @foreach (($allDosenOptions ?? collect()) as $dOpt)
                  <option value="{{ $dOpt->id }}" @selected((int) $tugasAkhir->dosen_pembimbing_2_id === (int) $dOpt->id)>
                    {{ $dOpt->user->name ?? '-' }} ({{ $dOpt->kode_dosen ?? '-' }})
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-2">
              <label class="form-label small mb-1">Alasan</label>
              <input type="text" name="alasan" class="form-control form-control-sm" placeholder="Opsional" maxlength="1000">
            </div>
            <div class="col-12 col-md-2">
              <button type="submit" class="btn btn-outline-dark btn-sm w-100">Simpan</button>
            </div>
          </form>
        </div>
      @endif

      @if ($batchTa->isManagedBy(auth()->user()) && in_array($tugasAkhir->fase, ['pre_ta', 'sempro', 'ta_1', 'semhas', 'sidang_akhir'], true))
        <div class="mt-3 pt-3 border-top">
          <form method="POST"
                action="{{ route('koordinator.carry-over.store', $tugasAkhir) }}"
                onsubmit="return confirm('Tandai kelompok ini mengulang lintas tahun ajaran (Carry-Over)? Seluruh riwayat tetap tersimpan.')"
                class="row g-2 align-items-end">
            @csrf
            <div class="col-12 col-md-8">
              <label for="carry_over_catatan" class="form-label small fw-semibold text-dark mb-1">Carry-Over Lintas Tahun Ajaran</label>
              <input id="carry_over_catatan" type="text" name="catatan" class="form-control form-control-sm" placeholder="Alasan menandai TA mengulang ke Tahun Ajaran berikutnya..." maxlength="1000" required>
            </div>
            <div class="col-12 col-md-4 d-flex justify-content-md-end">
              <button type="submit" class="btn btn-outline-danger btn-sm">Carry-Over</button>
            </div>
          </form>
        </div>
      @endif
    </div>
  </div>

  <!-- Progres 4 Tahap Formal TA -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-header bg-white py-3">
      <h3 class="h6 fw-bold text-dark mb-0">Progres Tahap Tugas Akhir</h3>
      <p class="text-secondary small mb-0">Status pelaksanaan tahap formal dari Seminar Proposal hingga Sidang Akhir.</p>
    </div>
    <div class="card-body p-3 p-md-4">
      <div class="ta-stepper" role="list" aria-label="Tahapan Progres Tugas Akhir">
        @foreach ($formalStages as $index => $stage)
          @php
            $prevState = $index > 0 ? $formalStages[$index - 1]->state : null;
            $nextState = $index < $formalStages->count() - 1 ? $formalStages[$index + 1]->state : null;
            $lineLeftActive = $index > 0 && ($stage->state !== 'upcoming' || $prevState === 'completed');
            $lineRightActive = $index < $formalStages->count() - 1 && ($stage->state === 'completed' || ($nextState !== null && $nextState !== 'upcoming'));
            $isUpcoming = $stage->state === 'upcoming';
          @endphp
          <div class="ta-step {{ $lineLeftActive ? 'line-left-active' : '' }} {{ $lineRightActive ? 'line-right-active' : '' }}" role="listitem">
            <div class="ta-step-node is-{{ $stage->state }}" aria-hidden="true"></div>
            <div class="ta-step-content">
              <div class="ta-step-title {{ $isUpcoming ? 'is-upcoming' : '' }}">
                {{ $stage->label }}
              </div>
              <div class="ta-step-desc {{ $isUpcoming ? 'is-upcoming' : '' }}">
                {{ $stage->detail_text }}
              </div>
              @if ($isPembimbingKelompok && $stage->ujian)
                <div class="small text-secondary mt-1" style="font-size: 0.72rem;">
                  Persetujuan Dospem: {{ ucwords(str_replace('_', ' ', $stage->ujian->status_persetujuan_pembimbing ?? 'menunggu')) }}
                </div>
              @endif
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  @if ($isPembimbingKelompok)
  <!-- Riwayat Logbook Bimbingan (Khusus Dosen Pembimbing Kelompok) -->
  <div class="card shadow-sm border-light-subtle bg-white">
    <div class="card-header bg-white py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
      <div>
        <h3 class="h6 fw-bold text-dark mb-0">Riwayat Logbook Bimbingan</h3>
        <p class="text-secondary small mb-0">Catatan aktivitas bimbingan dan evaluasi pembimbing kelompok ini.</p>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-1.5 flex-shrink-0">
        <span class="badge bg-light text-dark border">{{ $logbookStats['total'] }} Total Sesi</span>
        <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $logbookStats['disetujui'] }} Disetujui</span>
        @if ($logbookStats['menunggu'] > 0)
          <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">{{ $logbookStats['menunggu'] }} Menunggu</span>
        @endif
        @if ($logbookStats['revisi'] > 0)
          <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ $logbookStats['revisi'] }} Revisi</span>
        @endif
      </div>
    </div>

    @if ($tugasAkhir->logbooks->isEmpty())
      <div class="card-body py-5 text-center">
        <div class="mx-auto mb-2 rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
          <i class="bi bi-journal-text text-secondary fs-5"></i>
        </div>
        <p class="fw-semibold text-dark small mb-1">Belum ada catatan logbook bimbingan</p>
        <p class="text-secondary small mb-0">Logbook yang diisi mahasiswa akan tampil otomatis di sini.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
          <thead class="table-light">
            <tr>
              <th class="py-2.5 px-3">Tanggal</th>
              <th class="py-2.5 px-3">Bab / Progres</th>
              <th class="py-2.5 px-3">Kegiatan &amp; Kendala</th>
              <th class="py-2.5 px-3">Status</th>
              <th class="py-2.5 px-3">Catatan Pembimbing</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($tugasAkhir->logbooks as $log)
              @php
                $babList = is_array($log->bab_progresses) && count($log->bab_progresses) > 0
                    ? $log->bab_progresses
                    : ($log->bab_progress ? [$log->bab_progress] : []);

                $statusBadge = match ($log->status_verifikasi) {
                    'disetujui' => ['label' => 'Disetujui', 'class' => 'bg-success-subtle text-success border border-success-subtle'],
                    'revisi' => ['label' => 'Perlu Revisi', 'class' => 'bg-danger-subtle text-danger border border-danger-subtle'],
                    default => ['label' => 'Menunggu', 'class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
                };
              @endphp
              <tr>
                <td class="px-3 py-2.5 text-nowrap text-dark fw-medium">
                  {{ $log->tanggal ? $log->tanggal->translatedFormat('d M Y') : '-' }}
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  @forelse ($babList as $bab)
                    <span class="badge bg-light text-dark border fw-normal">{{ $bab }}</span>
                  @empty
                    <span class="text-secondary">-</span>
                  @endforelse
                </td>
                <td class="px-3 py-2.5" style="min-width: 240px; max-width: 380px;">
                  <p class="text-dark mb-0">{{ $log->deskripsi_kegiatan }}</p>
                  @if ($log->kendala)
                    <span class="text-secondary small d-block mt-1">Kendala: {{ $log->kendala }}</span>
                  @endif
                </td>
                <td class="px-3 py-2.5 text-nowrap">
                  <span class="badge {{ $statusBadge['class'] }}">{{ $statusBadge['label'] }}</span>
                </td>
                <td class="px-3 py-2.5" style="min-width: 180px; max-width: 280px;">
                  @if ($log->catatan_dosen)
                    <p class="text-dark mb-0">{{ $log->catatan_dosen }}</p>
                    @if ($log->verifiedBy?->user)
                      <span class="text-secondary small d-block">{{ $log->verifiedBy->user->name }}</span>
                    @endif
                  @else
                    <span class="text-secondary fst-italic">Belum ada catatan</span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
  @endif

</div>
@endsection
