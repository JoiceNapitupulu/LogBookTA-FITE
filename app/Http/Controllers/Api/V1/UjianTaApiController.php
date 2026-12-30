<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewExamRevisionRequest;
use App\Http\Requests\StoreExamRevisionRequest;
use App\Http\Requests\StoreUjianResultRequest;
use App\Http\Requests\StoreUjianTaRequest;
use App\Http\Resources\UjianTaResource;
use App\Models\UjianTa;
use App\Notifications\AcademicStatusNotification;
use App\Services\UjianTaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UjianTaApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        $query = UjianTa::with([
            'tugasAkhir.mahasiswa.user',
            'tugasAkhir.anggota.user',
            'penguji1.user',
            'penguji2.user',
        ]);

        if ($user->isMahasiswa()) {
            $ta = $user->tugasAkhir();
            $query->where('tugas_akhir_id', $ta?->id ?? 0);
        } elseif ($user->isDosen()) {
            $dosenProfile = $user->dosenProfile;
            if (! $dosenProfile) {
                $query->whereRaw('1 = 0');
            } elseif (! $user->isKoordinator()) {
                $query->where(function ($outer) use ($dosenProfile) {
                    $outer->whereHas('tugasAkhir', fn ($q) => $q->where('dosen_pembimbing_1_id', $dosenProfile->id)->orWhere('dosen_pembimbing_2_id', $dosenProfile->id))
                        ->orWhere('dosen_penguji_1_id', $dosenProfile->id)
                        ->orWhere('dosen_penguji_2_id', $dosenProfile->id);
                });
            } elseif ($dosenProfile->prodi) {
                $koorProdi = $dosenProfile->prodi;
                $query->where(function ($outer) use ($dosenProfile, $koorProdi) {
                    $outer->whereHas('tugasAkhir', fn ($q) => $q->where('prodi', $koorProdi)
                        ->orWhere('dosen_pembimbing_1_id', $dosenProfile->id)
                        ->orWhere('dosen_pembimbing_2_id', $dosenProfile->id))
                        ->orWhere('dosen_penguji_1_id', $dosenProfile->id)
                        ->orWhere('dosen_penguji_2_id', $dosenProfile->id);
                });
            }
        } elseif ($user->isBaak()) {
            $query->where('status_persetujuan_pembimbing', 'diizinkan')
                ->whereNotNull('dosen_penguji_1_id')
                ->whereNotNull('dosen_penguji_2_id');
        }

        if ($request->filled('jenis_ujian')) {
            $query->where('jenis_ujian', (string) $request->query('jenis_ujian'));
        }
        if ($request->filled('status_ujian')) {
            $query->where('status_ujian', (string) $request->query('status_ujian'));
        }

        return $this->paginated($query->latest('id')->paginate($perPage), UjianTaResource::class);
    }

    public function show(Request $request, UjianTa $ujian): JsonResponse
    {
        $user = $request->user();
        $ujian->load(['tugasAkhir.anggota.user', 'tugasAkhir.mahasiswa.user', 'penguji1.user', 'penguji2.user']);
        $ta = $ujian->tugasAkhir;

        $allowed = false;
        if ($user->isMahasiswa()) {
            $allowed = $ta !== null && $ta->isAnggota($user);
        } elseif ($user->isBaak() || $user->isTA()) {
            $allowed = true;
        } elseif ($user->isDosen()) {
            $dosenId = (int) ($user->dosenProfile?->id ?? 0);
            $isPembimbing = $ta !== null && $user->isPembimbingOf($ta);
            $isPenguji = $dosenId > 0 && ($dosenId === (int) $ujian->dosen_penguji_1_id || $dosenId === (int) $ujian->dosen_penguji_2_id);
            $isKoorProdi = $user->isKoordinator() && (! $user->dosenProfile?->prodi || ($ta && $user->dosenProfile->prodi === $ta->prodi));
            $allowed = $isPembimbing || $isPenguji || $isKoorProdi;
        }

        abort_unless($allowed, 403, 'Akses ditolak: Anda tidak berwenang melihat data ujian ini.');

        return $this->ok(new UjianTaResource($ujian));
    }

    public function store(StoreUjianTaRequest $request, UjianTaService $ujianService): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isMahasiswa(), 403, 'Hanya Mahasiswa yang berwenang mendaftar ujian TA.');

        $ta = $user->tugasAkhir();
        if (! $ta) {
            return $this->fail('Anda belum terdaftar dalam Tugas Akhir aktif.', 422);
        }
        abort_unless($ta->isAnggota($user), 403, 'Anda bukan anggota kelompok Tugas Akhir ini.');

        $validated = $request->validated();
        unset($validated['konfirmasi_persetujuan_pembimbing']);

        $eligibility = $ujianService->checkRegistrationEligibility($ta, $validated['jenis_ujian']);
        if ($eligibility['error'] !== null) {
            return $this->fail($eligibility['error'], 422);
        }

        $latest = $eligibility['latest'];
        $isRepeat = $latest && ($latest->status_persetujuan_pembimbing === 'tidak_diizinkan' || $latest->status_ujian === 'tidak_lulus');

        $validated['tugas_akhir_id'] = $ta->id;
        $validated['status_persetujuan_pembimbing'] = 'menunggu_verifikasi';
        $validated['batch_pengajuan'] = ($latest?->batch_pengajuan ?? 0) + ($isRepeat ? 1 : ($latest ? 0 : 1));
        $validated['status_dokumen'] = 'menunggu_verifikasi';
        $validated['status_ujian'] = 'diajukan';

        if ($request->hasFile('file_persyaratan')) {
            $validated['file_persyaratan'] = $request->file('file_persyaratan')->store('uploads/persyaratan', 'public');
        }
        foreach (['file_bukti_plagiarisme', 'file_persetujuan_naskah'] as $field) {
            if ($request->hasFile($field)) {
                $validated[$field] = $request->file($field)->store('uploads/persyaratan-ujian', 'public');
            }
        }

        $existingExaminers = UjianTa::where('tugas_akhir_id', $ta->id)
            ->whereNotNull('dosen_penguji_1_id')
            ->whereNotNull('dosen_penguji_2_id')
            ->orderByDesc('id')
            ->first(['dosen_penguji_1_id', 'dosen_penguji_2_id']);
        if ($existingExaminers) {
            $validated['dosen_penguji_1_id'] = $existingExaminers->dosen_penguji_1_id;
            $validated['dosen_penguji_2_id'] = $existingExaminers->dosen_penguji_2_id;
        }

        $ujian = $ujianService->createRegistration($validated);
        $ujian->load(['tugasAkhir', 'penguji1.user', 'penguji2.user']);

        return $this->created(new UjianTaResource($ujian), 'Form Siap Maju berhasil dikirim.');
    }

    /**
     * Persetujuan paralel Form Siap Maju oleh Dosen Pembimbing (P1 & P2).
     */
    public function verifikasi(Request $request, UjianTa $ujian): JsonResponse
    {
        $user = $request->user();
        $ujian->loadMissing('tugasAkhir');
        $dosenId = (int) ($user?->dosenProfile?->id ?? 0);
        $ta = $ujian->tugasAkhir;

        abort_unless(
            $user && $user->isDosen() && $dosenId > 0 && $ta && $user->isPembimbingOf($ta),
            403,
            'Hanya Dosen Pembimbing kelompok ini yang berwenang memproses Form Siap Maju.'
        );

        if (! $ujian->canBeApprovedBySupervisor($dosenId)) {
            return $this->fail('Persetujuan Form Siap Maju untuk ujian ini sudah terkunci.', 409);
        }

        $validated = $request->validate([
            'status_persetujuan_pembimbing' => ['required', 'in:diizinkan,tidak_diizinkan'],
            'catatan_persetujuan_pembimbing' => ['nullable', 'required_if:status_persetujuan_pembimbing,tidak_diizinkan', 'string', 'max:2000'],
        ]);

        $error = DB::transaction(function () use ($ujian, $dosenId, $validated) {
            $locked = UjianTa::with('tugasAkhir')->lockForUpdate()->findOrFail($ujian->id);
            if (! $locked->canBeApprovedBySupervisor($dosenId)) {
                return 'Persetujuan Form Siap Maju untuk ujian ini sudah terkunci.';
            }

            $lockedTa = $locked->tugasAkhir;
            $isDual = $lockedTa?->dosen_pembimbing_1_id && $lockedTa?->dosen_pembimbing_2_id;
            $updates = [];

            if ($isDual) {
                $field = (int) $lockedTa->dosen_pembimbing_1_id === $dosenId
                    ? 'persetujuan_pembimbing_1'
                    : 'persetujuan_pembimbing_2';
                $locked->{$field} = $validated['status_persetujuan_pembimbing'];
                $p1Ok = $locked->persetujuan_pembimbing_1 === 'diizinkan';
                $p2Ok = $locked->persetujuan_pembimbing_2 === 'diizinkan';
                $updates['persetujuan_pembimbing_1'] = $locked->persetujuan_pembimbing_1;
                $updates['persetujuan_pembimbing_2'] = $locked->persetujuan_pembimbing_2;
                $updates['status_persetujuan_pembimbing'] = $validated['status_persetujuan_pembimbing'] === 'tidak_diizinkan'
                    ? 'tidak_diizinkan'
                    : ($p1Ok && $p2Ok ? 'diizinkan' : 'menunggu_verifikasi');
            } else {
                $updates['status_persetujuan_pembimbing'] = $validated['status_persetujuan_pembimbing'];
            }

            if ($updates['status_persetujuan_pembimbing'] === 'diizinkan') {
                $updates['status_dokumen'] = 'berkas_lengkap';
            } elseif ($updates['status_persetujuan_pembimbing'] === 'tidak_diizinkan') {
                $updates['status_dokumen'] = 'menunggu_verifikasi';
            }

            $updates['catatan_persetujuan_pembimbing'] = $validated['catatan_persetujuan_pembimbing'] ?? null;
            $updates['pengajuan_ulang_setelah'] = $validated['status_persetujuan_pembimbing'] === 'tidak_diizinkan'
                ? now()->addWeek()
                : null;

            $locked->update($updates);

            return null;
        });

        if ($error !== null) {
            return $this->fail($error, 409);
        }

        $ujian->refresh()->load(['tugasAkhir', 'penguji1.user', 'penguji2.user']);

        return $this->ok(new UjianTaResource($ujian), 'Persetujuan Form Siap Maju berhasil disimpan.');
    }

    /**
     * Penetapan 2 Dosen Penguji tetap (serta tanggal/jam opsional) oleh Koordinator TA seprodi.
     */
    public function tetapkanPenguji(Request $request, UjianTa $ujian, UjianTaService $ujianService): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isKoordinator(), 403, 'Hanya Koordinator TA yang berwenang menetapkan dosen penguji.');
        $ujian->loadMissing('tugasAkhir.batchTa.creator');

        $ta = $ujian->tugasAkhir;
        if ($ta?->batchTa !== null) {
            abort_unless($ta->batchTa->isManagedBy($user), 403, $ta->batchTa->readOnlyMessage());
        } elseif ($ta?->prodi && $user->dosenProfile?->prodi) {
            abort_unless($ta->prodi === $user->dosenProfile->prodi, 403, 'Anda hanya berwenang memproses ujian untuk program studi Anda.');
        }

        $validated = $request->validate([
            'dosen_penguji_1_id' => ['required', 'integer', 'exists:dosen_profiles,id'],
            'dosen_penguji_2_id' => ['required', 'integer', 'exists:dosen_profiles,id', 'different:dosen_penguji_1_id'],
            'tanggal_ujian' => ['nullable', 'date'],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i', 'after:jam_mulai'],
            'catatan_verifikasi_ta' => ['nullable', 'string', 'max:2000'],
        ]);

        $supervisors = array_filter([
            (int) $ta?->dosen_pembimbing_1_id,
            (int) $ta?->dosen_pembimbing_2_id,
        ]);
        if (in_array((int) $validated['dosen_penguji_1_id'], $supervisors, true)
            || in_array((int) $validated['dosen_penguji_2_id'], $supervisors, true)) {
            return $this->fail('Dosen Pembimbing tim ini tidak boleh ditunjuk sebagai Dosen Penguji.', 422);
        }

        $error = $ujianService->assignExaminersAndScheduleByKoordinator($ujian, $validated, $user->id);
        if ($error !== null) {
            return $this->fail($error, 422);
        }

        $ujian->refresh()->load(['tugasAkhir', 'penguji1.user', 'penguji2.user']);

        return $this->ok(new UjianTaResource($ujian), '2 Dosen Penguji tetap berhasil ditetapkan.');
    }

    /**
     * Penjadwalan ruangan & tautan Zoom oleh BAAK (validasi anti-bentrok).
     */
    public function alokasiFasilitas(Request $request, UjianTa $ujian, UjianTaService $ujianService): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isBaak(), 403, 'Hanya BAAK yang berwenang menetapkan ruangan dan fasilitas ujian.');

        if ($ujian->status_persetujuan_pembimbing !== 'diizinkan') {
            return $this->fail('Form Siap Maju belum diizinkan oleh Dosen Pembimbing.', 422);
        }
        if (! $ujian->dosen_penguji_1_id || ! $ujian->dosen_penguji_2_id) {
            return $this->fail('2 Dosen Penguji belum ditetapkan oleh Koordinator TA.', 422);
        }

        $hasKoordinatorSchedule = $ujian->tanggal_ujian !== null
            && ! empty($ujian->jam_mulai)
            && ! empty($ujian->jam_selesai);

        $validated = $request->validate([
            'tanggal_ujian' => [$hasKoordinatorSchedule ? 'nullable' : 'required', 'date'],
            'ruangan' => ['required', 'string', 'max:100'],
            'jam_mulai' => [$hasKoordinatorSchedule ? 'nullable' : 'required', 'date_format:H:i'],
            'jam_selesai' => [$hasKoordinatorSchedule ? 'nullable' : 'required', 'date_format:H:i', 'after:jam_mulai'],
            'link_zoom' => ['nullable', 'url', 'max:255'],
        ]);

        $error = $ujianService->plotSchedule($ujian, $validated);
        if ($error !== null) {
            return $this->fail($error, 422);
        }

        $ujian->refresh()->load(['tugasAkhir.anggota.user', 'tugasAkhir.mahasiswa.user', 'penguji1.user', 'penguji2.user']);
        $displayDate = $ujian->tanggal_ujian?->format('Y-m-d') ?? '-';
        $displayTime = $ujian->jam_mulai ? substr((string) $ujian->jam_mulai, 0, 5) : '-';
        $recipients = $ujian->tugasAkhir
            ? $ujian->tugasAkhir->anggota->pluck('user')->push($ujian->tugasAkhir->mahasiswa?->user)->filter()->unique('id')
            : collect();
        $recipients->each(fn ($r) => $r->notify(new AcademicStatusNotification(
            'Jadwal ujian diterbitkan',
            "Jadwal {$ujian->jenis_ujian_label} pada {$displayDate} pukul {$displayTime} di {$validated['ruangan']}.",
            route('ujian.index')
        )));

        return $this->ok(new UjianTaResource($ujian), 'Jadwal, ruangan, dan tautan Zoom berhasil diterbitkan.');
    }

    public function simpanHasil(StoreUjianResultRequest $request, UjianTa $ujian, UjianTaService $ujianService): JsonResponse
    {
        $user = $request->user();
        $ujian->loadMissing('tugasAkhir');
        $dosenId = (int) ($user?->dosenProfile?->id ?? 0);
        $isPenguji = $user && $user->isDosen() && $dosenId > 0
            && ($dosenId === (int) $ujian->dosen_penguji_1_id || $dosenId === (int) $ujian->dosen_penguji_2_id);

        abort_unless(($user && $user->isKoordinator()) || $isPenguji, 403, 'Hanya Koordinator TA atau Dosen Penguji yang berwenang menetapkan hasil ujian.');

        if (! in_array($ujian->status_ujian, ['terjadwal', 'revisi', 'lulus', 'tidak_lulus'], true) || ! $ujian->tanggal_ujian) {
            return $this->fail('Hasil ujian hanya dapat diinput setelah ujian berstatus Terjadwal.', 422);
        }

        $validated = $request->validated();
        if (in_array($validated['status_ujian'], ['revisi', 'revisi_minor', 'revisi_mayor'], true) && blank($validated['catatan_hasil_ujian'] ?? null)) {
            return $this->fail('Catatan revisi wajib diisi untuk hasil Perbaikan Minor / Mayor.', 422);
        }

        $error = $ujianService->recordResult($ujian, $validated);
        if ($error !== null) {
            return $this->fail($error, 422);
        }

        $ujian->refresh()->load(['tugasAkhir', 'penguji1.user', 'penguji2.user']);

        return $this->ok(new UjianTaResource($ujian), 'Hasil asesmen ujian berhasil disimpan.');
    }

    public function submitRevisi(StoreExamRevisionRequest $request, UjianTa $ujian, UjianTaService $ujianService): JsonResponse
    {
        $validated = $request->validated();
        $filePath = $request->hasFile('file_revisi_mahasiswa')
            ? $request->file('file_revisi_mahasiswa')->store('uploads/revisi-sidang', 'public')
            : null;

        $ujianService->submitRevision($ujian, $filePath, $validated['link_revisi_mahasiswa'] ?? null);
        $ujian->refresh()->load(['tugasAkhir', 'penguji1.user', 'penguji2.user']);

        return $this->ok(new UjianTaResource($ujian), 'Berkas revisi pasca-ujian berhasil dikirim.');
    }

    public function reviewRevisi(ReviewExamRevisionRequest $request, UjianTa $ujian, UjianTaService $ujianService): JsonResponse
    {
        $validated = $request->validated();
        $dosenId = (int) $request->user()->dosenProfile->id;
        $outcome = $ujianService->reviewRevision(
            $ujian,
            $dosenId,
            $validated['keputusan'],
            $validated['catatan_revisi_penguji'] ?? null
        );

        $ujian->refresh()->load(['tugasAkhir', 'penguji1.user', 'penguji2.user']);

        $msg = $outcome['rejected']
            ? 'Catatan perbaikan ulang berhasil dikirim kepada mahasiswa.'
            : ($outcome['finalized']
                ? 'Seluruh pihak menyetujui revisi. Status ujian naik menjadi LULUS dan dikunci permanen.'
                : 'Persetujuan revisi tercatat. Menunggu pihak lainnya.');

        return $this->ok(new UjianTaResource($ujian), $msg);
    }
}
