@extends('layouts.notion')

@section('title', 'Batch 2 / Tolak Formal')
@section('breadcrumb', 'Koordinator TA / Batch 2')

@section('content')
<div class="d-flex flex-column gap-3">

  <!-- Header -->
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 pb-3 border-bottom">
    <div>
      <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
        <h1 class="h4 fw-bold text-dark mb-0">Tolak Formal -> Batch 2</h1>
        @if (isset($selectedBatch) && $selectedBatch)
          <span class="badge bg-light text-dark border">Ruang: {{ $selectedBatch->nama }}</span>
        @endif
      </div>
      <p class="text-secondary small mb-0">
        Menandai TA attempt 1 gagal di fase formal. Riwayat Batch 1 tetap tersimpan; mahasiswa mengulang dari pilih topik.
      </p>
    </div>
    <a href="{{ isset($selectedBatch) && $selectedBatch ? route('koordinator.batch-ta.monitoring.index', $selectedBatch) : route('koordinator.batch-ta.index') }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5">
      <i class="bi bi-arrow-left"></i>
      <span>{{ isset($selectedBatch) && $selectedBatch ? 'Kembali ke Monitoring Ruang TA' : 'Kembali ke Ruang & Periode TA' }}</span>
    </a>
  </div>

  <!-- Notifikasi -->
  @if (session('success'))
    <div class="alert alert-success small mb-0">{{ session('success') }}</div>
  @endif
  @if (session('error'))
    <div class="alert alert-danger small mb-0">{{ session('error') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert alert-danger small mb-0">{{ $errors->first() }}</div>
  @endif

  <!-- Kandidat: TA attempt 1 yang masih aktif -->
  <div class="card shadow-sm border-light-subtle">
    <div class="card-header bg-white py-3">
      <h2 class="h6 fw-bold text-dark mb-0">TA aktif attempt 1</h2>
      <p class="text-secondary small mb-0">Hanya TA attempt 1 pada fase pre-TA sampai sidang akhir yang dapat ditolak formal.</p>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
        <thead class="table-light">
          <tr>
            <th class="py-2.5 px-3">Batch &amp; Kode TA</th>
            <th class="py-2.5 px-3">Judul</th>
            <th class="py-2.5 px-3">Kelompok</th>
            <th class="py-2.5 px-3">Fase</th>
            <th class="py-2.5 px-3" style="min-width: 340px;">Tandai Mengulang / Tolak Formal</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($kandidat as $ta)
            <tr>
              <td class="px-3 py-3 text-nowrap">
                <span class="d-block">{{ $ta->batchTa?->nama ?? '-' }}</span>
                @if ($ta->kode_ta)
                  <code class="small text-secondary">{{ $ta->kode_ta }}</code>
                @endif
              </td>
              <td class="px-3 py-3" style="max-width: 260px;">
                <span class="fw-medium text-dark">{{ $ta->judul }}</span>
              </td>
              <td class="px-3 py-3">
                {{ $ta->anggota->map(fn ($a) => $a->user->name ?? '-')->join(', ') ?: ($ta->mahasiswa?->user?->name ?? '-') }}
              </td>
              <td class="px-3 py-3 text-nowrap">
                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle text-uppercase">
                  {{ str_replace('_', ' ', $ta->fase) }}
                </span>
              </td>
              <td class="px-3 py-3">
                @php
                  $canRestart = $ta->batchTa === null || $ta->batchTa->isManagedBy(auth()->user());
                @endphp
                @if ($canRestart)
                  <form method="POST"
                        action="{{ route('koordinator.carry-over.store', $ta) }}"
                        onsubmit="return confirm('Tandai TA ini mengulang (Carry-Over)? Riwayat tahun ajaran ini tetap utuh.')"
                        class="d-flex flex-column gap-2">
                    @csrf
                    <input type="text"
                           name="catatan"
                           class="form-control form-control-sm"
                           placeholder="Alasan mengulang / carry-over"
                           maxlength="1000"
                           required>
                    <div class="d-flex flex-wrap gap-2">
                      @foreach ($ta->anggotaKelompok as $member)
                        <label class="small mb-0"><input type="checkbox" name="anggota_lanjut[]" value="{{ $member->id }}" checked> {{ $member->mahasiswa?->user?->name ?? 'Mahasiswa' }}</label>
                      @endforeach
                    </div>
                    <div class="d-flex gap-2">
                      <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap">Carry-Over</button>
                      <button type="submit"
                              formaction="{{ route('koordinator.batch2.store', $ta) }}"
                              class="btn btn-sm btn-outline-danger text-nowrap">Tolak Formal</button>
                    </div>
                  </form>
                @else
                  <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle d-inline-flex align-items-center gap-1">
                    <i class="bi bi-lock"></i>
                    <span>Hanya Lihat (Pengelola: {{ $ta->batchTa?->creator?->name ?? 'Periode lain' }})</span>
                  </span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="py-4 text-center text-secondary">Tidak ada TA attempt 1 yang aktif.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- Riwayat audit -->
  <div class="card shadow-sm border-light-subtle">
    <div class="card-header bg-white py-3">
      <h2 class="h6 fw-bold text-dark mb-0">Riwayat Carry-Over &amp; Gagal Batch 1 (Audit)</h2>
      <p class="text-secondary small mb-0">Seluruh data riwayat lama tidak dihapus dan tercatat di sini secara read-only.</p>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
        <thead class="table-light">
          <tr>
            <th class="py-2.5 px-3">Batch</th>
            <th class="py-2.5 px-3">Judul</th>
            <th class="py-2.5 px-3">Kelompok</th>
            <th class="py-2.5 px-3">Tanggal</th>
            <th class="py-2.5 px-3">Catatan</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($riwayat as $ta)
            <tr>
              <td class="px-3 py-3 text-nowrap">
                <span class="d-block">{{ $ta->batchTa?->nama ?? '-' }}</span>
                @if ($ta->kode_ta)
                  <code class="small text-secondary">{{ $ta->kode_ta }}</code>
                @endif
                <span class="badge {{ $ta->isMengulang() ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' }} mt-1">
                  {{ $ta->isMengulang() ? 'Mengulang' : 'Gagal Batch 1' }}
                </span>
              </td>
              <td class="px-3 py-3" style="max-width: 260px;">
                <span class="d-block">{{ $ta->judul }}</span>
                @if ($ta->carryOverChildren && $ta->carryOverChildren->isNotEmpty())
                  <span class="small text-success d-block mt-1">
                    Lanjut: {{ $ta->carryOverChildren->pluck('kode_ta')->filter()->join(', ') }}
                  </span>
                @endif
              </td>
              <td class="px-3 py-3">
                {{ $ta->anggota->map(fn ($a) => $a->user->name ?? '-')->join(', ') ?: ($ta->mahasiswa?->user?->name ?? '-') }}
              </td>
              <td class="px-3 py-3 text-nowrap">{{ $ta->batch_restart_at?->format('d M Y H:i') ?? '-' }}</td>
              <td class="px-3 py-3">{{ $ta->batch_restart_catatan ?? '-' }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="py-4 text-center text-secondary">Belum ada TA yang ditolak formal.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

</div>
@endsection
