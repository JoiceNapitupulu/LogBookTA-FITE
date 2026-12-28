@extends('layouts.app')

@section('title', 'Pustaka Arsip Tugas Akhir')
@section('breadcrumb', 'Pustaka Arsip TA')

@php
  $archiveableMap = [];
  foreach ($archiveableTugasAkhir as $ta) {
      $penulisNama = $ta->anggota->isNotEmpty()
          ? $ta->anggota->map(fn ($m) => $m->user?->name)->filter()->implode(', ')
          : ($ta->mahasiswa?->user?->name ?? '');

      $tahunLulus = (int) now()->year;
      if (preg_match('/\/(\d{4})/', (string) $ta->tahun_ajaran, $matches)) {
          $tahunLulus = (int) $matches[1];
      } elseif (preg_match('/(\d{4})/', (string) $ta->tahun_ajaran, $matches)) {
          $tahunLulus = (int) $matches[1];
      }

      $archiveableMap[$ta->id] = [
          'judul' => $ta->judul ?? '',
          'penulis' => $penulisNama,
          'nim' => $ta->mahasiswa?->nim ?? '',
          'prodi' => $ta->prodi ?? 'S1 Informatika',
          'tahun_lulus' => $tahunLulus,
          'nama_dospem_1' => $ta->pembimbing1?->user?->name ?? '',
          'nama_dospem_2' => $ta->pembimbing2?->user?->name ?? '',
          'abstrak' => $ta->abstrak ?? '',
      ];
  }
  $shouldOpenUpload = (bool) (($openUpload ?? false) || $errors->hasAny([
      'tugas_akhir_id', 'judul', 'penulis', 'nim', 'prodi', 'tahun_lulus',
      'nama_dospem_1', 'nama_dospem_2', 'kata_kunci', 'abstrak', 'file_dokumen',
  ]));
@endphp

@section('content')
<script type="application/json" id="arsip-ta-map">@json($archiveableMap)</script>
<div class="d-flex flex-column gap-3"
     x-data="{
       uploadModal: @js($shouldOpenUpload),
       taMap: JSON.parse(document.getElementById('arsip-ta-map')?.textContent || '{}'),
       selectedTaId: @js((string) old('tugas_akhir_id', '')),
       judul: @js(old('judul', '')),
       penulis: @js(old('penulis', '')),
       nim: @js(old('nim', '')),
       prodi: @js(old('prodi', 'S1 Informatika')),
       tahunLulus: @js(old('tahun_lulus', (int) now()->year)),
       dospem1: @js(old('nama_dospem_1', '')),
       dospem2: @js(old('nama_dospem_2', '')),
       abstrak: @js(old('abstrak', '')),
       fillFromTa() {
         const item = this.taMap[this.selectedTaId];
         if (!item) return;
         this.judul = item.judul;
         this.penulis = item.penulis;
         this.nim = item.nim;
         this.prodi = item.prodi;
         this.tahunLulus = item.tahun_lulus;
         this.dospem1 = item.nama_dospem_1;
         this.dospem2 = item.nama_dospem_2;
         this.abstrak = item.abstrak;
       }
     }">

  <!-- Header Halaman Akademik -->
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 pb-3 border-bottom">
    <div>
      <h1 class="h4 fw-bold text-dark mb-1">Pustaka Arsip Tugas Akhir FITE</h1>
      <p class="text-secondary small mb-0">Repositori digital naskah tugas akhir lulus final dan telah terverifikasi Clear &amp; Final Perpustakaan.</p>
    </div>

    @if (auth()->user()->isTA())
      <a href="{{ route('arsip.create') }}"
         class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5 flex-shrink-0"
         style="height: 34px;">
        <i class="bi bi-cloud-arrow-up"></i>
        <span>Unggah Arsip</span>
      </a>
    @else
      <div class="badge bg-light text-secondary border px-2.5 py-1.5 fw-normal align-self-start align-self-md-center">
        Akses: <strong class="text-dark">Katalog Publik</strong>
      </div>
    @endif
  </div>

  @if (auth()->user()->isTA() && $pendingPerpustakaanTugasAkhir->isNotEmpty())
  <!-- Antrean Verifikasi Clear & Final Perpustakaan (Khusus Teaching Assistant) -->
  <div class="card shadow-sm border-light-subtle">
    <div class="card-header bg-white border-bottom py-2.5 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div class="d-flex align-items-center gap-2">
        <i class="bi bi-patch-check text-success"></i>
        <h2 class="h6 fw-bold text-dark mb-0">Verifikasi Clear &amp; Final Perpustakaan</h2>
      </div>
      <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
        {{ $pendingPerpustakaanTugasAkhir->count() }} Menunggu Clear
      </span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
        <thead class="table-light">
          <tr>
            <th class="py-2 px-3">Tugas Akhir</th>
            <th class="py-2 px-3">Mahasiswa</th>
            <th class="py-2 px-3">Status Akhir</th>
            <th class="py-2 px-3 text-end">Verifikasi Perpustakaan</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($pendingPerpustakaanTugasAkhir as $pendingTa)
            @php
              $pendingNames = $pendingTa->anggota->isNotEmpty()
                  ? $pendingTa->anggota->map(fn ($m) => $m->user?->name)->filter()->implode(', ')
                  : ($pendingTa->mahasiswa?->user?->name ?? 'Mahasiswa');
            @endphp
            <tr>
              <td class="px-3 py-2.5" style="max-width: 320px;">
                <p class="fw-semibold text-dark mb-0 lh-sm">{{ $pendingTa->judul }}</p>
                <span class="text-secondary small">{{ $pendingTa->prodi }} &middot; {{ $pendingTa->tahun_ajaran }}</span>
              </td>
              <td class="px-3 py-2.5">
                <span class="text-dark">{{ $pendingNames }}</span>
                @if ($pendingTa->mahasiswa?->nim)
                  <span class="text-secondary small d-block">{{ $pendingTa->mahasiswa->nim }}</span>
                @endif
              </td>
              <td class="px-3 py-2.5 text-nowrap">
                <span class="badge bg-success-subtle text-success border border-success-subtle">
                  {{ $pendingTa->status === 'selesai' ? 'Selesai' : 'Lulus Final' }}
                </span>
              </td>
              <td class="px-3 py-2.5 text-end">
                <form action="{{ route('arsip.perpustakaan.clear', $pendingTa) }}" method="POST"
                      class="d-inline-flex flex-wrap align-items-center justify-content-end gap-2">
                  @csrf
                  @method('PATCH')
                  <input type="text"
                         name="catatan_perpustakaan"
                         maxlength="500"
                         placeholder="Catatan singkat (opsional)"
                         class="form-control form-control-sm"
                         style="width: 210px; height: 34px; font-size: 0.78rem;">
                  <button type="submit"
                          class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1.5 text-nowrap"
                          style="height: 34px;">
                    <i class="bi bi-check2-circle"></i>
                    <span>Tandai Clear</span>
                  </button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @error('tugas_akhir')
      <div class="card-footer bg-danger-subtle text-danger small py-2 px-3">{{ $message }}</div>
    @enderror
  </div>
  @endif

  <!-- Search Bar & Filters Form -->
  <div class="card shadow-sm border-light-subtle">
    <div class="card-body p-3 p-md-4">
      <form method="GET" action="{{ route('arsip.index') }}" class="d-flex flex-column gap-3">
        @if (request('prodi') && request('prodi') !== 'all')
          <input type="hidden" name="prodi" value="{{ request('prodi') }}">
        @endif

        <!-- Big Search Input -->
        <div class="input-group">
          <span class="input-group-text bg-light border-end-0 text-secondary">
            <i class="bi bi-search"></i>
          </span>
          <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari judul, penulis, NIM, pembimbing, atau kata kunci..."
                 class="form-control bg-light border-start-0 ps-0" style="font-size: 0.875rem; height: 38px;">
          <button type="submit" class="btn btn-dark px-3" style="height: 38px;">Cari</button>
        </div>

        <!-- Filter Pills Row -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1" style="font-size: 0.8125rem;">

          <!-- Filter Prodi Pills -->
          <div class="d-flex flex-wrap align-items-center gap-1.5">
            <span class="text-secondary fw-semibold me-1">Program Studi:</span>
            <a href="{{ route('arsip.index', array_merge(request()->query(), ['prodi' => 'all'])) }}"
               class="badge {{ !request('prodi') || request('prodi') === 'all' ? 'bg-dark text-white' : 'bg-light text-dark border' }} text-decoration-none py-1.5 px-2.5">
              Semua Prodi
            </a>
            <a href="{{ route('arsip.index', array_merge(request()->query(), ['prodi' => 'S1 Informatika'])) }}"
               class="badge {{ request('prodi') === 'S1 Informatika' ? 'bg-dark text-white' : 'bg-light text-dark border' }} text-decoration-none py-1.5 px-2.5">
              S1 Informatika
            </a>
            <a href="{{ route('arsip.index', array_merge(request()->query(), ['prodi' => 'S1 Sistem Informasi'])) }}"
               class="badge {{ request('prodi') === 'S1 Sistem Informasi' ? 'bg-dark text-white' : 'bg-light text-dark border' }} text-decoration-none py-1.5 px-2.5">
              S1 Sistem Informasi
            </a>
            <a href="{{ route('arsip.index', array_merge(request()->query(), ['prodi' => 'S1 Teknik Elektro'])) }}"
               class="badge {{ request('prodi') === 'S1 Teknik Elektro' ? 'bg-dark text-white' : 'bg-light text-dark border' }} text-decoration-none py-1.5 px-2.5">
              S1 Teknik Elektro
            </a>
          </div>

          <!-- Filter Tahun Dropdown -->
          <div class="d-flex align-items-center gap-2">
            <label for="tahunSelect" class="text-secondary small fw-semibold text-nowrap mb-0">Tahun Lulus:</label>
            <select id="tahunSelect" name="tahun" onchange="this.form.submit()" class="form-select form-select-sm py-1" style="width: auto; min-width: 145px; font-size: 0.8125rem;">
              <option value="all">Semua Tahun</option>
              @foreach ($availableYears as $year)
                <option value="{{ $year }}" {{ request('tahun') == $year ? 'selected' : '' }}>{{ $year }}</option>
              @endforeach
            </select>
          </div>

        </div>

      </form>
    </div>
  </div>

  <!-- Tabel Naskah Skripsi FITE -->
  <div class="card shadow-sm border-light-subtle">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
        <thead class="table-light">
          <tr>
            <th class="py-2.5 px-3">Judul Naskah Skripsi</th>
            <th class="py-2.5 px-3">Penulis &amp; NIM</th>
            <th class="py-2.5 px-3">Prodi &amp; Tahun</th>
            <th class="py-2.5 px-3">Dosen Pembimbing</th>
            <th class="py-2.5 px-3">Kata Kunci</th>
            <th class="py-2.5 px-3 text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($arsipList as $item)
            <tr>
              <td class="px-3 py-3" style="max-width: 320px;">
                <p class="fw-bold text-dark mb-1 lh-sm">{{ $item->judul }}</p>
                <p class="text-secondary small mb-1 line-clamp-2">{{ $item->abstrak }}</p>
                @if ($item->perpustakaan_clear_at)
                  <span class="badge bg-success-subtle text-success border border-success-subtle fw-medium">
                    <i class="bi bi-patch-check me-1"></i>Clear Perpustakaan
                  </span>
                @endif
              </td>
              <td class="px-3 py-3 text-nowrap">
                <p class="fw-semibold text-dark mb-0">{{ $item->penulis }}</p>
                <p class="text-secondary small mb-0">{{ $item->nim }}</p>
              </td>
              <td class="px-3 py-3 text-nowrap">
                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle d-block mb-1 text-center">{{ $item->prodi }}</span>
                <span class="text-secondary small d-block text-center">Lulus: {{ $item->tahun_lulus }}</span>
              </td>
              <td class="px-3 py-3 text-nowrap">
                <p class="fw-medium text-dark mb-0">{{ $item->nama_dospem_1 }}</p>
                @if ($item->nama_dospem_2)
                  <p class="text-secondary small mb-0">{{ $item->nama_dospem_2 }}</p>
                @endif
              </td>
              <td class="px-3 py-3" style="max-width: 220px;">
                <div class="d-flex flex-wrap gap-1">
                  @foreach (array_filter(array_map('trim', explode(',', (string) $item->kata_kunci))) as $kw)
                    <span class="badge bg-light text-secondary border">{{ $kw }}</span>
                  @endforeach
                </div>
              </td>
              <td class="px-3 py-3 text-end text-nowrap">
                <div class="d-inline-flex align-items-center gap-1.5">
                  <a href="{{ route('arsip.show', $item) }}"
                     class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5"
                     style="height: 34px;">
                    <i class="bi bi-eye"></i>
                    <span>Detail</span>
                  </a>
                  <a href="{{ route('arsip.download', $item) }}"
                     class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1.5"
                     style="height: 34px;">
                    <i class="bi bi-download"></i>
                    <span>Unduh</span>
                  </a>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="py-5 text-center">
                <i class="bi bi-journal-x fs-2 text-secondary d-block mb-2"></i>
                <p class="fw-semibold text-dark mb-1">
                  {{ request()->hasAny(['q', 'prodi', 'tahun']) ? 'Tidak ada arsip yang sesuai dengan kriteria pencarian.' : 'Belum ada arsip tugas akhir.' }}
                </p>
                @if (request()->hasAny(['q', 'prodi', 'tahun']))
                  <a href="{{ route('arsip.index') }}" class="btn btn-outline-dark btn-sm mt-2" style="height: 34px;">Reset</a>
                @elseif (auth()->user()->isTA())
                  <p class="text-secondary small mb-0">Verifikasi Clear Perpustakaan terlebih dahulu, lalu klik Unggah Arsip untuk memublikasikan naskah.</p>
                @endif
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($arsipList->hasPages())
      <div class="card-footer bg-light p-3">
        {{ $arsipList->links() }}
      </div>
    @endif
  </div>

  @if (auth()->user()->isTA())
  <!-- MODAL: UNGGAH ARSIP TUGAS AKHIR (Teaching Assistant) -->
  <div x-show="uploadModal" x-cloak class="modal-backdrop-custom">
    <div class="modal-dialog modal-dialog-centered w-100 mx-3" style="max-width: 560px;" @click.away="uploadModal = false">
      <div class="modal-content bg-white shadow-lg border-0 rounded-3">

        <div class="modal-header border-bottom py-3 px-4">
          <div>
            <h5 class="modal-title fs-6 fw-bold text-dark mb-0">Unggah Naskah Arsip Tugas Akhir</h5>
            <p class="text-secondary small mb-0">Hanya TA lulus final yang telah Clear &amp; Final Perpustakaan yang dapat dipilih.</p>
          </div>
          <button type="button" class="btn-close" @click="uploadModal = false"></button>
        </div>

        <form action="{{ route('arsip.store') }}" method="POST" enctype="multipart/form-data">
          @csrf
          <div class="modal-body p-4 d-flex flex-column gap-3" style="font-size: 0.8125rem; max-height: 70vh; overflow-y: auto;">

            <div>
              <label class="form-label fw-semibold text-secondary small mb-1">Tugas Akhir Lulus Final <span class="text-danger">*</span></label>
              <select name="tugas_akhir_id"
                      x-model="selectedTaId"
                      @change="fillFromTa()"
                      required
                      class="form-select form-select-sm">
                <option value="">Pilih Tugas Akhir</option>
                @foreach ($archiveableTugasAkhir as $ta)
                  <option value="{{ $ta->id }}" @selected(old('tugas_akhir_id') == $ta->id)>{{ $ta->judul }} — {{ $ta->mahasiswa?->user?->name ?? 'Mahasiswa' }}</option>
                @endforeach
              </select>
              @error('tugas_akhir_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
              @if ($archiveableTugasAkhir->isEmpty())
                <div class="form-text">Belum ada Tugas Akhir berstatus Clear &amp; Final Perpustakaan yang belum diarsipkan.</div>
              @endif
            </div>

            <div>
              <label class="form-label fw-semibold text-secondary small mb-1">Judul Lengkap Tugas Akhir</label>
              <input type="text" name="judul" x-model="judul" required placeholder="Judul naskah tugas akhir..." class="form-control form-control-sm">
              @error('judul')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

            <div class="row g-2">
              <div class="col-6">
                <label class="form-label fw-semibold text-secondary small mb-1">Nama Penulis</label>
                <input type="text" name="penulis" x-model="penulis" required placeholder="Grace Hutapea" class="form-control form-control-sm">
                @error('penulis')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
              </div>
              <div class="col-6">
                <label class="form-label fw-semibold text-secondary small mb-1">NIM</label>
                <input type="text" name="nim" x-model="nim" required placeholder="12S20011" class="form-control form-control-sm">
                @error('nim')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
              </div>
            </div>

            <div class="row g-2">
              <div class="col-6">
                <label class="form-label fw-semibold text-secondary small mb-1">Program Studi</label>
                <select name="prodi" x-model="prodi" required class="form-select form-select-sm">
                  <option value="S1 Informatika">S1 Informatika</option>
                  <option value="S1 Sistem Informasi">S1 Sistem Informasi</option>
                  <option value="S1 Teknik Elektro">S1 Teknik Elektro</option>
                </select>
                @error('prodi')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
              </div>
              <div class="col-6">
                <label class="form-label fw-semibold text-secondary small mb-1">Tahun Lulus</label>
                <input type="number" name="tahun_lulus" x-model="tahunLulus" min="2010" max="2030" required class="form-control form-control-sm">
                @error('tahun_lulus')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
              </div>
            </div>

            <div class="row g-2">
              <div class="col-6">
                <label class="form-label fw-semibold text-secondary small mb-1">Nama Pembimbing 1</label>
                <input type="text" name="nama_dospem_1" x-model="dospem1" required placeholder="Nama pembimbing utama" class="form-control form-control-sm">
                @error('nama_dospem_1')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
              </div>
              <div class="col-6">
                <label class="form-label fw-semibold text-secondary small mb-1">Nama Pembimbing 2 (Opsional)</label>
                <input type="text" name="nama_dospem_2" x-model="dospem2" placeholder="Nama pembimbing pendamping" class="form-control form-control-sm">
                @error('nama_dospem_2')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
              </div>
            </div>

            <div>
              <label class="form-label fw-semibold text-secondary small mb-1">Kata Kunci (Pisahkan dengan koma)</label>
              <input type="text" name="kata_kunci" value="{{ old('kata_kunci') }}" required placeholder="IoT, Deep Learning, Danau Toba" class="form-control form-control-sm">
              @error('kata_kunci')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

            <div>
              <label class="form-label fw-semibold text-secondary small mb-1">Abstrak Ringkas</label>
              <textarea name="abstrak" x-model="abstrak" rows="3" required placeholder="Tuliskan ringkasan tujuan, metodologi, dan hasil utama..." class="form-control form-control-sm"></textarea>
              @error('abstrak')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

            <div>
              <label class="form-label fw-semibold text-secondary small mb-1">File Naskah Lengkap (PDF Maks. 50MB)</label>
              <input type="file" name="file_dokumen" required accept=".pdf" class="form-control form-control-sm">
              @error('file_dokumen')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

          </div>

          <div class="modal-footer border-top py-2.5 px-4 d-flex justify-content-end gap-2">
            <button type="button" @click="uploadModal = false" class="btn btn-outline-secondary btn-sm" style="height: 34px;">Batal</button>
            <button type="submit" class="btn btn-dark btn-sm" style="height: 34px;">Simpan</button>
          </div>
        </form>

      </div>
    </div>
  </div>
  @endif

</div>
@endsection
