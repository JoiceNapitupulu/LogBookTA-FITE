@extends('layouts.app')

@section('title', 'Perubahan Judul Tugas Akhir')
@section('breadcrumb', 'Tugas Akhir / Permohonan Ganti Judul')

@section('content')
<div class="d-flex flex-column gap-4">

  @if (auth()->user()->isMahasiswa())
    @include('batch-ta.partials.student-course-header', ['activeStudentTab' => 'perubahan'])
  @endif

  <!-- Header Halaman -->
  <div class="pb-3 border-bottom">
    <h1 class="h4 fw-bold text-dark mb-1">Permohonan Ganti Judul Tugas Akhir</h1>
    <p class="text-secondary small mb-0">
      @if (auth()->user()->isMahasiswa())
        Ajukan pergantian judul Tugas Akhir dan pantau persetujuan Koordinator TA.
      @elseif (auth()->user()->isKoordinator())
        Tinjau, setujui, atau tolak permohonan perubahan judul Tugas Akhir pada program studi Anda.
      @else
        Pantau riwayat perubahan judul dan pembimbing kelompok mahasiswa bimbingan Anda.
      @endif
    </p>
  </div>

  @if ($tugasAkhir && ! $tugasAkhir->isLulusFinal())
    <div class="card shadow-sm border-light-subtle bg-white">
      <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold text-dark mb-0">Ajukan Pergantian Judul</h2>
        <p class="text-secondary small mb-0">Pergantian judul cukup disetujui oleh Koordinator TA. Judul lama tetap tersimpan sebagai histori.</p>
      </div>
      <div class="card-body">
        <form method="POST" action="{{ route('tugas-akhir.perubahan.store') }}" class="row g-3">
          @csrf
          <input type="hidden" name="tugas_akhir_id" value="{{ $tugasAkhir->id }}">
          <div class="col-12">
            <label class="form-label small fw-semibold text-dark">Judul Saat Ini</label>
            <input class="form-control form-control-sm bg-light" value="{{ $tugasAkhir->judul }}" readonly>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold text-dark">Judul Baru <span class="text-danger">*</span></label>
            <input name="judul_baru" required class="form-control form-control-sm" maxlength="255" value="{{ old('judul_baru') }}" placeholder="Tuliskan usulan judul Tugas Akhir terbaru...">
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold text-dark">Alasan Perubahan <span class="text-danger">*</span></label>
            <textarea name="alasan" required maxlength="1500" class="form-control form-control-sm" rows="3" placeholder="Jelaskan alasan akademik perubahan judul...">{{ old('alasan') }}</textarea>
          </div>
          <div class="col-12 d-flex justify-content-end">
            <button type="submit" class="btn btn-dark btn-sm">Kirim</button>
          </div>
        </form>
      </div>
    </div>
  @endif

  <!-- Riwayat Permohonan Perubahan -->
  <div class="d-flex flex-column gap-3">
    <div class="d-flex align-items-center justify-content-between">
      <h2 class="h6 fw-bold text-dark mb-0">Riwayat Permohonan Perubahan</h2>
      <span class="badge bg-light text-secondary border">{{ $changeRequests->count() }} Data</span>
    </div>

    @forelse ($changeRequests as $change)
      @php
        $ta = $change->tugasAkhir;
        $members = ($ta?->anggota && $ta->anggota->isNotEmpty())
            ? $ta->anggota
            : ($ta?->mahasiswa ? collect([$ta->mahasiswa]) : collect());
        $statusMeta = match ($change->status) {
            'disetujui' => ['label' => 'Disetujui', 'class' => 'bg-success-subtle text-success border border-success-subtle'],
            'ditolak' => ['label' => 'Ditolak', 'class' => 'bg-danger-subtle text-danger border border-danger-subtle'],
            default => ['label' => 'Menunggu Persetujuan', 'class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
        };
        $user = auth()->user();
        $canDecide = in_array($change->status, ['menunggu', 'menunggu_persetujuan'], true)
            && $user->isKoordinator()
            && $ta !== null
            && ($ta->batchTa !== null
                ? $ta->batchTa->isManagedBy($user)
                : (! $ta->prodi || ! $user->dosenProfile?->prodi || $ta->prodi === $user->dosenProfile->prodi));
      @endphp
      <article class="card shadow-sm border-light-subtle bg-white">
        <div class="card-body d-flex flex-column gap-2.5">
          <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
            <div class="min-w-0 flex-grow-1">
              <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h3 class="h6 fw-bold text-dark mb-0">
                  {{ $change->jenis_perubahan === 'pembimbing' ? 'Perubahan Pembimbing' : 'Perubahan Judul' }}
                </h3>
                @if ($ta?->batchTa)
                  <span class="badge bg-light text-dark border fw-normal">{{ $ta->batchTa->nama }}</span>
                @endif
                @if ($ta?->prodi)
                  <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-normal">{{ $ta->prodi }}</span>
                @endif
              </div>
              <div class="small text-secondary text-break">
                @if ($members->isNotEmpty())
                  @foreach ($members as $member)
                    <span class="fw-medium text-dark">{{ $member->user?->name ?? '-' }}</span>
                    <span class="font-monospace">({{ $member->nim ?? '-' }})</span>@if (! $loop->last), @endif
                  @endforeach
                @else
                  <span>-</span>
                @endif
                &middot; {{ $change->created_at?->format('d M Y, H:i') ?? '-' }}
              </div>
            </div>
            <span class="badge {{ $statusMeta['class'] }} flex-shrink-0 align-self-start">{{ $statusMeta['label'] }}</span>
          </div>

          @if ($change->judul_lama || $change->judul_baru)
            <div class="p-2.5 rounded bg-light border small text-break">
              <div class="text-secondary mb-1">
                <span class="fw-semibold">Judul Lama:</span> {{ $change->judul_lama ?: '-' }}
              </div>
              <div class="text-dark">
                <span class="fw-semibold">Judul Usulan Baru:</span> {{ $change->judul_baru ?: 'Tidak berubah' }}
              </div>
            </div>
          @endif

          @if ($change->pembimbingBaru)
            <div class="small text-secondary text-break">
              Pembimbing ditetapkan: <strong class="text-dark">{{ $change->pembimbingBaru->user?->name ?? '-' }}</strong>
            </div>
          @endif

          <div class="small text-dark text-break">
            <span class="text-secondary fw-semibold">Alasan:</span> {{ $change->alasan }}
          </div>

          @if ($change->diputuskan_at && $change->koordinator)
            <div class="small text-secondary">
              Diputuskan oleh <strong class="text-dark">{{ $change->koordinator->name }}</strong> pada {{ $change->diputuskan_at->format('d M Y, H:i') }}.
            </div>
          @endif

          @if ($canDecide)
            <div class="d-flex flex-wrap gap-2 pt-2 border-top">
              <form method="POST" action="{{ route('tugas-akhir.perubahan.decide', $change) }}" class="m-0">
                @csrf
                @method('PATCH')
                <input type="hidden" name="keputusan" value="setuju">
                <button type="submit" class="btn btn-sm btn-dark">Setujui</button>
              </form>
              <form method="POST" action="{{ route('tugas-akhir.perubahan.decide', $change) }}" class="m-0">
                @csrf
                @method('PATCH')
                <input type="hidden" name="keputusan" value="tolak">
                <button type="submit" class="btn btn-sm btn-outline-danger">Tolak</button>
              </form>
            </div>
          @endif
        </div>
      </article>
    @empty
      <div class="card shadow-sm border-light-subtle bg-white">
        <div class="card-body py-5 text-center text-secondary small">
          Belum ada riwayat permohonan perubahan judul.
        </div>
      </div>
    @endforelse
  </div>
</div>
@endsection
