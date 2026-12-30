<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreArsipRequest;
use App\Http\Requests\VerifyPerpustakaanClearRequest;
use App\Http\Resources\ArsipTugasAkhirResource;
use App\Http\Resources\TugasAkhirResource;
use App\Models\ArsipTugasAkhir;
use App\Models\TugasAkhir;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArsipApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 12)));
        $query = ArsipTugasAkhir::with('uploadedBy');

        if ($request->filled('q')) {
            $q = (string) $request->query('q');
            $query->where(function ($sub) use ($q) {
                $sub->where('judul', 'like', "%{$q}%")
                    ->orWhere('penulis', 'like', "%{$q}%")
                    ->orWhere('nim', 'like', "%{$q}%")
                    ->orWhere('nama_dospem_1', 'like', "%{$q}%");
            });
        }
        if ($request->filled('prodi') && $request->query('prodi') !== 'all') {
            $query->where('prodi', (string) $request->query('prodi'));
        }
        if ($request->filled('tahun') && $request->query('tahun') !== 'all') {
            $query->where('tahun_lulus', (int) $request->query('tahun'));
        }

        return $this->paginated($query->latest('tahun_lulus')->paginate($perPage), ArsipTugasAkhirResource::class);
    }

    public function show(ArsipTugasAkhir $arsip): JsonResponse
    {
        $arsip->load('uploadedBy');

        return $this->ok(new ArsipTugasAkhirResource($arsip));
    }

    public function download(ArsipTugasAkhir $arsip): StreamedResponse|JsonResponse
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        if (! $arsip->file_dokumen || ! $disk->exists($arsip->file_dokumen)) {
            return $this->fail('Berkas PDF arsip tidak ditemukan di penyimpanan server.', 404);
        }

        $filename = Str::slug($arsip->judul ?: 'arsip-ta').'.pdf';

        return $disk->download($arsip->file_dokumen, $filename);
    }

    public function verifyPerpustakaanClear(
        VerifyPerpustakaanClearRequest $request,
        TugasAkhir $tugasAkhir
    ): JsonResponse {
        $user = $request->user();

        $updated = DB::transaction(function () use ($request, $tugasAkhir, $user) {
            $locked = TugasAkhir::whereKey($tugasAkhir->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'is_perpustakaan_clear' => true,
                'perpustakaan_clear_at' => $locked->perpustakaan_clear_at ?? now(),
                'perpustakaan_verified_by_user_id' => $user->id,
                'catatan_perpustakaan' => $request->validated('catatan_perpustakaan') ?? $locked->catatan_perpustakaan,
            ]);

            return $locked;
        });

        return $this->ok(new TugasAkhirResource($updated), 'Status Clear Perpustakaan berhasil dicatat.');
    }

    public function store(StoreArsipRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isTA(), 403, 'Hanya Teaching Assistant yang berwenang mempublikasikan arsip TA.');

        $validated = $request->validated();
        $validated['kata_kunci'] = trim((string) ($validated['kata_kunci'] ?? ''));

        $arsip = DB::transaction(function () use ($request, $validated, $user) {
            $ta = TugasAkhir::whereKey($validated['tugas_akhir_id'])->lockForUpdate()->first();
            if (! $ta || ! $ta->isPerpustakaanClear()) {
                throw ValidationException::withMessages([
                    'tugas_akhir_id' => 'Tugas Akhir belum dinyatakan Clear & Final oleh Perpustakaan.',
                ]);
            }
            if (ArsipTugasAkhir::where('tugas_akhir_id', $ta->id)->exists()) {
                throw ValidationException::withMessages([
                    'tugas_akhir_id' => 'Tugas Akhir ini sudah pernah diarsipkan.',
                ]);
            }

            if ($request->hasFile('file_dokumen')) {
                $validated['file_dokumen'] = $request->file('file_dokumen')->store('uploads/arsip', 'public');
            }
            $validated['uploaded_by_user_id'] = $user->id;
            $validated['perpustakaan_clear_at'] = $ta->perpustakaan_clear_at;

            return ArsipTugasAkhir::create($validated);
        });

        $arsip->load('uploadedBy');

        return $this->created(new ArsipTugasAkhirResource($arsip), 'Naskah berhasil dipublikasikan ke Pustaka Arsip TA.');
    }
}
