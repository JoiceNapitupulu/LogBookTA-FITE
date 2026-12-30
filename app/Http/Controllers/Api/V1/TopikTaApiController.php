<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBatchTopikRequest;
use App\Http\Requests\UpdateBatchTopikRequest;
use App\Http\Resources\TopikTaResource;
use App\Models\BatchTa;
use App\Models\TopikTa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TopikTaApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request, BatchTa $batchTa): JsonResponse
    {
        $user = $request->user();
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        $query = $batchTa->topikTa()
            ->with(['dosens.user'])
            ->withCount('proposals')
            ->withCount([
                'proposals as lolos_count' => fn ($q) => $q->whereIn('status', ['diterima', 'lolos']),
            ]);

        if ($user->isMahasiswa()) {
            abort_unless($user->isMahasiswaTa(), 403, 'Katalog topik hanya tersedia untuk mahasiswa TA.');
            $mhs = $user->mahasiswaProfile;
            abort_unless(
                $batchTa->isCompatibleWithProdi($mhs?->prodi),
                403,
                'Anda hanya dapat mengakses topik pada ruang TA program studi Anda.'
            );
            $query->where('status', 'dipublikasikan');
        } else {
            $status = trim((string) $request->query('status', ''));
            if (in_array($status, ['dipublikasikan', 'draft', 'ditutup'], true)) {
                $query->where('status', $status);
            }
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('judul_topik', 'like', "%{$search}%")
                    ->orWhere('bidang', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        $paginator = $query->latest()->paginate($perPage);

        return $this->paginated($paginator, TopikTaResource::class);
    }

    public function store(StoreBatchTopikRequest $request, BatchTa $batchTa): JsonResponse
    {
        abort_unless($batchTa->isManagedBy($request->user()), 403, $batchTa->readOnlyMessage());
        abort_unless($batchTa->isBuka(), 403, 'Topik baru hanya dapat dimasukkan ke ruang TA yang aktif.');

        $validated = $request->validated();
        $dosenIds = array_values($validated['dosen_ids']);
        $resolvedProdi = $validated['prodi']
            ?? $request->user()?->dosenProfile?->prodi
            ?? 'S1 Sistem Informasi';

        $topik = DB::transaction(function () use ($validated, $batchTa, $dosenIds, $resolvedProdi) {
            $created = TopikTa::create([
                'batch_ta_id' => $batchTa->id,
                'dosen_id' => $dosenIds[0],
                'judul_topik' => $validated['judul_topik'],
                'deskripsi' => $validated['deskripsi'] ?? null,
                'bidang' => $validated['bidang'] ?? null,
                'prodi' => $resolvedProdi,
                'kuota' => $validated['kuota'] ?? 99,
                'status' => $validated['status'] ?? 'dipublikasikan',
            ]);

            $created->dosens()->sync($this->buildPivotData($dosenIds));

            return $created;
        });

        $topik->load('dosens.user');

        return $this->created(new TopikTaResource($topik), 'Topik TA berhasil ditambahkan.');
    }

    public function update(UpdateBatchTopikRequest $request, BatchTa $batchTa, TopikTa $topik): JsonResponse
    {
        abort_unless($batchTa->isManagedBy($request->user()), 403, $batchTa->readOnlyMessage());

        $validated = $request->validated();
        $dosenIds = array_values($validated['dosen_ids']);

        if (($validated['status'] ?? $topik->status) === 'dipublikasikan' && ! $batchTa->isBuka()) {
            return $this->fail('Topik hanya dapat dipublikasikan pada ruang TA yang aktif.', 422);
        }

        $updated = DB::transaction(function () use ($request, $validated, $topik, $dosenIds) {
            $locked = TopikTa::whereKey($topik->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'dosen_id' => $dosenIds[0],
                'judul_topik' => $validated['judul_topik'],
                'deskripsi' => $validated['deskripsi'] ?? null,
                'bidang' => array_key_exists('bidang', $validated) ? $validated['bidang'] : $locked->bidang,
                'kuota' => $validated['kuota'] ?? $locked->kuota,
                'prodi' => $validated['prodi'] ?? $locked->prodi ?? $request->user()?->dosenProfile?->prodi ?? 'S1 Sistem Informasi',
                'status' => $validated['status'] ?? $locked->status,
            ]);

            $locked->dosens()->sync($this->buildPivotData($dosenIds));

            return $locked;
        });

        $updated->load('dosens.user');

        return $this->ok(new TopikTaResource($updated), 'Topik TA berhasil diperbarui.');
    }

    public function destroy(Request $request, BatchTa $batchTa, TopikTa $topik): JsonResponse
    {
        abort_unless($request->user()?->isKoordinator() && $batchTa->isManagedBy($request->user()), 403, $batchTa->readOnlyMessage());

        $deleted = DB::transaction(function () use ($topik) {
            $locked = TopikTa::whereKey($topik->id)->lockForUpdate()->firstOrFail();

            if ($locked->proposals()->whereIn('status', ['diterima', 'lolos'])->exists()) {
                return false;
            }

            if ($locked->proposals()->exists()) {
                return false;
            }

            $locked->dosens()->detach();
            $locked->delete();

            return true;
        });

        if (! $deleted) {
            return $this->fail('Topik yang sudah memiliki pengajuan Proposal Topik tidak dapat dihapus.', 409);
        }

        return $this->ok(null, 'Topik TA berhasil dihapus.');
    }

    public function togglePublish(Request $request, BatchTa $batchTa, TopikTa $topik): JsonResponse
    {
        abort_unless($request->user()?->isKoordinator() && $batchTa->isManagedBy($request->user()), 403, $batchTa->readOnlyMessage());

        if ($topik->status !== 'dipublikasikan' && ! $batchTa->isBuka()) {
            return $this->fail('Topik hanya dapat dipublikasikan pada ruang TA yang aktif.', 422);
        }

        $updated = DB::transaction(function () use ($topik) {
            $locked = TopikTa::whereKey($topik->id)->lockForUpdate()->firstOrFail();
            $targetStatus = $locked->status === 'dipublikasikan' ? 'draft' : 'dipublikasikan';
            $locked->update(['status' => $targetStatus]);

            return $locked;
        });

        $updated->load('dosens.user');

        return $this->ok(new TopikTaResource($updated), "Status topik diubah menjadi {$updated->status}.");
    }

    /**
     * @param  array<int, int|string>  $dosenIds
     * @return array<int, array{urutan: int}>
     */
    private function buildPivotData(array $dosenIds): array
    {
        $pivot = [];
        foreach (array_values($dosenIds) as $index => $dosenId) {
            $pivot[(int) $dosenId] = ['urutan' => $index + 1];
        }

        return $pivot;
    }
}
