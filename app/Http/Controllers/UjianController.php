<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUjianTaRequest;
use App\Http\Requests\StoreExamRevisionRequest;
use App\Http\Requests\ReviewExamRevisionRequest;
use App\Http\Requests\StoreUjianResultRequest;
use App\Models\DosenProfile;
use App\Models\UjianTa;
use App\Services\PreTaStageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UjianController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        // 1. Mahasiswa active application
        $myUjian = null;
        $myTugasAkhir = null;
        if ($user->isMahasiswa()) {
            $formStage = null;
            foreach (PreTaStageService::STAGES as $slug => $stage) {
                if ($request->query('jenis_ujian') === $stage['jenis_ujian']) {
                    $formStage = $stage + ['slug' => $slug];
                    break;
                }
            }

            $myTugasAkhir = $user->tugasAkhir();
            if ($myTugasAkhir) {
                $myTugasAkhir->loadMissing('anggota.user');
                $ujianQuery = UjianTa::where('tugas_akhir_id', $myTugasAkhir->id)
                    ->with([
                        'verifiedByTa',
                        'tugasAkhir.mahasiswa.user',
                        'tugasAkhir.anggota.user',
                        'tugasAkhir.pembimbing1.user',
                        'tugasAkhir.pembimbing2.user',
                        'penguji1.user',
                        'penguji2.user',
                    ]);

                if ($formStage !== null) {
                    $ujianQuery->where('jenis_ujian', $formStage['jenis_ujian']);
                }

                $myUjian = $ujianQuery->latest()->first();
            }

            return view('ujian.index', compact('myUjian', 'myTugasAkhir', 'formStage'));
        }

        // 2. Data khusus Staf (Teaching Assistant, BAAK, atau Dosen — termasuk Dosen yg menjabat Koordinator TA)
        $relations = [
            'tugasAkhir.batchTa',
            'tugasAkhir.mahasiswa.user',
            'tugasAkhir.anggota.user',
            'tugasAkhir.pembimbing1.user',
            'tugasAkhir.pembimbing2.user',
            'penguji1.user',
            'penguji2.user',
            'verifiedByTa',
        ];

        $query = UjianTa::with($relations);
        $pembimbingUjian = collect();

        if ($user->isDosen()) {
            $dosenProfile = $user->dosenProfile;
            if ($dosenProfile) {
                $pembimbingUjian = UjianTa::with($relations)
                    ->whereHas('tugasAkhir', function ($q) use ($dosenProfile) {
                        $q->where('dosen_pembimbing_1_id', $dosenProfile->id)
                            ->orWhere('dosen_pembimbing_2_id', $dosenProfile->id);
                    })
                    ->orderByRaw("CASE WHEN status_persetujuan_pembimbing = 'menunggu_verifikasi' THEN 0 ELSE 1 END")
                    ->latest()
                    ->paginate(20, ['*'], 'pembimbing_page')
                    ->withQueryString();

                if (! $user->isKoordinator()) {
                    $query->where(function ($outer) use ($dosenProfile) {
                        $outer->whereHas('tugasAkhir', function ($q) use ($dosenProfile) {
                            $q->where('dosen_pembimbing_1_id', $dosenProfile->id)
                                ->orWhere('dosen_pembimbing_2_id', $dosenProfile->id);
                        })
                            ->orWhere('dosen_penguji_1_id', $dosenProfile->id)
                            ->orWhere('dosen_penguji_2_id', $dosenProfile->id);
                    });
                }

                $query->orderByRaw("CASE WHEN status_persetujuan_pembimbing = 'menunggu_verifikasi' THEN 0 ELSE 1 END");
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($user->isBaak()) {
            $query->where('status_dokumen', 'berkas_lengkap')
                ->where('status_persetujuan_pembimbing', 'diizinkan');
            $query->orderByRaw("CASE WHEN status_dokumen = 'berkas_lengkap' AND (tanggal_ujian IS NULL OR dosen_penguji_1_id IS NULL OR dosen_penguji_2_id IS NULL OR ruangan IS NULL) THEN 0 ELSE 1 END");
        }

        $allUjian = $query->latest()->paginate(20)->withQueryString();

        $dosenList = $user->isBaak()
            ? DosenProfile::with('user')->get()
            : collect();

        $currentDosenProfileId = $user->dosenProfile?->id;

        return view('ujian.index', compact(
            'myUjian',
            'myTugasAkhir',
            'allUjian',
            'pembimbingUjian',
            'dosenList',
            'currentDosenProfileId'
        ));
    }

    public function store(StoreUjianTaRequest $request): RedirectResponse
    {
        $user = $request->user() ?? Auth::user();
        if (! $user || ! $user->isMahasiswa()) {
            abort(403, 'Akses ditolak: Hanya Mahasiswa yang berwenang mendaftar ujian TA.');
        }

        $tugasAkhir = $user->tugasAkhir();
        if (! $tugasAkhir) {
            return redirect()->back()->with('error', 'Pendaftaran ujian gagal: Anda belum terdaftar dalam Tugas Akhir aktif.');
        }

        if (! $tugasAkhir->isAnggota($user)) {
            abort(403, 'Akses ditolak: Anda bukan anggota kelompok Tugas Akhir ini.');
        }

        if ($request->filled('tugas_akhir_id') && (int) $request->tugas_akhir_id !== $tugasAkhir->id) {
            return redirect()->back()->with('error', 'Pendaftaran ujian gagal: ID Tugas Akhir tidak sesuai dengan kelompok Anda.');
        }

        if ($tugasAkhir->status === 'selesai') {
            return redirect()->back()->with('error', 'Pendaftaran ujian gagal: Tugas Akhir Anda sudah dinyatakan selesai/lulus seluruh tahapan sidang.');
        }

        $validated = $request->validated();
        unset($validated['konfirmasi_persetujuan_pembimbing']);
        $jenisUjian = $validated['jenis_ujian'];
        $pengajuanTerakhir = UjianTa::where('tugas_akhir_id', $tugasAkhir->id)
            ->where('jenis_ujian', $jenisUjian)
            ->orderByDesc('id')
            ->first();

        if ($pengajuanTerakhir?->status_persetujuan_pembimbing === 'tidak_diizinkan') {
            if ($pengajuanTerakhir->pengajuan_ulang_setelah?->isFuture()) {
                return redirect()->back()->with(
                    'error',
                    'Pengajuan ulang belum dapat dikirim. Silakan tindak lanjuti feedback pembimbing dan ajukan kembali setelah '
                        . $pengajuanTerakhir->pengajuan_ulang_setelah->format('d M Y H:i') . '.'
                );
            }
        } elseif ($pengajuanTerakhir
            && $pengajuanTerakhir->status_dokumen !== 'berkas_kurang'
            && $pengajuanTerakhir->status_persetujuan_pembimbing !== 'tidak_diizinkan') {
            return redirect()->back()->with('error', 'Pengajuan untuk tahap ujian ini masih diproses atau sudah disetujui.');
        }

        $urutanTahap = [
            'seminar_proposal' => null,
            'seminar_ta_1' => 'seminar_proposal',
            'seminar_hasil' => 'seminar_ta_1',
            'seminar_skripsi' => 'seminar_hasil',
        ];

        $labelTahap = [
            'seminar_proposal' => 'Seminar Proposal',
            'seminar_ta_1' => 'Seminar TA 1',
            'seminar_hasil' => 'Seminar Hasil',
            'seminar_skripsi' => 'Seminar Tugas Akhir / Skripsi',
        ];

        $prasyaratTahap = $urutanTahap[$jenisUjian] ?? null;
        if ($prasyaratTahap !== null) {
            $sudahLulusPrasyarat = UjianTa::where('tugas_akhir_id', $tugasAkhir->id)
                ->where('jenis_ujian', $prasyaratTahap)
                ->where('status_ujian', 'lulus')
                ->exists();

            if (! $sudahLulusPrasyarat) {
                return redirect()->back()->with(
                    'error',
                    "Pendaftaran {$labelTahap[$jenisUjian]} gagal: Anda harus dinyatakan LULUS pada tahap {$labelTahap[$prasyaratTahap]} terlebih dahulu."
                );
            }
        }

        $approvedBabsCount = $tugasAkhir->logbooks()
            ->where('status_verifikasi', 'disetujui')
            ->get(['bab_progresses', 'bab_progress'])
            ->flatMap(fn ($logbook) => $logbook->bab_progresses ?: [$logbook->bab_progress])
            ->unique()
            ->count();

        $approvedLogbooksCount = $tugasAkhir->logbooks()
            ->where('status_verifikasi', 'disetujui')
            ->count();
        $minimumApprovedLogbooks = $tugasAkhir->batchTa?->min_logbook_approved ?? 8;
        if ($approvedLogbooksCount < $minimumApprovedLogbooks) {
            return redirect()->back()->with('error', "Pendaftaran ujian gagal: Minimal {$minimumApprovedLogbooks} logbook harus disetujui Dosen Pembimbing (saat ini: {$approvedLogbooksCount}).");
        }

        if ($jenisUjian === 'seminar_proposal') {
            $allowedStatuses = ['proposal', 'pengerjaan', 'sempro'];
            if (! in_array($tugasAkhir->status, $allowedStatuses)) {
                return redirect()->back()->with('error', 'Pendaftaran Seminar Proposal gagal: Status Tugas Akhir Anda saat ini belum memenuhi syarat untuk Sempro.');
            }
            if ($approvedBabsCount < 1) {
                return redirect()->back()->with('error', "Pendaftaran Seminar Proposal gagal: Minimal 1 bab logbook harus disetujui oleh Dosen Pembimbing (saat ini: {$approvedBabsCount} bab disetujui).");
            }
        } elseif ($jenisUjian === 'seminar_ta_1') {
            $isAdvanced = in_array($tugasAkhir->status, ['seminar_ta', 'sidang_akhir', 'selesai']);
            if (! $isAdvanced && $approvedBabsCount < 3) {
                return redirect()->back()->with('error', "Pendaftaran Seminar TA 1 gagal: Minimal 3 bab logbook harus disetujui oleh Dosen Pembimbing (saat ini: {$approvedBabsCount} bab disetujui).");
            }
        } elseif ($jenisUjian === 'seminar_hasil') {
            $isAdvanced = in_array($tugasAkhir->status, ['sidang_akhir', 'selesai']);
            if (! $isAdvanced && $approvedBabsCount < 4) {
                return redirect()->back()->with('error', "Pendaftaran Seminar Hasil gagal: Minimal 4 bab logbook harus disetujui oleh Dosen Pembimbing (saat ini: {$approvedBabsCount} bab disetujui).");
            }
        } elseif ($jenisUjian === 'seminar_skripsi') {
            $isAdvanced = in_array($tugasAkhir->status, ['sidang_akhir', 'selesai']);
            if (! $isAdvanced && $approvedBabsCount < 5) {
                return redirect()->back()->with('error', "Pendaftaran Seminar Tugas Akhir / Skripsi gagal: Minimal 5 bab logbook harus disetujui oleh Dosen Pembimbing (saat ini: {$approvedBabsCount} bab disetujui).");
            }
        }

        $validated['tugas_akhir_id'] = $tugasAkhir->id;
        $validated['status_persetujuan_pembimbing'] = 'menunggu_verifikasi';
        $validated['batch_pengajuan'] = ($pengajuanTerakhir?->batch_pengajuan ?? 0)
            + ($pengajuanTerakhir?->status_persetujuan_pembimbing === 'tidak_diizinkan' ? 1 : ($pengajuanTerakhir ? 0 : 1));

        if ($request->hasFile('file_persyaratan')) {
            $path = $request->file('file_persyaratan')->store('uploads/persyaratan', 'public');
            $validated['file_persyaratan'] = $path;
        }

        $validated['status_dokumen'] = 'menunggu_verifikasi';
        $validated['status_ujian'] = 'diajukan';

        DB::transaction(function () use ($validated) {
            UjianTa::create($validated);
        });

        return redirect()->back()
            ->with('success', 'Pendaftaran ujian berhasil dikirim! Berkas Anda sedang dalam antrean verifikasi Koordinator TA FITE.');
    }

    public function verifikasiDokumen(Request $request, UjianTa $ujian): RedirectResponse
    {
        $user = Auth::user();
        $ujian->loadMissing('tugasAkhir.batchTa.creator');

        $isKoordinator = $user && $user->isKoordinator();
        $dosenProfileId = $user?->dosenProfile?->id;
        $isPembimbing = $user
            && $user->isDosen()
            && $dosenProfileId
            && in_array(
                (int) $dosenProfileId,
                [
                    (int) $ujian->tugasAkhir?->dosen_pembimbing_1_id,
                    (int) $ujian->tugasAkhir?->dosen_pembimbing_2_id,
                ],
                true
            );

        $batchTa = $ujian->tugasAkhir?->batchTa;
        $actionRole = $request->input('action_role');

        if ($actionRole === 'pembimbing') {
            abort_unless(
                $isPembimbing,
                403,
                'Akses ditolak: Hanya Dosen Pembimbing tim ini yang berwenang memproses Form Siap Maju.'
            );
            $processKoordinator = false;
            $processPembimbing = true;
        } elseif ($actionRole === 'koordinator') {
            abort_unless(
                $isKoordinator,
                403,
                'Akses ditolak: Hanya Koordinator TA yang berwenang memverifikasi kelengkapan berkas ujian.'
            );
            if ($batchTa !== null && ! $batchTa->isManagedBy($user)) {
                abort(403, $batchTa->readOnlyMessage());
            }
            $processKoordinator = true;
            $processPembimbing = false;
        } else {
            if (! $isKoordinator && ! $isPembimbing) {
                abort(403, 'Akses ditolak: Hanya Koordinator TA atau Dosen Pembimbing tim ini yang berwenang memproses verifikasi ujian.');
            }

            if ($isKoordinator && $batchTa !== null && $batchTa->created_by !== null && ! $batchTa->isManagedBy($user)) {
                if (! $isPembimbing || ! $request->filled('status_persetujuan_pembimbing')) {
                    abort(403, $batchTa->readOnlyMessage());
                }
                $processKoordinator = false;
                $processPembimbing = true;
            } else {
                $processKoordinator = $isKoordinator;
                $processPembimbing = $isPembimbing;
            }
        }

        $rules = [];
        if ($processKoordinator) {
            $rules['status_dokumen'] = ['required', 'in:berkas_lengkap,berkas_kurang'];
            $rules['catatan_verifikasi_ta'] = ['nullable', 'string', 'max:2000'];
        }

        if ($processPembimbing) {
            $rules['status_persetujuan_pembimbing'] = ['required', 'in:diizinkan,tidak_diizinkan'];
            $rules['catatan_persetujuan_pembimbing'] = ['nullable', 'required_if:status_persetujuan_pembimbing,tidak_diizinkan', 'string', 'max:2000'];
        }

        $request->validate($rules);

        DB::transaction(function () use ($request, $ujian, $processKoordinator, $processPembimbing) {
            $locked = UjianTa::whereKey($ujian->id)->lockForUpdate()->firstOrFail();
            $updates = [];

            if ($processKoordinator) {
                $updates['status_dokumen'] = $request->status_dokumen;
                $updates['catatan_verifikasi_ta'] = $request->catatan_verifikasi_ta;
                $updates['verified_by_ta_id'] = Auth::id();
            }

            if ($processPembimbing) {
                $ta = $locked->tugasAkhir;
                $dosenId = (int) Auth::user()->dosenProfile?->id;
                $isDualSupervision = $ta?->dosen_pembimbing_1_id
                    && $ta?->dosen_pembimbing_2_id;
                $field = (int) $ta?->dosen_pembimbing_1_id === $dosenId
                    ? 'persetujuan_pembimbing_1'
                    : 'persetujuan_pembimbing_2';
                if ($isDualSupervision) {
                    $locked->{$field} = $request->status_persetujuan_pembimbing;
                    $firstApproved = $field === 'persetujuan_pembimbing_1'
                        ? true
                        : $locked->persetujuan_pembimbing_1 === 'diizinkan';
                    $secondApproved = $field === 'persetujuan_pembimbing_2'
                        ? true
                        : $locked->persetujuan_pembimbing_2 === 'diizinkan';
                    $updates['persetujuan_pembimbing_1'] = $locked->persetujuan_pembimbing_1;
                    $updates['persetujuan_pembimbing_2'] = $locked->persetujuan_pembimbing_2;
                    $updates['status_persetujuan_pembimbing'] = $request->status_persetujuan_pembimbing === 'tidak_diizinkan'
                        ? 'tidak_diizinkan'
                        : ($firstApproved && $secondApproved ? 'diizinkan' : 'menunggu_verifikasi');
                } else {
                    $updates['status_persetujuan_pembimbing'] = $request->status_persetujuan_pembimbing;
                }
                $updates['catatan_persetujuan_pembimbing'] = $request->catatan_persetujuan_pembimbing;
                $updates['pengajuan_ulang_setelah'] = $request->status_persetujuan_pembimbing === 'tidak_diizinkan'
                    ? now()->addWeek()
                    : null;
            }

            $locked->update($updates);
        });

        if ($processPembimbing && $request->status_persetujuan_pembimbing === 'tidak_diizinkan') {
            $msg = 'Form siap maju belum diizinkan. Mahasiswa dapat mengajukan ulang setelah jeda 1 minggu sesuai feedback pembimbing.';
        } elseif ($processKoordinator) {
            $msg = $request->status_dokumen === 'berkas_lengkap'
                ? 'Dokumen dinyatakan LENGKAP & VALID oleh Koordinator TA!'
                : 'Dokumen ditandai KURANG LENGKAP. Catatan revisi telah diteruskan ke mahasiswa.';
        } else {
            $msg = 'Persetujuan Form Siap Maju oleh Dosen Pembimbing berhasil disimpan.';
        }

        return redirect()->back()->with('success', $msg);
    }

    public function tetapkanJadwal(Request $request, UjianTa $ujian): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isBaak()) {
            abort(403, 'Akses ditolak: Hanya BAAK yang berwenang menetapkan tanggal ujian dan menunjuk dosen penguji.');
        }

        if ($ujian->status_dokumen !== 'berkas_lengkap') {
            return redirect()->back()->with('error', 'Penetapan jadwal gagal: Berkas dokumen persyaratan ujian belum dinyatakan lengkap oleh Koordinator TA.');
        }

        if ($ujian->status_persetujuan_pembimbing !== 'diizinkan') {
            return redirect()->back()->with('error', 'Penetapan jadwal gagal: Form siap maju belum diizinkan oleh Koordinator TA berdasarkan persetujuan pembimbing.');
        }

        $validated = $request->validate([
            'tanggal_ujian' => ['required', 'date'],
            'dosen_penguji_1_id' => ['required', 'exists:dosen_profiles,id'],
            'dosen_penguji_2_id' => ['required', 'exists:dosen_profiles,id', 'different:dosen_penguji_1_id'],
            'ruangan' => ['required', 'string', 'max:100'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'link_zoom' => ['nullable', 'url', 'max:255'],
        ], [
            'tanggal_ujian.required' => 'Tanggal pelaksanaan ujian wajib ditentukan.',
            'dosen_penguji_1_id.required' => 'Dosen Penguji 1 wajib dipilih.',
            'dosen_penguji_1_id.exists' => 'Dosen Penguji 1 tidak valid.',
            'dosen_penguji_2_id.required' => 'Dosen Penguji 2 wajib dipilih.',
            'dosen_penguji_2_id.exists' => 'Dosen Penguji 2 tidak valid.',
            'dosen_penguji_2_id.different' => 'Dosen Penguji 1 dan Dosen Penguji 2 harus merupakan dosen yang berbeda.',
            'ruangan.required' => 'Ruangan ujian/sidang wajib dipilih.',
            'jam_mulai.required' => 'Jam mulai ujian/sidang wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai tidak valid.',
            'jam_selesai.required' => 'Jam selesai ujian/sidang wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai tidak valid.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ]);

        $pesanBentrok = $this->cekBentrokJadwal(
            $ujian,
            $validated['tanggal_ujian'],
            $validated['jam_mulai'],
            $validated['jam_selesai'],
            $validated['ruangan'],
            (int) $validated['dosen_penguji_1_id'],
            (int) $validated['dosen_penguji_2_id']
        );

        if ($pesanBentrok !== null) {
            return redirect()->back()->with('error', 'Penetapan jadwal gagal: ' . $pesanBentrok);
        }

        DB::transaction(function () use ($validated, $ujian) {
            $dataToUpdate = [
                'tanggal_ujian' => $validated['tanggal_ujian'],
                'dosen_penguji_1_id' => $validated['dosen_penguji_1_id'],
                'dosen_penguji_2_id' => $validated['dosen_penguji_2_id'],
                'status_ujian' => 'terjadwal',
            ];

            if (! empty($validated['ruangan'])) {
                $dataToUpdate['ruangan'] = $validated['ruangan'];
            }
            if (! empty($validated['jam_mulai'])) {
                $dataToUpdate['jam_mulai'] = $validated['jam_mulai'];
            }
            if (! empty($validated['jam_selesai'])) {
                $dataToUpdate['jam_selesai'] = $validated['jam_selesai'];
            }
            if (array_key_exists('link_zoom', $validated)) {
                $dataToUpdate['link_zoom'] = $validated['link_zoom'];
            }

            $ujian->update($dataToUpdate);
        });

        return redirect()->back()
            ->with('success', 'Tanggal pelaksanaan ujian, 2 Dosen Penguji, dan fasilitas berhasil diterbitkan oleh BAAK ITDel.');
    }

    public function alokasiFasilitas(Request $request, UjianTa $ujian): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isBaak()) {
            abort(403, 'Akses ditolak: Hanya BAAK yang berwenang mengalokasikan fasilitas dan ruangan ujian/sidang.');
        }

        if ($ujian->status_dokumen !== 'berkas_lengkap') {
            return redirect()->back()->with('error', 'Alokasi fasilitas gagal: Berkas pendaftaran belum diverifikasi lengkap oleh Koordinator TA.');
        }

        if ($ujian->status_persetujuan_pembimbing !== 'diizinkan') {
            return redirect()->back()->with('error', 'Alokasi fasilitas gagal: Form siap maju belum diizinkan oleh Koordinator TA berdasarkan persetujuan pembimbing.');
        }

        if (! $ujian->tanggal_ujian) {
            return redirect()->back()->with('error', 'Alokasi fasilitas gagal: Tanggal pelaksanaan ujian/sidang belum ditetapkan.');
        }

        if (! $ujian->dosen_penguji_1_id || ! $ujian->dosen_penguji_2_id) {
            return redirect()->back()->with('error', 'Alokasi fasilitas gagal: Dosen Penguji 1 dan Dosen Penguji 2 belum ditetapkan.');
        }

        $validated = $request->validate([
            'ruangan' => ['required', 'string', 'max:100'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'link_zoom' => ['nullable', 'url', 'max:255'],
        ], [
            'ruangan.required' => 'Ruangan ujian/sidang wajib dipilih.',
            'jam_mulai.required' => 'Jam mulai ujian/sidang wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai tidak valid.',
            'jam_selesai.required' => 'Jam selesai ujian/sidang wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai tidak valid.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ]);

        $pesanBentrok = $this->cekBentrokJadwal(
            $ujian,
            $ujian->tanggal_ujian->toDateString(),
            $validated['jam_mulai'],
            $validated['jam_selesai'],
            $validated['ruangan'],
            (int) $ujian->dosen_penguji_1_id,
            (int) $ujian->dosen_penguji_2_id
        );

        if ($pesanBentrok !== null) {
            return redirect()->back()->with('error', 'Alokasi fasilitas gagal: ' . $pesanBentrok);
        }

        DB::transaction(function () use ($validated, $ujian) {
            $ujian->update([
                'ruangan' => $validated['ruangan'],
                'jam_mulai' => $validated['jam_mulai'],
                'jam_selesai' => $validated['jam_selesai'],
                'link_zoom' => $validated['link_zoom'] ?? null,
            ]);
        });

        return redirect()->back()
            ->with('success', 'Fasilitas ruangan, jam pelaksanaan ujian/sidang, dan link Zoom berhasil diterbitkan oleh BAAK IT Del.');
    }

    public function simpanHasil(StoreUjianResultRequest $request, UjianTa $ujian): RedirectResponse
    {
        $user = Auth::user();
        $ujian->loadMissing('tugasAkhir');

        $dosenProfileId = $user?->dosenProfile?->id;
        $isKoordinator = $user && $user->isKoordinator();
        $isPenguji = $user && $user->isDosen() && $dosenProfileId && in_array(
            (int) $dosenProfileId,
            [(int) $ujian->dosen_penguji_1_id, (int) $ujian->dosen_penguji_2_id],
            true
        );

        if (! $isKoordinator && ! $isPenguji) {
            abort(403, 'Akses ditolak: Hanya Koordinator TA atau Dosen Penguji yang berwenang menetapkan hasil ujian.');
        }

        if (! in_array($ujian->status_ujian, ['terjadwal', 'revisi', 'lulus', 'tidak_lulus'], true) || ! $ujian->tanggal_ujian) {
            return redirect()->back()->with('error', 'Hasil ujian hanya dapat diinput setelah ujian berstatus Terjadwal oleh BAAK.');
        }

        $validated = $request->validated();
        if ($ujian->jenis_ujian === UjianTa::JENIS_UJIAN_SIDANG_AKHIR
            && $validated['status_ujian'] === 'revisi'
            && blank($validated['catatan_hasil_ujian'] ?? null)) {
            return redirect()->back()->with('error', 'Catatan revisi wajib diisi untuk hasil Lulus dengan Revisi.');
        }

        DB::transaction(function () use ($ujian, $validated) {
            $lockedUjian = UjianTa::with('tugasAkhir')->whereKey($ujian->id)->lockForUpdate()->firstOrFail();

            $updateData = [
                'status_ujian' => $validated['status_ujian'],
            ];

            $isSidangAkhir = $lockedUjian->jenis_ujian === UjianTa::JENIS_UJIAN_SIDANG_AKHIR;
            if ($isSidangAkhir && $validated['status_ujian'] === 'revisi') {
                $updateData['status_revisi'] = 'menunggu_revisi';
                $updateData['catatan_revisi_penguji'] = $validated['catatan_hasil_ujian'] ?? null;
            } elseif ($isSidangAkhir && $validated['status_ujian'] === 'lulus') {
                $updateData['status_revisi'] = 'tidak_ada';
                $updateData['catatan_revisi_penguji'] = null;
            }

            if (! empty($validated['catatan_hasil_ujian'])) {
                $prefix = '[Hasil Sidang - ' . strtoupper($validated['status_ujian']) . '] ';
                $updateData['catatan_verifikasi_ta'] = trim(
                    ($lockedUjian->catatan_verifikasi_ta ? $lockedUjian->catatan_verifikasi_ta . "\n\n" : '')
                    . $prefix . $validated['catatan_hasil_ujian']
                );
            }

            $lockedUjian->update($updateData);

            // Jika LULUS, otomatis naikkan fase & status Tugas Akhir ke tahap berikutnya
            if ($validated['status_ujian'] === 'lulus' && $lockedUjian->tugasAkhir) {
                $nextProgression = match ($lockedUjian->jenis_ujian) {
                    UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL => ['fase' => 'ta_1', 'status' => 'pengerjaan'],
                    UjianTa::JENIS_UJIAN_TA_1 => ['fase' => 'semhas', 'status' => 'pengerjaan'],
                    UjianTa::JENIS_UJIAN_SEMHAS => ['fase' => 'sidang_akhir', 'status' => 'sidang_akhir'],
                    UjianTa::JENIS_UJIAN_SIDANG_AKHIR => ['fase' => 'selesai', 'status' => 'lulus_final'],
                    default => null,
                };

                if ($nextProgression !== null) {
                    $lockedUjian->tugasAkhir->update($nextProgression);
                }
            } elseif ($isSidangAkhir && $validated['status_ujian'] === 'revisi' && $lockedUjian->tugasAkhir) {
                $lockedUjian->tugasAkhir->update(['status' => 'revisi']);
            }
        });

        $pesan = $ujian->jenis_ujian === UjianTa::JENIS_UJIAN_SIDANG_AKHIR && $validated['status_ujian'] === 'revisi'
            ? 'Hasil sidang akhir LULUS DENGAN REVISI disimpan. Mahasiswa dapat mengunggah perbaikan naskah.'
            : ($validated['status_ujian'] === 'lulus'
            ? 'Hasil ujian LULUS berhasil disimpan. Fase Tugas Akhir mahasiswa otomatis naik ke tahap berikutnya.'
            : 'Status hasil ujian (' . strtoupper($validated['status_ujian']) . ') berhasil disimpan.');

        return redirect()->back()->with('success', $pesan);
    }

    public function submitRevisi(StoreExamRevisionRequest $request, UjianTa $ujian): RedirectResponse
    {
        $validated = $request->validated();
        $filePath = $request->hasFile('file_revisi_mahasiswa')
            ? $request->file('file_revisi_mahasiswa')->store('uploads/revisi-sidang', 'public')
            : null;

        DB::transaction(function () use ($ujian, $validated, $filePath): void {
            $locked = UjianTa::whereKey($ujian->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status_revisi === 'menunggu_revisi', 409);
            $locked->update([
                'file_revisi_mahasiswa' => $filePath ?? $locked->file_revisi_mahasiswa,
                'link_revisi_mahasiswa' => $validated['link_revisi_mahasiswa'] ?? null,
            ]);
        });

        return redirect()->back()->with('success', 'Berkas perbaikan revisi berhasil dikirim kepada Dosen Penguji.');
    }

    public function reviewRevisi(ReviewExamRevisionRequest $request, UjianTa $ujian): RedirectResponse
    {
        DB::transaction(function () use ($ujian, $request): void {
            $locked = UjianTa::with('tugasAkhir')->whereKey($ujian->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status_revisi === 'menunggu_revisi', 409);
            abort_unless($locked->file_revisi_mahasiswa || $locked->link_revisi_mahasiswa, 422, 'Mahasiswa belum mengirim berkas perbaikan revisi.');

            $locked->update([
                'status_revisi' => 'revisi_disetujui',
                'catatan_revisi_penguji' => $request->validated('catatan_revisi_penguji')
                    ?: $locked->catatan_revisi_penguji,
            ]);
            $locked->tugasAkhir?->update([
                'status' => 'lulus_final',
                'fase' => 'selesai',
            ]);
        });

        return redirect()->back()->with('success', 'Revisi pasca-sidang disetujui dan Tugas Akhir ditetapkan lulus final.');
    }

    private function cekBentrokJadwal(
        UjianTa $ujian,
        string $tanggalUjian,
        string $jamMulai,
        string $jamSelesai,
        string $ruangan,
        int $penguji1Id,
        int $penguji2Id
    ): ?string {
        $ujian->loadMissing('tugasAkhir');
        $ta = $ujian->tugasAkhir;
        $pembimbingIds = array_filter([
            (int) $ta?->dosen_pembimbing_1_id,
            (int) $ta?->dosen_pembimbing_2_id,
        ]);

        if (in_array($penguji1Id, $pembimbingIds, true) || in_array($penguji2Id, $pembimbingIds, true)) {
            return 'Dosen Pembimbing tim ini tidak dapat ditunjuk sebagai Dosen Penguji pada sidang yang sama.';
        }

        $bentrokRuangan = UjianTa::where('id', '!=', $ujian->id)
            ->whereDate('tanggal_ujian', $tanggalUjian)
            ->where('ruangan', $ruangan)
            ->whereIn('status_ujian', ['terjadwal', 'selesai', 'lulus'])
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->first();

        if ($bentrokRuangan) {
            return "Bentrok ruangan: {$ruangan} sudah digunakan pada tanggal tersebut pukul "
                . substr($bentrokRuangan->jam_mulai, 0, 5) . ' - ' . substr($bentrokRuangan->jam_selesai, 0, 5) . ' WIB.';
        }

        $bentrokPenguji = UjianTa::where('id', '!=', $ujian->id)
            ->whereDate('tanggal_ujian', $tanggalUjian)
            ->whereIn('status_ujian', ['terjadwal', 'selesai', 'lulus'])
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->where(function ($q) use ($penguji1Id, $penguji2Id) {
                $q->whereIn('dosen_penguji_1_id', [$penguji1Id, $penguji2Id])
                    ->orWhereIn('dosen_penguji_2_id', [$penguji1Id, $penguji2Id]);
            })
            ->first();

        if ($bentrokPenguji) {
            return 'Bentrok jadwal penguji: Salah satu dosen penguji sudah memiliki jadwal ujian lain pada rentang waktu yang sama ('
                . substr($bentrokPenguji->jam_mulai, 0, 5) . ' - ' . substr($bentrokPenguji->jam_selesai, 0, 5) . ' WIB).';
        }

        return null;
    }
}
