<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\EnrollBatchRequest;
use App\Http\Requests\StoreBatchTaRequest;
use App\Http\Requests\UpdateBatchQuotaRequest;
use App\Http\Requests\UpdateBatchTaRequest;
use App\Http\Resources\BatchTaResource;
use App\Models\BatchDosenQuota;
use App\Models\BatchEnrollment;
use App\Models\BatchTa;
use App\Models\TugasAkhir;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BatchTaApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        if ($user->isMahasiswa()) {
            if (! $user->isMahasiswaTa()) {
                return $this->ok([], 'OK', 200, [
                    'current_page' => 1,
                    'per_page' => $perPage,
                    'total' => 0,
                    'last_page' => 1,
                ]);
            }

            $prodi = $user->mahasiswaProfile?->prodi;
            $query = BatchTa::query()
                ->with('creator')
                ->withCount(['topikTa', 'enrollments'])
                ->buka()
                ->when($prodi, fn ($q) => $q->forProdi($prodi))
                ->terbaru();

            $paginator = $query->paginate($perPage);

            return $this->paginated($paginator, BatchTaResource::class);
        }

        $query = BatchTa::query()
            ->with('creator')
            ->withCount(['tugasAkhirPeriode', 'topikTa', 'enrollments'])
            ->terbaru();

        $rawProdi = trim((string) $request->query('prodi', ''));
        if (in_array($rawProdi, BatchTa::PRODI_LIST, true)) {
            $query->forProdi($rawProdi);
        }

        $selectedStatus = $request->query('status');
        if ($selectedStatus === BatchTa::STATUS_BUKA) {
            $query->buka();
        } elseif ($selectedStatus === BatchTa::STATUS_TUTUP) {
            $query->where(function ($q) {
                $q->whereNull('enroll_key')
                    ->orWhere('status', BatchTa::STATUS_TUTUP);
            });
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('tahun_ajaran', 'like', "%{$search}%")
                    ->orWhere('prodi', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate($perPage);
        $paginator->getCollection()->each(function (BatchTa $batch): void {
            $batch->tugas_akhir_periode_count = TugasAkhir::aktif()->forBatch($batch)->count();
        });

        return $this->paginated($paginator, BatchTaResource::class);
    }

    public function show(Request $request, BatchTa $batchTa): JsonResponse
    {
        $user = $request->user();

        if ($user->isMahasiswa()) {
            abort_unless($user->isMahasiswaTa(), 403, 'Ruang TA hanya tersedia untuk mahasiswa Tugas Akhir.');
            $mhs = $user->mahasiswaProfile;
            abort_unless(
                $batchTa->isCompatibleWithProdi($mhs?->prodi),
                403,
                "Ruang TA ini khusus untuk program studi {$batchTa->prodi}."
            );
            $isEnrolled = $batchTa->enrollments()->where('mahasiswa_id', $mhs->id)->exists();
            abort_unless($isEnrolled || $batchTa->isBuka(), 404, 'Ruang TA tidak ditemukan.');

            $batchTa->load(['creator'])->loadCount(['topikTa', 'enrollments']);

            return $this->ok(new BatchTaResource($batchTa));
        }

        $batchTa->load(['creator', 'dosenQuotas.dosen.user'])
            ->loadCount(['topikTa', 'enrollments']);
        $batchTa->tugas_akhir_periode_count = TugasAkhir::aktif()->forBatch($batchTa)->count();

        return $this->ok(new BatchTaResource($batchTa));
    }

    public function store(StoreBatchTaRequest $request): JsonResponse
    {
        $batchTa = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $data['created_by'] = Auth::id();
            $data['prodi'] = Auth::user()?->dosenProfile?->prodi ?? 'S1 Sistem Informasi';

            return BatchTa::create($data);
        });

        $batchTa->load('creator');

        return $this->created(new BatchTaResource($batchTa), "Ruang {$batchTa->nama} berhasil dibuat.");
    }

    public function update(UpdateBatchTaRequest $request, BatchTa $batchTa): JsonResponse
    {
        abort_unless($batchTa->isManagedBy($request->user()), 403, $batchTa->readOnlyMessage());

        $batchTa->update($request->validated());
        $batchTa->load('creator');

        return $this->ok(new BatchTaResource($batchTa), "Ruang {$batchTa->nama} berhasil diperbarui.");
    }

    public function destroy(Request $request, BatchTa $batchTa): JsonResponse
    {
        abort_unless($request->user()?->isKoordinator(), 403, 'Hanya Koordinator TA yang berwenang menghapus ruang TA.');
        abort_unless($batchTa->isManagedBy($request->user()), 403, $batchTa->readOnlyMessage());

        $hasData = $batchTa->enrollments()->exists()
            || TugasAkhir::where('batch_ta_id', $batchTa->id)->exists()
            || $batchTa->topikTa()->exists();

        if ($hasData) {
            return $this->fail('Ruang TA tidak dapat dihapus karena sudah memiliki data enrollment, topik, atau Tugas Akhir.', 409);
        }

        $batchTa->delete();

        return $this->ok(null, 'Ruang TA berhasil dihapus.');
    }

    public function updateQuotas(UpdateBatchQuotaRequest $request, BatchTa $batchTa): JsonResponse
    {
        abort_unless($batchTa->isManagedBy($request->user()), 403, $batchTa->readOnlyMessage());

        $quotas = $request->validated('quotas');

        DB::transaction(function () use ($batchTa, $quotas): void {
            foreach ($quotas as $dosenId => $kuotaMaks) {
                if ($kuotaMaks === null) {
                    continue;
                }
                $kuotaInt = (int) $kuotaMaks;
                $existing = BatchDosenQuota::where('batch_ta_id', $batchTa->id)
                    ->where('dosen_id', (int) $dosenId)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $terpakai = max(0, $existing->kuota_maks - $existing->sisa_kuota);
                    $sisaBaru = max(0, $kuotaInt - $terpakai);
                    $existing->update([
                        'kuota_maks' => $kuotaInt,
                        'sisa_kuota' => $sisaBaru,
                    ]);
                } else {
                    BatchDosenQuota::create([
                        'batch_ta_id' => $batchTa->id,
                        'dosen_id' => (int) $dosenId,
                        'kuota_maks' => $kuotaInt,
                        'sisa_kuota' => $kuotaInt,
                    ]);
                }
            }
        });

        $batchTa->load('dosenQuotas.dosen.user');

        return $this->ok(new BatchTaResource($batchTa), 'Kuota bimbingan dosen berhasil diperbarui.');
    }

    public function enroll(EnrollBatchRequest $request, BatchTa $batchTa): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isMahasiswaTa(), 403, 'Hanya mahasiswa TA yang dapat melakukan enrollment.');

        $mahasiswa = $user->mahasiswaProfile;
        abort_unless($mahasiswa !== null, 403);
        abort_unless(
            $batchTa->isCompatibleWithProdi($mahasiswa->prodi),
            403,
            'Anda hanya dapat mendaftar pada ruang TA sesuai program studi Anda.'
        );

        $validated = $request->validated();

        $enrollment = DB::transaction(function () use ($batchTa, $mahasiswa, $validated) {
            $lockedBatch = BatchTa::query()->lockForUpdate()->findOrFail($batchTa->id);

            abort_unless(
                $lockedBatch->isCompatibleWithProdi($mahasiswa->prodi),
                403,
                'Anda hanya dapat mendaftar pada ruang TA sesuai program studi Anda.'
            );

            $providedKey = trim($validated['enroll_key']);
            if (
                ! $lockedBatch->isBuka()
                || ! hash_equals((string) $lockedBatch->enroll_key, $providedKey)
            ) {
                throw ValidationException::withMessages([
                    'enroll_key' => 'Enrollment key tidak valid atau pendaftaran telah ditutup.',
                ]);
            }

            $alreadyEnrolled = BatchEnrollment::query()
                ->where('batch_ta_id', $lockedBatch->id)
                ->where('mahasiswa_id', $mahasiswa->id)
                ->lockForUpdate()
                ->exists();

            if ($alreadyEnrolled) {
                throw ValidationException::withMessages([
                    'enroll_key' => 'Anda sudah terdaftar pada ruang TA ini.',
                ]);
            }

            return BatchEnrollment::create([
                'batch_ta_id' => $lockedBatch->id,
                'mahasiswa_id' => $mahasiswa->id,
            ]);
        });

        return $this->created([
            'id' => $enrollment->id,
            'batch_ta_id' => $enrollment->batch_ta_id,
            'mahasiswa_id' => $enrollment->mahasiswa_id,
            'enrolled_at' => $enrollment->enrolled_at?->toIso8601String() ?? now()->toIso8601String(),
        ], "Berhasil bergabung ke {$batchTa->nama}.");
    }
}
