@extends('layouts.notion')

@section('title', 'Perubahan Judul Tugas Akhir')
@section('breadcrumb', 'Tugas Akhir / Permohonan Ganti Judul')

@section('content')
<div class="container py-3">
  <h1 class="h4 fw-bold mb-3">Permohonan Ganti Judul Tugas Akhir</h1>
  @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
  @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

  @if ($tugasAkhir && ! $tugasAkhir->isLulusFinal())
    <div class="card mb-4"><div class="card-body">
      <h2 class="h6 fw-bold">Ajukan Pergantian Judul</h2>
      <p class="small text-secondary">Pergantian judul cukup disetujui oleh Koordinator TA. Judul lama tetap tersimpan sebagai histori.</p>
      <form method="POST" action="{{ route('tugas-akhir.perubahan.store') }}" class="row g-3">
        @csrf
        <input type="hidden" name="tugas_akhir_id" value="{{ $tugasAkhir->id }}">
        <div class="col-12">
          <label class="form-label small fw-semibold">Judul Saat Ini</label>
          <input class="form-control form-control-sm bg-light" value="{{ $tugasAkhir->judul }}" readonly>
        </div>
        <div class="col-12">
          <label class="form-label small fw-semibold">Judul Baru <span class="text-danger">*</span></label>
          <input name="judul_baru" required class="form-control form-control-sm" maxlength="255" value="{{ old('judul_baru') }}">
        </div>
        <div class="col-12">
          <label class="form-label small fw-semibold">Alasan Perubahan <span class="text-danger">*</span></label>
          <textarea name="alasan" required maxlength="1500" class="form-control form-control-sm" rows="3">{{ old('alasan') }}</textarea>
        </div>
        <div class="col-12"><button class="btn btn-dark btn-sm">Kirim</button></div>
      </form>
    </div></div>
  @endif

  <div class="d-flex flex-column gap-3">
    @forelse ($changeRequests as $change)
      <article class="card"><div class="card-body">
        <div class="d-flex justify-content-between gap-3">
          <h2 class="h6 fw-bold mb-1">
            {{ $change->jenis_perubahan === 'pembimbing' ? 'Perubahan Pembimbing' : 'Perubahan Judul' }} &mdash; {{ $change->tugasAkhir?->judul }}
          </h2>
          <span class="badge text-bg-secondary">{{ str_replace('_', ' ', $change->status) }}</span>
        </div>
        <p class="mb-1 small">{{ $change->alasan }}</p>
        @if ($change->judul_lama || $change->judul_baru)
          <p class="small text-secondary mb-2">
            Judul lama: <strong>{{ $change->judul_lama ?: '-' }}</strong> &rarr; Judul usulan: <strong>{{ $change->judul_baru ?: 'Tidak berubah' }}</strong>
          </p>
        @endif
        @if ($change->pembimbingBaru)
          <p class="small text-secondary mb-2">Pembimbing ditetapkan: <strong>{{ $change->pembimbingBaru->user?->name ?? '-' }}</strong></p>
        @endif
        @if ($change->status === 'menunggu_persetujuan' && auth()->user()->isKoordinator())
          <div class="d-flex gap-2">
            @foreach (['setuju' => 'Setujui', 'tolak' => 'Tolak'] as $value => $label)
              <form method="POST" action="{{ route('tugas-akhir.perubahan.decide', $change) }}">
                @csrf @method('PATCH')
                <input type="hidden" name="keputusan" value="{{ $value }}">
                <button class="btn btn-sm {{ $value === 'tolak' ? 'btn-outline-danger' : 'btn-outline-dark' }}">{{ $label }}</button>
              </form>
            @endforeach
          </div>
        @endif
      </div></article>
    @empty
      <p class="text-secondary">Belum ada riwayat permohonan perubahan.</p>
    @endforelse
  </div>
</div>
@endsection
