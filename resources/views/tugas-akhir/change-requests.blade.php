@extends('layouts.notion')

@section('title', 'Perubahan Tugas Akhir')
@section('breadcrumb', 'Tugas Akhir / Permohonan Perubahan')

@section('content')
<div class="container py-3">
  <h1 class="h4 fw-bold mb-3">Permohonan Perubahan Tugas Akhir</h1>
  @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

  @if ($tugasAkhir)
    <div class="card mb-4"><div class="card-body">
      <h2 class="h6 fw-bold">Ajukan perubahan</h2>
      <p class="small text-secondary">Perubahan diterapkan setelah disetujui Koordinator TA dan dosen pembimbing terkait. Persetujuan proposal awal tetap tercatat.</p>
      <form method="POST" action="{{ route('tugas-akhir.perubahan.store') }}" class="row g-3">
        @csrf
        <input type="hidden" name="tugas_akhir_id" value="{{ $tugasAkhir->id }}">
        <div class="col-md-6"><label class="form-label">Judul baru (opsional)</label><input name="judul_baru" class="form-control" maxlength="255" value="{{ old('judul_baru') }}"></div>
        <div class="col-md-6"><label class="form-label">Pembimbing baru (opsional)</label><select name="dosen_pembimbing_baru_id" class="form-select"><option value="">Tidak mengubah pembimbing</option>@foreach (\App\Models\DosenProfile::with('user')->orderBy('id')->get() as $dosen)<option value="{{ $dosen->id }}">{{ $dosen->user?->name }}</option>@endforeach</select></div>
        <div class="col-12"><label class="form-label">Alasan</label><textarea name="alasan" required maxlength="1500" class="form-control" rows="3">{{ old('alasan') }}</textarea></div>
        <div class="col-12"><button class="btn btn-dark btn-sm">Kirim permohonan</button></div>
      </form>
    </div></div>
  @endif

  <div class="d-flex flex-column gap-3">
    @forelse ($changeRequests as $change)
      <article class="card"><div class="card-body">
        <div class="d-flex justify-content-between gap-3"><h2 class="h6 fw-bold">{{ $change->tugasAkhir?->judul }}</h2><span class="badge text-bg-secondary">{{ str_replace('_', ' ', $change->status) }}</span></div>
        <p class="mb-1">{{ $change->alasan }}</p>
        <p class="small text-secondary mb-2">Judul usulan: {{ $change->judul_baru ?: 'Tidak berubah' }} · Pembimbing usulan: {{ $change->pembimbingBaru?->user?->name ?? 'Tidak berubah' }}</p>
        @if ($change->status === 'menunggu_persetujuan' && (auth()->user()->isKoordinator() || auth()->user()->isDosen()))
          <div class="d-flex gap-2">
            @foreach (['setuju' => 'Setujui', 'tolak' => 'Tolak'] as $value => $label)
              <form method="POST" action="{{ route('tugas-akhir.perubahan.decide', $change) }}">@csrf @method('PATCH')<input type="hidden" name="keputusan" value="{{ $value }}"><button class="btn btn-sm {{ $value === 'tolak' ? 'btn-outline-danger' : 'btn-outline-dark' }}">{{ $label }}</button></form>
            @endforeach
          </div>
        @endif
      </div></article>
    @empty
      <p class="text-secondary">Belum ada permohonan perubahan.</p>
    @endforelse
  </div>
</div>
@endsection
