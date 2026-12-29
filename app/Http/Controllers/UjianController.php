<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUjianTaRequest;
use App\Http\Requests\StoreExamRevisionRequest;
use App\Http\Requests\ReviewExamRevisionRequest;
use App\Http\Requests\StoreUjianResultRequest;
use App\Models\DosenProfile;
use App\Models\UjianTa;
use App\Models\User;
use App\Notifications\AcademicStatusNotification;
use App\Services\PreTaStageService;
use App\Services\UjianTaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class UjianController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        // 1. Mahasiswa active application
        $myUjian = null;
        $myUjianList = collect();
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

                $myUjianList = $ujianQuery->latest()->get();
                $myUjian = $myUjianList->first();
            }

            return view('ujian.index', compact('myUjian', 'myUjianList', 'myTugasAkhir', 'formStage'));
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
                } elseif ($dosenProfile->prodi) {
                    $koorProdi = $dosenProfile->prodi;
                    $query->where(function ($outer) use ($dosenProfile, $koorProdi) {
                        $outer->whereHas('tugasAkhir', function ($q) use ($dosenProfile, $koorProdi) {
                            $q->where('prodi', $koorProdi)
                                ->orWhere('dosen_pembimbing_1_id', $dosenProfile->id)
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
            $query->where('status_persetujuan_pembimbing', 'diizinkan')
                ->whereNotNull('dosen_penguji_1_id')
                ->whereNotNull('dosen_penguji_2_id');
            $query->orderByRaw("CASE WHEN tanggal_ujian IS NULL OR ruangan IS NULL THEN 0 ELSE 1 END");
        }

        $calendarUjian = (clone $query)
            ->orderBy('tanggal_ujian')
            ->orderBy('jam_mulai')
            ->get();

        $allUjian = $query->latest()->paginate(20)->withQueryString();

        $dosenList = collect();

        $currentDosenProfileId = $user->dosenProfile?->id;

        return view('ujian.index', compact(
            'myUjian',
            'myTugasAkhir',
            'allUjian',
            'calendarUjian',
            'pembimbingUjian',
            'dosenList',
            'currentDosenProfileId'
        ));
    }

    public function store(StoreUjianTaRequest $request, UjianTaService $ujianService): RedirectResponse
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

        if ($tugasAkhir->isLulusFinal()) {
            return redirect()->back()->with('error', 'Pendaftaran ujian gagal: Tugas Akhir Anda sudah dinyatakan lulus final.');
        }

        $validated = $request->validated();
        unset($validated['konfirmasi_persetujuan_pembimbing']);
        $jenisUjian = $validated['jenis_ujian'];
        $eligibility = $ujianService->checkRegistrationEligibility($tugasAkhir, $jenisUjian);
        if ($eligibility['error'] !== null) {
            return redirect()->back()->with('error', $eligibility['error']);
        }

        $validated['tugas_akhir_id'] = $tugasAkhir->id;
        $validated['status_persetujuan_pembimbing'] = 'menunggu_verifikasi';
        $latest = $eligibility['latest'];
        $isRepeat = $latest && ($latest->status_persetujuan_pembimbing === 'tidak_diizinkan' || $latest->status_ujian === 'tidak_lulus');
        $validated['batch_pengajuan'] = ($latest?->batch_pengajuan ?? 0) + ($isRepeat ? 1 : ($latest ? 0 : 1));

        if ($request->hasFile('file_persyaratan')) {
            $path = $request->file('file_persyaratan')->store('uploads/persyaratan', 'public');
            $validated['file_persyaratan'] = $path;
        }
        foreach (['file_bukti_plagiarisme', 'file_persetujuan_naskah'] as $field) {
            if ($request->hasFile($field)) {
                $validated[$field] = $request->file($field)->store('uploads/persyaratan-ujian', 'public');
            }
        }

        $validated['status_dokumen'] = 'menunggu_verifikasi';
        $validated['status_ujian'] = 'diajukan';

        $existingExaminers = UjianTa::where('tugas_akhir_id', $tugasAkhir->id)
            ->whereNotNull('dosen_penguji_1_id')
            ->whereNotNull('dosen_penguji_2_id')
            ->orderByDesc('id')
            ->first(['dosen_penguji_1_id', 'dosen_penguji_2_id']);

        if ($existingExaminers) {
            $validated['dosen_penguji_1_id'] = $existingExaminers->dosen_penguji_1_id;
            $validated['dosen_penguji_2_id'] = $existingExaminers->dosen_penguji_2_id;
        }

        $ujianService->createRegistration($validated);

        $successMessage = $existingExaminers
            ? 'Form Siap Maju berhasil dikirim ke Dosen Pembimbing. 2 Dosen Penguji tetap otomatis terhubung dari tahap sebelumnya.'
            : 'Form Siap Maju berhasil dikirim dan menunggu persetujuan Dosen Pembimbing.';

        return redirect()->back()->with('success', $successMessage);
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
        $taProdi = $ujian->tugasAkhir?->prodi;
        $koorProdi = $user?->dosenProfile?->prodi;
        $isKoordinatorProdiMatch = $taProdi === null || $koorProdi === null || $taProdi === $koorProdi;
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
            abort_unless(
                $isKoordinatorProdiMatch,
                403,
                'Akses ditolak: Koordinator TA hanya berwenang memproses ujian untuk program studi sendiri.'
            );
            $processKoordinator = true;
            $processPembimbing = false;
        } else {
            if (! $isKoordinator && ! $isPembimbing) {
                abort(403, 'Akses ditolak: Hanya Koordinator TA atau Dosen Pembimbing tim ini yang berwenang memproses verifikasi ujian.');
            }

            $blockedByBatchOrProdi = $isKoordinator && (
                ($batchTa !== null && $batchTa->created_by !== null && ! $batchTa->isManagedBy($user))
                || ! $isKoordinatorProdiMatch
            );

            if ($blockedByBatchOrProdi) {
                if (! $isPembimbing || ! $request->filled('status_persetujuan_pembimbing')) {
                    abort(
                        403,
                        ! $isKoordinatorProdiMatch
                            ? 'Akses ditolak: Koordinator TA hanya berwenang memproses ujian untuk program studi sendiri.'
                            : $batchTa->readOnlyMessage()
                    );
                }
                $processKoordinator = false;
                $processPembimbing = true;
            } else {
                $processKoordinator = $isKoordinator;
                $processPembimbing = $isPembimbing;
            }
        }

        if ($processPembimbing) {
            $canApprove = $ujian->canBeApprovedBySupervisor($dosenProfileId ? (int) $dosenProfileId : null);
            if (! $canApprove) {
                if ($actionRole !== 'pembimbing' && $processKoordinator && ! $request->filled('status_persetujuan_pembimbing')) {
                    $processPembimbing = false;
                } else {
                    return redirect()->back()->with('error', 'Persetujuan Form Siap Maju untuk ujian ini sudah terkunci dan tidak dapat diubah lagi.');
                }
            }
        }

        $rules = [];
        $hasExaminerInput = $request->filled('dosen_penguji_1_id') || $request->filled('dosen_penguji_2_id');
        if ($processKoordinator) {
            $rules['status_dokumen'] = ['nullable', 'in:berkas_lengkap,berkas_kurang'];
            $rules['catatan_verifikasi_ta'] = ['nullable', 'string', 'max:2000'];
            if ($hasExaminerInput) {
                $rules['dosen_penguji_1_id'] = ['required', 'exists:dosen_profiles,id'];
                $rules['dosen_penguji_2_id'] = ['required', 'exists:dosen_profiles,id', 'different:dosen_penguji_1_id'];
            }
        }

        if ($processPembimbing) {
            $rules['status_persetujuan_pembimbing'] = ['required', 'in:diizinkan,tidak_diizinkan'];
            $rules['catatan_persetujuan_pembimbing'] = ['nullable', 'required_if:status_persetujuan_pembimbing,tidak_diizinkan', 'string', 'max:2000'];
        }

        $request->validate($rules);

        if ($processKoordinator && $hasExaminerInput) {
            $supervisors = array_filter([
                (int) $ujian->tugasAkhir?->dosen_pembimbing_1_id,
                (int) $ujian->tugasAkhir?->dosen_pembimbing_2_id,
            ]);
            if (in_array((int) $request->dosen_penguji_1_id, $supervisors, true)
                || in_array((int) $request->dosen_penguji_2_id, $supervisors, true)) {
                return redirect()->back()->withErrors([
                    'dosen_penguji_1_id' => 'Dosen Pembimbing tim ini tidak boleh ditunjuk sebagai Dosen Penguji.',
                ]);
            }
        }

        $lockedError = DB::transaction(function () use ($request, $ujian, $processKoordinator, $processPembimbing, $hasExaminerInput) {
            $locked = UjianTa::whereKey($ujian->id)->lockForUpdate()->firstOrFail();
            $locked->loadMissing('tugasAkhir');
            $updates = [];

            if ($processKoordinator) {
                if ($request->filled('status_dokumen')) {
                    $updates['status_dokumen'] = $request->status_dokumen;
                }
                if ($request->exists('catatan_verifikasi_ta')) {
                    $updates['catatan_verifikasi_ta'] = $request->catatan_verifikasi_ta;
                }
                $updates['verified_by_ta_id'] = Auth::id();
                if ($hasExaminerInput) {
                    $updates['dosen_penguji_1_id'] = $request->dosen_penguji_1_id;
                    $updates['dosen_penguji_2_id'] = $request->dosen_penguji_2_id;
                }
            }

            if ($processPembimbing) {
                $ta = $locked->tugasAkhir;
                $dosenId = (int) Auth::user()->dosenProfile?->id;

                if (! $locked->canBeApprovedBySupervisor($dosenId)) {
                    return 'Persetujuan Form Siap Maju untuk ujian ini sudah terkunci dan tidak dapat diubah lagi.';
                }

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

                // Sinkronkan status_dokumen secara otomatis dari keputusan Form Siap Maju pembimbing.
                if ($updates['status_persetujuan_pembimbing'] === 'diizinkan') {
                    $updates['status_dokumen'] = 'berkas_lengkap';
                } elseif ($updates['status_persetujuan_pembimbing'] === 'tidak_diizinkan') {
                    $updates['status_dokumen'] = 'menunggu_verifikasi';
                }

                $updates['catatan_persetujuan_pembimbing'] = $request->catatan_persetujuan_pembimbing;
                $updates['pengajuan_ulang_setelah'] = $request->status_persetujuan_pembimbing === 'tidak_diizinkan'
                    ? now()->addWeek()
                    : null;
            }

            $locked->update($updates);

            if ($processKoordinator && $hasExaminerInput) {
                UjianTa::where('tugas_akhir_id', $locked->tugas_akhir_id)
                    ->where('id', '!=', $locked->id)
                    ->where('status_ujian', '!=', 'lulus')
                    ->update([
                        'dosen_penguji_1_id' => $request->dosen_penguji_1_id,
                        'dosen_penguji_2_id' => $request->dosen_penguji_2_id,
                    ]);
            }

            return null;
        });

        if ($lockedError !== null) {
            return redirect()->back()->with('error', $lockedError);
        }

        if ($processPembimbing && $request->status_persetujuan_pembimbing === 'tidak_diizinkan') {
            $msg = 'Form siap maju belum diizinkan. Mahasiswa dapat mengajukan ulang setelah jeda 1 minggu sesuai feedback pembimbing.';
        } elseif ($processKoordinator && $hasExaminerInput) {
            $msg = '2 Dosen Penguji tetap berhasil ditetapkan oleh Koordinator TA (berlaku hingga Sidang Akhir).';
        } elseif ($processKoordinator) {
            $msg = $request->status_dokumen === 'berkas_kurang'
                ? 'Catatan Koordinator TA telah disimpan.'
                : 'Pembaruan Koordinator TA berhasil disimpan.';
        } else {
            $msg = 'Persetujuan Form Siap Maju oleh Dosen Pembimbing berhasil disimpan.';
        }

        return redirect()->back()->with('success', $msg);
    }

    public function tetapkanJadwal(Request $request, UjianTa $ujian, UjianTaService $ujianService): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isBaak()) {
            abort(403, 'Akses ditolak: Hanya BAAK yang berwenang menetapkan tanggal, ruangan, dan fasilitas ujian.');
        }

        if ($ujian->status_persetujuan_pembimbing !== 'diizinkan') {
            return redirect()->back()->with('error', 'Penetapan jadwal gagal: Form siap maju belum diizinkan oleh Dosen Pembimbing.');
        }

        if (! $ujian->dosen_penguji_1_id || ! $ujian->dosen_penguji_2_id) {
            return redirect()->back()->with('error', 'Penetapan jadwal gagal: 2 Dosen Penguji belum ditetapkan oleh Koordinator TA.');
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
        ], [
            'tanggal_ujian.required' => 'Tanggal pelaksanaan ujian wajib ditentukan.',
            'ruangan.required' => 'Ruangan ujian/sidang wajib dipilih.',
            'jam_mulai.required' => 'Jam mulai ujian/sidang wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai tidak valid.',
            'jam_selesai.required' => 'Jam selesai ujian/sidang wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai tidak valid.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ]);

        $pesanBentrok = $ujianService->plotSchedule($ujian, $validated);
        if ($pesanBentrok !== null) {
            return redirect()->back()->with('error', 'Penetapan jadwal gagal: '.$pesanBentrok);
        }

        $freshUjian = $ujian->fresh();
        $displayDate = $freshUjian->tanggal_ujian?->format('Y-m-d') ?? '-';
        $displayTime = $freshUjian->jam_mulai ? substr((string) $freshUjian->jam_mulai, 0, 5) : '-';

        $ujian->loadMissing('tugasAkhir.anggota.user', 'tugasAkhir.mahasiswa.user');
        $recipients = $ujian->tugasAkhir
            ? $ujian->tugasAkhir->anggota->pluck('user')->push($ujian->tugasAkhir->mahasiswa?->user)->filter()->unique('id')
            : collect();
        $recipients->each(fn ($recipient) => $recipient->notify(new AcademicStatusNotification(
            'Jadwal ujian diterbitkan',
            "Jadwal {$ujian->jenis_ujian_label} telah diterbitkan pada {$displayDate} pukul {$displayTime} di {$validated['ruangan']}.",
            route('ujian.index')
        )));

        return redirect()->back()
            ->with('success', 'Jadwal pelaksanaan ujian, ruangan, dan fasilitas berhasil diterbitkan oleh BAAK IT Del.');
    }

    public function alokasiFasilitas(Request $request, UjianTa $ujian, UjianTaService $ujianService): RedirectResponse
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

        $pesanBentrok = $ujianService->updateFacilities($ujian, $validated);
        if ($pesanBentrok !== null) {
            return redirect()->back()->with('error', 'Alokasi fasilitas gagal: ' . $pesanBentrok);
        }

        return redirect()->back()
            ->with('success', 'Fasilitas ruangan, jam pelaksanaan ujian/sidang, dan link Zoom berhasil diterbitkan oleh BAAK IT Del.');
    }

    public function simpanHasil(StoreUjianResultRequest $request, UjianTa $ujian, UjianTaService $ujianService): RedirectResponse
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
        $isRevisionResult = in_array($validated['status_ujian'], ['revisi', 'revisi_minor', 'revisi_mayor'], true);
        if ($isRevisionResult && blank($validated['catatan_hasil_ujian'] ?? null)) {
            return redirect()->back()->with('error', 'Catatan revisi wajib diisi untuk hasil Lulus Perbaikan Minor / Mayor.');
        }

        $resultError = $ujianService->recordResult($ujian, $validated);
        if ($resultError !== null) {
            return redirect()->back()->with('error', $resultError);
        }

        $pesan = match ($validated['status_ujian']) {
            'revisi_mayor' => 'Hasil '.$ujian->jenis_ujian_label.' LULUS PERBAIKAN MAYOR disimpan. Mahasiswa dapat mengunggah perbaikan naskah untuk diperiksa 3 pihak (Penguji 1, Penguji 2, Pembimbing).',
            'revisi_minor', 'revisi' => 'Hasil '.$ujian->jenis_ujian_label.' LULUS PERBAIKAN MINOR disimpan. Mahasiswa dapat mengunggah perbaikan naskah untuk diperiksa 3 pihak (Penguji 1, Penguji 2, Pembimbing).',
            'lulus' => 'Hasil '.$ujian->jenis_ujian_label.' LULUS TANPA PERBAIKAN berhasil disimpan dan dikunci permanen. Tahap Tugas Akhir mahasiswa otomatis diperbarui.',
            default => 'Status hasil ujian (TIDAK LULUS) berhasil disimpan. Mahasiswa dapat langsung mendaftar ulang.',
        };

        return redirect()->back()->with('success', $pesan);
    }

    public function submitRevisi(StoreExamRevisionRequest $request, UjianTa $ujian, UjianTaService $ujianService): RedirectResponse
    {
        $validated = $request->validated();
        $filePath = $request->hasFile('file_revisi_mahasiswa')
            ? $request->file('file_revisi_mahasiswa')->store('uploads/revisi-sidang', 'public')
            : null;

        $ujianService->submitRevision($ujian, $filePath, $validated['link_revisi_mahasiswa'] ?? null);

        return redirect()->back()->with('success', 'Berkas perbaikan revisi berhasil dikirim kepada Penguji 1, Penguji 2, dan Dosen Pembimbing.');
    }

    public function reviewRevisi(ReviewExamRevisionRequest $request, UjianTa $ujian, UjianTaService $ujianService): RedirectResponse
    {
        $validated = $request->validated();
        $dosenId = (int) Auth::user()->dosenProfile->id;
        $outcome = $ujianService->reviewRevision(
            $ujian,
            $dosenId,
            $validated['keputusan'],
            $validated['catatan_revisi_penguji'] ?? null
        );

        $isFinalExam = $ujian->jenis_ujian === UjianTa::JENIS_UJIAN_SIDANG_AKHIR;
        $ujian->loadMissing('tugasAkhir.anggota.user', 'tugasAkhir.mahasiswa.user');
        $recipients = $ujian->tugasAkhir
            ? $ujian->tugasAkhir->anggota->pluck('user')->push($ujian->tugasAkhir->mahasiswa?->user)->filter()->unique('id')
            : collect();

        if ($outcome['rejected']) {
            $recipients->each(fn ($recipient) => $recipient->notify(new AcademicStatusNotification(
                'Revisi '.$ujian->jenis_ujian_label.' perlu perbaikan ulang',
                'Salah satu penguji/pembimbing meminta perbaikan ulang pada berkas revisi Anda.',
                route('ujian.index')
            )));

            return redirect()->back()->with('success', 'Catatan perbaikan ulang berhasil dikirim kepada mahasiswa.');
        }

        if ($outcome['finalized']) {
            $notifBody = $isFinalExam
                ? 'Seluruh penguji dan pembimbing telah menyetujui revisi. Tugas Akhir berstatus lulus final dan hasil dikunci permanen.'
                : "Seluruh penguji dan pembimbing menyetujui revisi {$ujian->jenis_ujian_label}. Status ujian naik menjadi LULUS dan dikunci permanen.";

            $recipients->each(fn ($recipient) => $recipient->notify(new AcademicStatusNotification(
                $isFinalExam ? 'Revisi sidang disetujui (Lulus Final)' : 'Revisi '.$ujian->jenis_ujian_label.' disetujui',
                $notifBody,
                route('ujian.index')
            )));

            $flashMessage = $isFinalExam
                ? 'Seluruh pihak menyetujui revisi. Tugas Akhir ditetapkan Lulus Final dan hasil dikunci permanen.'
                : "Seluruh pihak menyetujui revisi {$ujian->jenis_ujian_label}. Status ujian naik ke LULUS dan dikunci permanen.";

            return redirect()->back()->with('success', $flashMessage);
        }

        return redirect()->back()->with('success', 'Persetujuan revisi Anda tercatat. Menunggu persetujuan pihak penguji/pembimbing lainnya.');
    }

    public function berkas(Request $request, UjianTa $ujian, string $type): Response
    {
        $user = $request->user() ?? Auth::user();
        $ujian->loadMissing(['tugasAkhir.anggota', 'tugasAkhir.mahasiswa']);
        $ta = $ujian->tugasAkhir;

        $allowed = false;
        if ($user) {
            if ($user->isMahasiswa()) {
                $allowed = $ta !== null && $ta->isAnggota($user);
            } elseif ($user->isDosen()) {
                $dosenId = (int) ($user->dosenProfile?->id ?? 0);
                $isPembimbing = $ta !== null && $user->isPembimbingOf($ta);
                $isPenguji = $dosenId > 0
                    && ($dosenId === (int) $ujian->dosen_penguji_1_id || $dosenId === (int) $ujian->dosen_penguji_2_id);
                $isKoorProdi = $user->isKoordinator()
                    && (! $user->dosenProfile?->prodi || ($ta !== null && $user->dosenProfile->prodi === $ta->prodi));

                $allowed = $isPembimbing || $isPenguji || $isKoorProdi;
            } elseif ($user->isBaak() || $user->isTA()) {
                $allowed = true;
            }
        }

        if (! $allowed) {
            abort(403, 'Akses ditolak: Anda tidak berwenang mengakses berkas ujian ini.');
        }

        $path = match ($type) {
            'naskah' => $ujian->file_persyaratan,
            'plagiarisme' => $ujian->file_bukti_plagiarisme,
            'revisi' => $ujian->file_revisi_mahasiswa,
            default => null,
        };

        if (! is_string($path) || trim($path) === '') {
            abort(404, 'Berkas ujian tidak ditemukan.');
        }

        $disk = null;
        if (Storage::disk('public')->exists($path)) {
            $disk = 'public';
        } elseif (Storage::disk('local')->exists($path)) {
            $disk = 'local';
        }

        if ($disk === null) {
            abort(404, 'File berkas tidak ditemukan di penyimpanan.');
        }

        $filename = basename($path);

        return Storage::disk($disk)->response($path, $filename, [
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

}
