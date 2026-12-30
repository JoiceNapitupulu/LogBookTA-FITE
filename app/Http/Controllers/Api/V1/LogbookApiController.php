<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLogbookRequest;
use App\Http\Requests\UpdateLogbookRequest;
use App\Http\Requests\UpdateLogbookReviewRequest;
use App\Http\Resources\LogbookResource;
use App\Models\DosenProfile;
use App\Models\Logbook;
use App\Services\PreTaStageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LogbookApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->isTA() || $user->isBaak()) {
            abort(403, 'Akses ditolak: Fitur Logbook Aktivitas hanya tersedia untuk Mahasiswa TA dan Dosen Pembimbing.');
        }

        $request->validate([
            'bab' => ['nullable', 'regex:/^(?:[1-7]|BAB [1-7])$/'],
            'tahap' => ['nullable', Rule::in(array_keys(Logbook::TAHAP_SEMINAR_OPTIONS))],
        ]);

        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));
        $query = Logbook::with([
            'tugasAkhir.anggota.user',
            'dosen.user',
            'verifiedBy.user',
        ]);

        if ($user->isMahasiswa()) {
            $myTa = $user->tugasAkhir();
            $query->where('tugas_akhir_id', $myTa?->id ?? 0);
        } elseif ($user->isDosen()) {
            $dosenProfile = $user->dosenProfile ?? DosenProfile::where('user_id', $user->id)->first();
            $taIds = $dosenProfile ? $dosenProfile->tugasAkhirBimbingan()->pluck('id') : collect();
            $query->whereIn('tugas_akhir_id', $taIds);
        }

        if ($request->filled('status')) {
            $query->where('status_verifikasi', (string) $request->query('status'));
        }
        if ($request->filled('bab')) {
            $selectedBab = str_starts_with((string) $request->bab, 'BAB ') ? $request->bab : 'BAB '.$request->bab;
            $query->where(fn (Builder $q) => $q->whereJsonContains('bab_progresses', $selectedBab)->orWhere('bab_progress', $selectedBab));
        }
        if ($request->filled('tahap')) {
            $tahap = (string) $request->query('tahap');
            $slugMap = ['sempro' => 'sempro', 'ta_1' => 'ta-1', 'semhas' => 'semhas', 'sidang_akhir' => 'sidang-akhir'];
            $relatedBabs = isset($slugMap[$tahap]) ? (PreTaStageService::STAGES[$slugMap[$tahap]]['related_babs'] ?? []) : [];
            $query->where(function (Builder $q) use ($tahap, $relatedBabs) {
                $q->where('tahap_seminar', $tahap);
                if ($relatedBabs !== []) {
                    $q->orWhere(function (Builder $legacy) use ($relatedBabs) {
                        $legacy->whereNull('tahap_seminar')
                            ->where(function (Builder $bq) use ($relatedBabs) {
                                $bq->whereIn('bab_progress', $relatedBabs);
                                foreach ($relatedBabs as $bab) {
                                    $bq->orWhereJsonContains('bab_progresses', $bab);
                                }
                            });
                    });
                }
            });
        }

        return $this->paginated(
            $query->latest('tanggal')->latest('id')->paginate($perPage),
            LogbookResource::class
        );
    }

    public function show(Request $request, Logbook $logbook): JsonResponse
    {
        $user = $request->user();
        $logbook->load(['tugasAkhir.anggota.user', 'dosen.user', 'verifiedBy.user']);
        $ta = $logbook->tugasAkhir;

        $allowed = false;
        if ($user->isMahasiswa()) {
            $allowed = $ta !== null && $ta->isAnggota($user);
        } elseif ($user->isDosen()) {
            $allowed = $ta !== null && $user->isPembimbingOf($ta);
        }

        abort_unless($allowed, 403, 'Akses ditolak: Anda tidak berwenang melihat notula ini.');

        return $this->ok(new LogbookResource($logbook));
    }

    public function store(StoreLogbookRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isMahasiswaTa(), 403, 'Hanya Mahasiswa Tugas Akhir yang berwenang mengisi entri notula.');

        $validated = $request->validated();
        $ta = $user->tugasAkhir();
        abort_unless($ta !== null && $ta->isAnggota($user), 403, 'Anda belum terdaftar dalam pengerjaan Tugas Akhir.');

        if ($ta->isLulusFinal()) {
            return $this->fail('Tugas Akhir sudah lulus final. Notula baru tidak dapat ditambahkan.', 409);
        }

        $allowedDosenIds = array_values(array_filter([
            $ta->dosen_pembimbing_1_id,
            $ta->dosen_pembimbing_2_id,
        ]));
        if ($request->filled('dosen_id') && ! in_array((int) $validated['dosen_id'], $allowedDosenIds, true)) {
            return $this->fail('Dosen pembimbing yang dipilih bukan pembimbing Tugas Akhir Anda.', 422, [
                'dosen_id' => ['Dosen pembimbing tidak sesuai kelompok TA Anda.'],
            ]);
        }

        $notula = trim((string) ($validated['notula_bimbingan'] ?? $validated['deskripsi_kegiatan'] ?? ''));
        $deskripsi = trim((string) ($validated['deskripsi_kegiatan'] ?? $notula));
        $babProgresses = ! empty($validated['bab_progresses']) ? array_values($validated['bab_progresses']) : null;
        $topikProgres = trim((string) ($validated['topik_progres'] ?? ''));
        if ($topikProgres === '' && $babProgresses) {
            $topikProgres = implode(', ', $babProgresses);
        }

        $data = [
            'tugas_akhir_id' => $ta->id,
            'dosen_id' => $request->filled('dosen_id') ? (int) $validated['dosen_id'] : $ta->dosen_pembimbing_1_id,
            'tanggal' => $validated['tanggal'],
            'topik_progres' => $topikProgres !== '' ? $topikProgres : 'Notula Bimbingan',
            'tahap_seminar' => $validated['tahap_seminar'] ?? null,
            'bab_progress' => $babProgresses ? $babProgresses[0] : null,
            'bab_progresses' => $babProgresses,
            'deskripsi_kegiatan' => $deskripsi,
            'notula_bimbingan' => $notula,
            'kendala' => $validated['kendala'] ?? null,
            'rencana_berikutnya' => $validated['rencana_berikutnya'] ?? null,
            'status_verifikasi' => 'pending',
        ];

        if ($request->hasFile('file_dokumen_mhs')) {
            $data['file_dokumen_mhs'] = $request->file('file_dokumen_mhs')->store('uploads/logbooks', 'public');
        }

        $logbook = Logbook::create($data)->load(['tugasAkhir.anggota.user', 'dosen.user']);

        return $this->created(new LogbookResource($logbook), 'Notula bimbingan berhasil dicatat.');
    }

    public function update(UpdateLogbookRequest $request, Logbook $logbook): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isMahasiswaTa(), 403, 'Hanya Mahasiswa Tugas Akhir yang dapat memperbarui notula.');

        $ta = $user->tugasAkhir();
        abort_unless($ta && $ta->isAnggota($user) && (int) $logbook->tugas_akhir_id === (int) $ta->id, 403, 'Anda hanya dapat mengedit notula kelompok Anda sendiri.');

        if (! $logbook->canBeEditedByStudent()) {
            return $this->fail('Notula yang sudah disetujui dosen tidak dapat diubah kembali.', 403);
        }

        $validated = $request->validated();
        $allowedDosenIds = array_values(array_filter([$ta->dosen_pembimbing_1_id, $ta->dosen_pembimbing_2_id]));
        if ($request->filled('dosen_id') && ! in_array((int) $validated['dosen_id'], $allowedDosenIds, true)) {
            return $this->fail('Dosen pembimbing yang dipilih bukan pembimbing Tugas Akhir Anda.', 422);
        }

        $notula = trim((string) ($validated['notula_bimbingan'] ?? $validated['deskripsi_kegiatan'] ?? $logbook->notula_bimbingan));
        $babProgresses = array_key_exists('bab_progresses', $validated)
            ? (! empty($validated['bab_progresses']) ? array_values($validated['bab_progresses']) : null)
            : $logbook->bab_progresses;

        $updateData = [
            'dosen_id' => $request->filled('dosen_id') ? (int) $validated['dosen_id'] : $logbook->dosen_id,
            'tanggal' => $validated['tanggal'] ?? $logbook->tanggal,
            'topik_progres' => $validated['topik_progres'] ?? $logbook->topik_progres,
            'tahap_seminar' => $validated['tahap_seminar'] ?? $logbook->tahap_seminar,
            'bab_progress' => $babProgresses ? $babProgresses[0] : null,
            'bab_progresses' => $babProgresses,
            'deskripsi_kegiatan' => $notula,
            'notula_bimbingan' => $notula,
            'kendala' => array_key_exists('kendala', $validated) ? $validated['kendala'] : $logbook->kendala,
            'rencana_berikutnya' => array_key_exists('rencana_berikutnya', $validated) ? $validated['rencana_berikutnya'] : $logbook->rencana_berikutnya,
            'status_verifikasi' => 'pending',
        ];

        if ($request->hasFile('file_dokumen_mhs')) {
            $updateData['file_dokumen_mhs'] = $request->file('file_dokumen_mhs')->store('uploads/logbooks', 'public');
        }

        $logbook->update($updateData);
        $logbook->load(['tugasAkhir.anggota.user', 'dosen.user', 'verifiedBy.user']);

        return $this->ok(new LogbookResource($logbook), 'Notula berhasil diperbarui dan dikirim ulang untuk evaluasi.');
    }

    public function review(UpdateLogbookReviewRequest $request, Logbook $logbook): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isDosen(), 403, 'Hanya Dosen Pembimbing yang berwenang mengevaluasi notula.');

        $dosenProfile = $user->dosenProfile;
        abort_unless($dosenProfile && $dosenProfile->isPembimbingOf($logbook->tugasAkhir), 403, 'Anda bukan dosen pembimbing kelompok TA ini.');

        if ($logbook->status_verifikasi !== 'pending') {
            return $this->fail('Notula ini sudah dievaluasi dan menunggu tindak lanjut sebelum dapat dievaluasi kembali.', 409);
        }

        $validated = $request->validated();
        if ($request->hasFile('file_revisi_dosen')) {
            $validated['file_revisi_dosen'] = $request->file('file_revisi_dosen')->store('uploads/revisi', 'public');
        }
        $validated['verified_by_dosen_id'] = $dosenProfile->id;

        $logbook->update($validated);
        $logbook->load(['tugasAkhir.anggota.user', 'dosen.user', 'verifiedBy.user']);

        return $this->ok(new LogbookResource($logbook), 'Evaluasi & status verifikasi notula berhasil disimpan.');
    }
}
