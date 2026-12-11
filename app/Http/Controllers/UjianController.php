<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUjianTaRequest;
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

            // Mahasiswa hanya menerima myUjian dan myTugasAkhir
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

        // Pada /ujian, semua Dosen (termasuk yang menjabat Koordinator TA) berfokus pada peran Dosen Pembimbing & Penguji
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

                $query->where(function ($outer) use ($dosenProfile) {
                    $outer->whereHas('tugasAkhir', function ($q) use ($dosenProfile) {
                        $q->where('dosen_pembimbing_1_id', $dosenProfile->id)
                            ->orWhere('dosen_pembimbing_2_id', $dosenProfile->id);
                    })
                        ->orWhere('dosen_penguji_1_id', $dosenProfile->id)
                        ->orWhere('dosen_penguji_2_id', $dosenProfile->id);
                });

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

        // Active lecturers for examiner selection (BAAK)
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
                        .$pengajuanTerakhir->pengajuan_ulang_setelah->format('d M Y H:i').'.'
                );
            }
        } elseif ($pengajuanTerakhir
            && $pengajuanTerakhir->status_dokumen !== 'berkas_kurang'
            && $pengajuanTerakhir->status_persetujuan_pembimbing !== 'tidak_diizinkan') {
            return redirect()->back()->with('error', 'Pengajuan untuk tahap ujian ini masih diproses atau sudah disetujui.');
        }

        // Cek syarat akademik dasar pendaftaran ujian (4 jenis resmi FITE)
        $approvedBabsCount = $tugasAkhir->logbooks()
            ->where('status_verifikasi', 'disetujui')
            ->get(['bab_progresses', 'bab_progress'])
            ->flatMap(fn ($logbook) => $logbook->bab_progresses ?: [$logbook->bab_progress])
            ->unique()
            ->count();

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
                $updates['status_persetujuan_pembimbing'] = $request->status_persetujuan_pembimbing;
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
}