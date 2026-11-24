@php
  $isEdit = $isEdit ?? false;
  $currentStatus = old('status', $batchTa->status ?? \App\Models\BatchTa::STATUS_DRAFT);
@endphp

<div class="row g-3">
  <div class="col-12 col-md-8">
    <label for="nama" class="form-label fw-semibold small text-dark">
      Nama Batch TA <span class="text-danger">*</span>
    </label>
    <input
      type="text"
      id="nama"
      name="nama"
      value="{{ old('nama', $batchTa->nama ?? '') }}"
      maxlength="150"
      required
      placeholder="Contoh: Tugas Akhir (TA) 2026/2027"
      class="form-control @error('nama') is-invalid @enderror">
    @error('nama')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-12 col-md-4">
    <label for="tahun_ajaran" class="form-label fw-semibold small text-dark">
      Tahun Ajaran <span class="text-danger">*</span>
    </label>
    <input
      type="text"
      id="tahun_ajaran"
      name="tahun_ajaran"
      value="{{ old('tahun_ajaran', $batchTa->tahun_ajaran ?? ($defaultTahunAjaran ?? '2026/2027')) }}"
      maxlength="20"
      required
      placeholder="2026/2027"
      class="form-control @error('tahun_ajaran') is-invalid @enderror">
    @error('tahun_ajaran')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-12 col-md-4">
    <label for="status" class="form-label fw-semibold small text-dark">
      Status Batch <span class="text-danger">*</span>
    </label>
    <select
      id="status"
      name="status"
      required
      class="form-select @error('status') is-invalid @enderror">
      <option value="{{ \App\Models\BatchTa::STATUS_DRAFT }}" {{ $currentStatus === \App\Models\BatchTa::STATUS_DRAFT ? 'selected' : '' }}>
        Draft (Belum Dibuka)
      </option>
      <option value="{{ \App\Models\BatchTa::STATUS_BUKA }}" {{ $currentStatus === \App\Models\BatchTa::STATUS_BUKA ? 'selected' : '' }}>
        Dibuka (Aktif untuk Enroll)
      </option>
      <option value="{{ \App\Models\BatchTa::STATUS_TUTUP }}" {{ $currentStatus === \App\Models\BatchTa::STATUS_TUTUP ? 'selected' : '' }}>
        Ditutup (Selesai / Arsip)
      </option>
    </select>
    @error('status')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-12 col-md-4">
    <label for="max_kuota_dospem" class="form-label fw-semibold small text-dark">
      Maks. Kuota per Dospem <span class="text-danger">*</span>
    </label>
    <input
      type="number"
      id="max_kuota_dospem"
      name="max_kuota_dospem"
      value="{{ old('max_kuota_dospem', $batchTa->max_kuota_dospem ?? 2) }}"
      min="1"
      max="10"
      required
      class="form-control @error('max_kuota_dospem') is-invalid @enderror">
    <div class="form-text small">Batas maksimal proposal diterima per dosen pembimbing pada batch ini (1 - 10).</div>
    @error('max_kuota_dospem')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-12 col-md-4">
    <label for="enroll_key" class="form-label fw-semibold small text-dark">
      Enroll Key
      @if ($isEdit)
        <span class="text-danger">*</span>
      @else
        <span class="text-secondary fw-normal">(Opsional)</span>
      @endif
    </label>
    <div class="input-group">
      <input
        type="text"
        id="enroll_key"
        name="enroll_key"
        value="{{ old('enroll_key', $batchTa->enroll_key ?? '') }}"
        maxlength="32"
        @if ($isEdit) required @endif
        placeholder="{{ $isEdit ? 'TA2627-XXXX' : 'Kosongkan untuk auto-generate' }}"
        class="form-control font-monospace @error('enroll_key') is-invalid @enderror">
      <button
        type="button"
        id="btn-generate-enroll-key"
        class="btn btn-outline-secondary d-inline-flex align-items-center gap-1"
        title="Generate Enroll Key acak">
        <i class="bi bi-shuffle"></i>
        <span>Generate Key</span>
      </button>
    </div>
    <div class="form-text small">
      @if ($isEdit)
        Minimal 6 karakter (huruf, angka, strip, atau garis bawah).
      @else
        Kosongkan jika ingin dibuat otomatis oleh sistem, atau klik Generate Key.
      @endif
    </div>
    @error('enroll_key')
      <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-12">
    <label for="deskripsi" class="form-label fw-semibold small text-dark">
      Deskripsi & Instruksi Batch <span class="text-secondary fw-normal">(Opsional)</span>
    </label>
    <textarea
      id="deskripsi"
      name="deskripsi"
      rows="3"
      maxlength="1000"
      placeholder="Tuliskan panduan jadwal pendaftaran, syarat enrollment, atau catatan penting untuk mahasiswa peserta batch ini."
      class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $batchTa->deskripsi ?? '') }}</textarea>
    @error('deskripsi')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>
</div>

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const generateBtn = document.getElementById('btn-generate-enroll-key');
    const enrollInput = document.getElementById('enroll_key');
    const tahunInput = document.getElementById('tahun_ajaran');

    if (!generateBtn || !enrollInput) {
      return;
    }

    generateBtn.addEventListener('click', function () {
      const tahunValue = tahunInput ? tahunInput.value : '';
      const match = tahunValue.match(/\b\d{2}(\d{2})\s*[\/\-]\s*\d{2}(\d{2})\b/);
      let yearCode = '2627';

      if (match) {
        yearCode = match[1] + match[2];
      } else {
        const nowYear = new Date().getFullYear();
        yearCode = String(nowYear).slice(-2) + String(nowYear + 1).slice(-2);
      }

      const pool = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
      let suffix = '';
      for (let i = 0; i < 4; i++) {
        suffix += pool.charAt(Math.floor(Math.random() * pool.length));
      }

      enrollInput.value = `TA${yearCode}-${suffix}`;
      enrollInput.focus();
    });
  });
</script>
@endpush
