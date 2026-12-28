@php
  $isEdit = $isEdit ?? false;
  $defaultKey = $isEdit ? ($batchTa->enroll_key ?? '') : ($suggestedKey ?? '');
@endphp

<div class="row g-3">
  <div class="col-12 col-md-8">
    <label for="nama" class="form-label fw-semibold small text-dark">
      Nama Tugas Akhir <span class="text-danger">*</span>
    </label>
    <input
      type="text"
      id="nama"
      name="nama"
      value="{{ old('nama', $batchTa->nama ?? '') }}"
      maxlength="150"
      required
      placeholder="Contoh: Tugas Akhir (TA) 2026/2027 atau TA 25/26"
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

  <div class="col-12">
    <div class="d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 bg-light border small">
      <span class="text-secondary">Program Studi Ruang TA:</span>
      <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-medium">
        {{ $isEdit ? ($batchTa->prodi ?? auth()->user()?->dosenProfile?->prodi ?? 'FITE') : (auth()->user()?->dosenProfile?->prodi ?? 'FITE') }}
      </span>
      <span class="text-secondary">(otomatis dari prodi Koordinator TA)</span>
    </div>
  </div>

  <div class="col-12">
    <label for="enroll_key" class="form-label fw-semibold small text-dark">
      Enrollment Key <span class="text-secondary fw-normal">(Penentu Status Pendaftaran)</span>
    </label>
    <div class="input-group">
      <input
        type="text"
        id="enroll_key"
        name="enroll_key"
        value="{{ old('enroll_key', $defaultKey) }}"
        maxlength="32"
        placeholder="Kosongkan bila ruang ini sudah ditutup / arsip periode lalu"
        class="form-control font-monospace @error('enroll_key') is-invalid @enderror">
      <button
        type="button"
        id="btn-generate-enroll-key"
        class="btn btn-outline-secondary d-inline-flex align-items-center gap-1"
        title="Buat Enrollment Key baru">
        <i class="bi bi-shuffle"></i>
        <span>Generate Key</span>
      </button>
      <button
        type="button"
        id="btn-clear-enroll-key"
        class="btn btn-outline-secondary d-inline-flex align-items-center gap-1"
        title="Kosongkan Enrollment Key agar ruang TA berstatus arsip/ditutup">
        <i class="bi bi-x-lg"></i>
        <span>Kosongkan</span>
      </button>
    </div>
    <div class="form-text small">
      Jika Enrollment Key diisi, ruang TA otomatis <strong>Dibuka</strong> untuk pendaftaran mahasiswa. Kosongkan jika ruang ini sudah ditutup / arsip periode lalu.
    </div>
    @error('enroll_key')
      <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-12">
    <label for="min_logbook_approved" class="form-label fw-semibold small text-dark">Minimal Logbook Disetujui</label>
    <input type="number" min="1" max="255" id="min_logbook_approved" name="min_logbook_approved"
           value="{{ old('min_logbook_approved', $batchTa->min_logbook_approved ?? '') }}"
           class="form-control @error('min_logbook_approved') is-invalid @enderror">
    <div class="form-text">Kosongkan untuk memakai nilai bawaan 8 logbook.</div>
    @error('min_logbook_approved')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>

  <div class="col-12">
    <label for="deskripsi" class="form-label fw-semibold small text-dark">
      Deskripsi & Catatan <span class="text-secondary fw-normal">(Opsional)</span>
    </label>
    <textarea
      id="deskripsi"
      name="deskripsi"
      rows="3"
      maxlength="1000"
      placeholder="Tuliskan deskripsi singkat atau instruksi pelaksanaan Tugas Akhir untuk periode ini."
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
    const clearBtn = document.getElementById('btn-clear-enroll-key');
    const enrollInput = document.getElementById('enroll_key');
    const tahunInput = document.getElementById('tahun_ajaran');

    if (generateBtn && enrollInput) {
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
    }

    if (clearBtn && enrollInput) {
      clearBtn.addEventListener('click', function () {
        enrollInput.value = '';
        enrollInput.focus();
      });
    }
  });
</script>
@endpush
