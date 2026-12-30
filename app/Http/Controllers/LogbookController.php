<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateLogbookFromAppointmentRequest;
use App\Http\Requests\StoreLogbookRequest;
use App\Http\Requests\UpdateLogbookRequest;
use App\Http\Requests\UpdateLogbookReviewRequest;
use App\Models\DosenProfile;
use App\Models\JanjiBimbingan;
use App\Models\Logbook;
use App\Models\TugasAkhir;
use App\Services\PreTaStageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LogbookController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'bab' => ['nullable', 'regex:/^(?:[1-7]|BAB [1-7])$/'],
            'tahap' => ['nullable', Rule::in(array_keys(Logbook::TAHAP_SEMINAR_OPTIONS))],
        ]);

        $selectedBab = $request->filled('bab')
            ? (str_starts_with((string) $request->bab, 'BAB ') ? $request->bab : 'BAB '.$request->bab)
            : null;
        $selectedTahap = $request->filled('tahap') ? (string) $request->tahap : null;

        $user = Auth::user();

        if ($user->isTA() || $user->isBaak()) {
            abort(403, 'Akses ditolak: Fitur Logbook Aktivitas hanya tersedia untuk Mahasiswa TA dan Dosen Pembimbing.');
        }

        $query = Logbook::with([
            'tugasAkhir.mahasiswa.user',
            'tugasAkhir.anggota.user',
            'dosen.user',
            'verifiedBy.user',
        ]);
        $myTa = null;
        $bimbinganTaList = collect();
        $pembimbingOptions = [];

        if ($user->isMahasiswa()) {
            $myTa = $user->tugasAkhir();

            if ($myTa) {
                $myTa->loadMissing(['anggota.user', 'pembimbing1.user', 'pembimbing2.user']);
                if ($myTa->pembimbing1) {
                    $pembimbingOptions[] = [
                        'id' => $myTa->pembimbing1->id,
                        'name' => $myTa->pembimbing1->user?->name ?? 'Pembimbing 1',
                        'label' => 'Pembimbing 1',
                    ];
                }
                if ($myTa->pembimbing2) {
                    $pembimbingOptions[] = [
                        'id' => $myTa->pembimbing2->id,
                        'name' => $myTa->pembimbing2->user?->name ?? 'Pembimbing 2',
                        'label' => 'Pembimbing 2',
                    ];
                }
                $query->where('tugas_akhir_id', $myTa->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($user->isDosen()) {
            $dosenProfile = $user->dosenProfile ?? DosenProfile::where('user_id', $user->id)->first();
            if ($dosenProfile) {
                $bimbinganTaList = $dosenProfile->tugasAkhirBimbingan()
                    ->with(['mahasiswa.user', 'anggota.user'])
                    ->get();
                $query->whereIn('tugas_akhir_id', $bimbinganTaList->pluck('id'));
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('status')) {
            $query->where('status_verifikasi', $request->status);
        }
        if ($selectedBab) {
            $query->where(function ($chapterQuery) use ($selectedBab) {
                $chapterQuery->whereJsonContains('bab_progresses', $selectedBab)
                    ->orWhere('bab_progress', $selectedBab);
            });
        }
        if ($selectedTahap) {
            $this->applyTahapFilter($query, $selectedTahap);
        }

        $logbooks = $query->latest('tanggal')->latest('id')->paginate(15)->withQueryString();

        return view('logbook.index', compact('logbooks', 'myTa', 'selectedBab', 'selectedTahap', 'bimbinganTaList', 'pembimbingOptions'));
    }

    public function store(StoreLogbookRequest $request): RedirectResponse
    {
        $user = $request->user() ?? Auth::user();
        if (! $user || ! $user->isMahasiswaTa()) {
            abort(403, 'Akses ditolak: Hanya Mahasiswa Tugas Akhir yang berwenang mengisi entri notula.');
        }

        $validated = $request->validated();
        $tugasAkhir = $user->tugasAkhir();
        if (! $tugasAkhir) {
            abort(403, 'Akses ditolak: Anda belum terdaftar dalam pengerjaan Tugas Akhir.');
        }

        if ($request->filled('tugas_akhir_id') && (int) $request->tugas_akhir_id !== $tugasAkhir->id) {
            abort(403, 'Akses ditolak: Anda hanya dapat mengisi notula untuk Tugas Akhir kelompok Anda sendiri.');
        }

        if (! $tugasAkhir->isAnggota($user)) {
            abort(403, 'Akses ditolak: Anda bukan anggota kelompok Tugas Akhir ini.');
        }

        if ($tugasAkhir->isLulusFinal()) {
            return redirect()->back()->with('error', 'Tugas Akhir sudah lulus final. Notula baru tidak dapat ditambahkan.');
        }

        $allowedDosenIds = array_values(array_filter([
            $tugasAkhir->dosen_pembimbing_1_id,
            $tugasAkhir->dosen_pembimbing_2_id,
        ]));
        if ($request->filled('dosen_id') && ! in_array((int) $validated['dosen_id'], $allowedDosenIds, true)) {
            return redirect()->back()
                ->withErrors(['dosen_id' => 'Dosen pembimbing yang dipilih bukan pembimbing Tugas Akhir Anda.'])
                ->withInput();
        }

        $notula = trim((string) ($validated['notula_bimbingan'] ?? $validated['deskripsi_kegiatan'] ?? ''));
        $deskripsi = trim((string) ($validated['deskripsi_kegiatan'] ?? $notula));
        $babProgresses = ! empty($validated['bab_progresses']) ? array_values($validated['bab_progresses']) : null;
        $topikProgres = trim((string) ($validated['topik_progres'] ?? ''));
        if ($topikProgres === '' && $babProgresses) {
            $topikProgres = implode(', ', $babProgresses);
        }

        $data = [
            'tugas_akhir_id' => $tugasAkhir->id,
            'dosen_id' => $request->filled('dosen_id')
                ? (int) $validated['dosen_id']
                : $tugasAkhir->dosen_pembimbing_1_id,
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

        Logbook::create($data);

        return redirect()->back()
            ->with('success', 'Notula bimbingan berhasil dicatat dan diajukan ke Dosen Pembimbing.');
    }

    /**
     * Edit dan unggah ulang dokumen revisi oleh mahasiswa untuk entri notula berstatus 'revisi'
     * atau draf 'pending' yang belum diverifikasi dosen.
     */
    public function update(UpdateLogbookRequest $request, Logbook $logbook): RedirectResponse
    {
        $user = $request->user() ?? Auth::user();
        if (! $user || ! $user->isMahasiswaTa()) {
            abort(403, 'Akses ditolak: Hanya Mahasiswa Tugas Akhir yang dapat memperbarui notula.');
        }

        $ta = $user->tugasAkhir();
        if (! $ta || ! $ta->isAnggota($user) || (int) $logbook->tugas_akhir_id !== (int) $ta->id) {
            abort(403, 'Akses ditolak: Anda hanya dapat mengedit notula kelompok Tugas Akhir Anda sendiri.');
        }

        if (! $logbook->canBeEditedByStudent()) {
            abort(403, 'Notula yang sudah disetujui dosen tidak dapat diubah kembali.');
        }

        $validated = $request->validated();
        $allowedDosenIds = array_values(array_filter([
            $ta->dosen_pembimbing_1_id,
            $ta->dosen_pembimbing_2_id,
        ]));
        if ($request->filled('dosen_id') && ! in_array((int) $validated['dosen_id'], $allowedDosenIds, true)) {
            return redirect()->back()
                ->withErrors(['dosen_id' => 'Dosen pembimbing yang dipilih bukan pembimbing Tugas Akhir Anda.'])
                ->withInput();
        }

        $notula = trim((string) ($validated['notula_bimbingan'] ?? $validated['deskripsi_kegiatan'] ?? ''));
        $deskripsi = trim((string) ($validated['deskripsi_kegiatan'] ?? $notula));

        $updateData = [
            'tanggal' => $validated['tanggal'],
            'tahap_seminar' => $validated['tahap_seminar'] ?? null,
            'deskripsi_kegiatan' => $deskripsi,
            'notula_bimbingan' => $notula,
            'kendala' => $validated['kendala'] ?? null,
            'rencana_berikutnya' => $validated['rencana_berikutnya'] ?? null,
            'status_verifikasi' => 'pending',
        ];
        if ($request->filled('dosen_id')) {
            $updateData['dosen_id'] = (int) $validated['dosen_id'];
        }

        if (array_key_exists('bab_progresses', $validated)) {
            $babProgresses = ! empty($validated['bab_progresses']) ? array_values($validated['bab_progresses']) : null;
            $updateData['bab_progresses'] = $babProgresses;
            $updateData['bab_progress'] = $babProgresses ? $babProgresses[0] : null;
        }

        $topikProgres = trim((string) ($validated['topik_progres'] ?? ''));
        if ($topikProgres !== '') {
            $updateData['topik_progres'] = $topikProgres;
        } elseif (! empty($updateData['bab_progresses'])) {
            $updateData['topik_progres'] = implode(', ', $updateData['bab_progresses']);
        }

        if ($request->hasFile('file_dokumen_mhs')) {
            if ($logbook->file_dokumen_mhs && Storage::disk('public')->exists($logbook->file_dokumen_mhs)) {
                Storage::disk('public')->delete($logbook->file_dokumen_mhs);
            }
            $updateData['file_dokumen_mhs'] = $request->file('file_dokumen_mhs')->store('uploads/logbooks', 'public');
        }

        $logbook->update($updateData);

        return redirect()->route('logbook.index')
            ->with('success', 'Notula bimbingan berhasil diperbarui dan dikirim ulang untuk verifikasi Dosen Pembimbing.');
    }

    /**
     * Membuat draf notula dari sesi janji bimbingan yang selesai sehingga dapat diedit mahasiswa.
     */
    public function fromAppointment(CreateLogbookFromAppointmentRequest $request, JanjiBimbingan $janjiBimbingan): RedirectResponse
    {
        $user = $request->user();
        $ta = $user->tugasAkhir();
        abort_unless($ta && $ta->isAnggota($user) && $janjiBimbingan->tugas_akhir_id === $ta->id, 403);
        abort_unless($janjiBimbingan->status === 'selesai', 422, 'Notula hanya dapat dibuat dari janji bimbingan yang selesai.');

        $hasCatatan = filled($janjiBimbingan->catatan_hasil);
        $draftDeskripsi = $hasCatatan
            ? $janjiBimbingan->catatan_hasil
            : ('Draf notula dari sesi bimbingan: '.($janjiBimbingan->topik_pembahasan ?: 'Bimbingan TA'));

        $defaultTahap = in_array($ta->fase, ['sempro', 'ta_1', 'semhas', 'sidang_akhir'], true) ? $ta->fase : 'sempro';

        $logbook = $janjiBimbingan->logbooks()->firstOrCreate([], [
            'tugas_akhir_id' => $ta->id,
            'dosen_id' => $janjiBimbingan->dosen_id,
            'tanggal' => $janjiBimbingan->tanggal_waktu->toDateString(),
            'topik_progres' => $janjiBimbingan->topik_pembahasan ?: 'Hasil Bimbingan',
            'tahap_seminar' => $defaultTahap,
            'bab_progress' => 'Lainnya',
            'bab_progresses' => ['Lainnya'],
            'deskripsi_kegiatan' => $draftDeskripsi,
            'notula_bimbingan' => $hasCatatan ? $janjiBimbingan->catatan_hasil : '',
            'status_verifikasi' => 'pending',
        ]);

        return redirect()->route('logbook.index')
            ->with('edit_logbook_id', $logbook->id)
            ->with('success', 'Draf notula dari hasil bimbingan telah dibuat. Anda dapat menyempurnakan isi notula atau mengunggah dokumen sebelum diverifikasi dosen.');
    }

    public function updateReview(UpdateLogbookReviewRequest $request, Logbook $logbook): RedirectResponse
    {
        $user = $request->user() ?? Auth::user();
        if (! $user || ! $user->isDosen()) {
            abort(403, 'Akses ditolak: Hanya Dosen Pembimbing yang berwenang mereview notula mahasiswa.');
        }

        $dosenProfile = $user->dosenProfile;
        if (! $dosenProfile || ! $dosenProfile->isPembimbingOf($logbook->tugasAkhir)) {
            abort(403, 'Akses ditolak: Anda bukan dosen pembimbing untuk tugas akhir mahasiswa ini.');
        }

        if ($logbook->status_verifikasi !== 'pending') {
            return redirect()->back()->with('error', 'Notula ini sudah dievaluasi dan menunggu tindak lanjut sebelum dapat dievaluasi kembali.');
        }

        $validated = $request->validated();

        if ($request->hasFile('file_revisi_dosen')) {
            $path = $request->file('file_revisi_dosen')->store('uploads/revisi', 'public');
            $validated['file_revisi_dosen'] = $path;
        }

        $validated['verified_by_dosen_id'] = $dosenProfile->id;

        $logbook->update($validated);

        return redirect()->back()
            ->with('success', 'Catatan evaluasi & status verifikasi notula berhasil disimpan.');
    }

    /**
     * Halaman cetak / simpan PDF gabungan seluruh notula berstatus 'disetujui' untuk lampiran Surat Siap Maju.
     */
    public function export(Request $request): View
    {
        $user = Auth::user();
        if ($user->isTA() || $user->isBaak()) {
            abort(403, 'Akses ditolak: Ekspor notula hanya tersedia untuk Mahasiswa TA dan Dosen Pembimbing.');
        }

        $request->validate([
            'tahap' => ['nullable', Rule::in(array_keys(Logbook::TAHAP_SEMINAR_OPTIONS))],
            'tugas_akhir_id' => ['nullable', 'integer', 'exists:tugas_akhir,id'],
        ]);

        $selectedTahap = $request->filled('tahap') ? (string) $request->tahap : null;
        $tugasAkhir = null;

        if ($user->isMahasiswa()) {
            $tugasAkhir = $user->tugasAkhir();
            if (! $tugasAkhir) {
                abort(404, 'Tugas Akhir aktif tidak ditemukan.');
            }
            if ($request->filled('tugas_akhir_id') && (int) $request->tugas_akhir_id !== (int) $tugasAkhir->id) {
                abort(403, 'Akses ditolak: Anda hanya dapat mengekspor notula Tugas Akhir kelompok Anda sendiri.');
            }
        } elseif ($user->isDosen()) {
            $dosenProfile = $user->dosenProfile ?? DosenProfile::where('user_id', $user->id)->first();
            abort_unless($dosenProfile, 403, 'Profil dosen tidak ditemukan.');

            if ($request->filled('tugas_akhir_id')) {
                $candidate = TugasAkhir::findOrFail((int) $request->tugas_akhir_id);
                abort_unless(
                    $dosenProfile->isPembimbingOf($candidate),
                    403,
                    'Akses ditolak: Anda bukan dosen pembimbing kelompok Tugas Akhir ini.'
                );
                $tugasAkhir = $candidate;
            } else {
                $tugasAkhir = $dosenProfile->tugasAkhirBimbingan()->latest('id')->first();
                abort_unless($tugasAkhir, 404, 'Belum ada Tugas Akhir bimbingan yang dapat diekspor.');
            }
        } else {
            abort(403);
        }

        $tugasAkhir->loadMissing([
            'anggota.user',
            'mahasiswa.user',
            'pembimbing1.user',
            'pembimbing2.user',
            'batchTa',
        ]);

        $notulaQuery = Logbook::with(['dosen.user', 'verifiedBy.user'])
            ->where('tugas_akhir_id', $tugasAkhir->id)
            ->where('status_verifikasi', 'disetujui');

        if ($selectedTahap) {
            $this->applyTahapFilter($notulaQuery, $selectedTahap);
        }

        $notulaList = $notulaQuery
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $tahapLabel = $selectedTahap
            ? (Logbook::TAHAP_SEMINAR_OPTIONS[$selectedTahap] ?? 'Semua Tahap')
            : 'Semua Tahap Seminar';

        return view('logbook.export', compact('tugasAkhir', 'notulaList', 'selectedTahap', 'tahapLabel'));
    }

    private function applyTahapFilter(Builder $query, string $tahap): void
    {
        $stageSlugMap = [
            'sempro' => 'sempro',
            'ta_1' => 'ta-1',
            'semhas' => 'semhas',
            'sidang_akhir' => 'sidang-akhir',
        ];
        $stageCfg = isset($stageSlugMap[$tahap])
            ? (PreTaStageService::STAGES[$stageSlugMap[$tahap]] ?? null)
            : null;
        $relatedBabs = $stageCfg['related_babs'] ?? [];

        $query->where(function (Builder $q) use ($tahap, $relatedBabs) {
            $q->where('tahap_seminar', $tahap);
            if ($relatedBabs !== []) {
                $q->orWhere(function (Builder $legacy) use ($relatedBabs) {
                    $legacy->whereNull('tahap_seminar')
                        ->where(function (Builder $babQ) use ($relatedBabs) {
                            $babQ->whereIn('bab_progress', $relatedBabs);
                            foreach ($relatedBabs as $bab) {
                                $babQ->orWhereJsonContains('bab_progresses', $bab);
                            }
                        });
                });
            }
        });
    }
}
