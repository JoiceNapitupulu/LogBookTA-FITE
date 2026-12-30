<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJanjiBimbinganRequest;
use App\Http\Requests\UpdateJanjiBimbinganLokasiRequest;
use App\Http\Resources\JanjiBimbinganResource;
use App\Models\JanjiBimbingan;
use App\Models\TugasAkhir;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JanjiBimbinganApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->isTA() || $user->isBaak()) {
            abort(403, 'Akses ditolak: Fitur Janji Bimbingan hanya tersedia untuk Mahasiswa TA dan Dosen Pembimbing.');
        }

        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));
        $query = JanjiBimbingan::with(['tugasAkhir.anggota.user', 'dosen.user']);

        if ($user->isMahasiswa()) {
            $ta = $user->tugasAkhir();
            if ($ta) {
                $query->where('tugas_akhir_id', $ta->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($user->isDosen()) {
            $dosenId = (int) ($user->dosenProfile?->id ?? 0);
            $query->where('dosen_id', $dosenId);
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        return $this->paginated($query->latest('tanggal_waktu')->paginate($perPage), JanjiBimbinganResource::class);
    }

    public function store(StoreJanjiBimbinganRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if ($user->isMahasiswa()) {
            $ta = $user->tugasAkhir();
            abort_unless($ta !== null && $ta->isAnggota($user), 403, 'Anda belum memiliki Tugas Akhir aktif.');

            if ($ta->isLulusFinal()) {
                return $this->fail('Tugas Akhir sudah lulus final. Janji bimbingan baru tidak dapat diajukan.', 409);
            }

            $allowedDosenIds = array_values(array_filter([
                $ta->dosen_pembimbing_1_id ? (int) $ta->dosen_pembimbing_1_id : null,
                $ta->dosen_pembimbing_2_id ? (int) $ta->dosen_pembimbing_2_id : null,
            ]));
            abort_unless(
                ! empty($validated['dosen_id']) && in_array((int) $validated['dosen_id'], $allowedDosenIds, true),
                403,
                'Anda hanya dapat mengajukan janji bimbingan kepada Dosen Pembimbing 1 atau 2 Anda.'
            );

            $validated['tugas_akhir_id'] = $ta->id;
            $validated['inisiator'] = 'mahasiswa';
        } else {
            $dosenProfile = $user->dosenProfile;
            abort_unless($dosenProfile !== null, 403);
            $ta = TugasAkhir::find($validated['tugas_akhir_id'] ?? null);
            abort_unless($ta && $dosenProfile->isPembimbingOf($ta), 403, 'Anda hanya dapat mengajukan janji kepada mahasiswa bimbingan Anda.');

            $validated['inisiator'] = 'dosen';
            $validated['dosen_id'] = $dosenProfile->id;
        }

        $validated['status'] = 'menunggu_persetujuan';
        $janji = DB::transaction(fn () => JanjiBimbingan::create($validated));
        $janji->load(['tugasAkhir.anggota.user', 'dosen.user']);

        return $this->created(new JanjiBimbinganResource($janji), 'Jadwal janji bimbingan berhasil diajukan.');
    }

    public function updateLokasi(UpdateJanjiBimbinganLokasiRequest $request, JanjiBimbingan $janjiBimbingan): JsonResponse
    {
        $user = $request->user();
        $janjiBimbingan->loadMissing('tugasAkhir');

        $isAuthorized = false;
        if ($user->isMahasiswa()) {
            $ta = $user->tugasAkhir();
            $isAuthorized = $ta !== null && (int) $ta->id === (int) $janjiBimbingan->tugas_akhir_id && $ta->isAnggota($user);
        } elseif ($user->isDosen()) {
            $isAuthorized = $user->dosenProfile !== null && (int) $user->dosenProfile->id === (int) $janjiBimbingan->dosen_id;
        }

        abort_unless($isAuthorized, 403, 'Anda tidak berwenang memperbarui lokasi janji bimbingan ini.');

        if (! in_array($janjiBimbingan->status, ['menunggu_persetujuan', 'disetujui'], true)) {
            return $this->fail('Lokasi tidak dapat diubah untuk janji bimbingan yang sudah selesai atau ditolak.', 409);
        }

        $validated = $request->validated();
        $data = ['lokasi_atau_link' => trim((string) $validated['lokasi_atau_link'])];
        if (! empty($validated['metode'])) {
            $data['metode'] = $validated['metode'];
        }
        $janjiBimbingan->update($data);
        $janjiBimbingan->load(['tugasAkhir.anggota.user', 'dosen.user']);

        return $this->ok(new JanjiBimbinganResource($janjiBimbingan), 'Lokasi ruangan / tautan janji bimbingan berhasil diperbarui.');
    }

    public function updateStatus(Request $request, JanjiBimbingan $janjiBimbingan): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isDosen(), 403, 'Hanya Dosen yang berwenang memperbarui status janji bimbingan.');
        $dosenProfile = $user->dosenProfile;
        abort_unless($dosenProfile && (int) $janjiBimbingan->dosen_id === (int) $dosenProfile->id, 403, 'Anda tidak berwenang mengubah janji dosen lain.');

        $validated = $request->validate([
            'status' => ['required', 'in:disetujui,ditolak,selesai'],
            'alasan_penolakan' => ['nullable', 'required_if:status,ditolak', 'string', 'max:1000'],
            'catatan_hasil' => ['nullable', 'string', 'max:5000'],
        ]);

        $janjiBimbingan->update($validated);
        $janjiBimbingan->load(['tugasAkhir.anggota.user', 'dosen.user']);

        return $this->ok(new JanjiBimbinganResource($janjiBimbingan), 'Status janji bimbingan berhasil diperbarui.');
    }
}
