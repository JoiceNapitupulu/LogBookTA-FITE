<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreJanjiBimbinganRequest;
use App\Http\Requests\UpdateJanjiBimbinganLokasiRequest;
use App\Models\DosenProfile;
use App\Models\JanjiBimbingan;
use App\Models\TugasAkhir;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class JanjiBimbinganController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        if ($user->isTA() || $user->isBaak()) {
            abort(403, 'Akses ditolak: Fitur Janji Bimbingan hanya tersedia untuk Mahasiswa TA dan Dosen Pembimbing.');
        }

        $query = JanjiBimbingan::with([
            'tugasAkhir.mahasiswa.user',
            'tugasAkhir.anggota.user',
            'dosen.user',
        ]);

        if ($user->isMahasiswa()) {
            $tugasAkhir = $user->tugasAkhir();

            if ($tugasAkhir) {
                $query->where('tugas_akhir_id', $tugasAkhir->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($user->isDosen()) {
            $dosenProfile = $user->dosenProfile;
            if ($dosenProfile) {
                $query->where('dosen_id', $dosenProfile->id);
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $janjiList = $query->latest('tanggal_waktu')->paginate(15)->withQueryString();

        // Arah pengajuan Mahasiswa -> Dosen Pembimbing:
        // Dropdown mahasiswa HANYA menampilkan Pembimbing 1 & Pembimbing 2 miliknya.
        $myTugasAkhir = null;
        $bimbinganTaList = collect();
        $dosenList = collect();

        if ($user->isMahasiswa()) {
            $myTugasAkhir = $user->tugasAkhir();
            if ($myTugasAkhir) {
                $myTugasAkhir->loadMissing(['anggota.user', 'pembimbing1.user', 'pembimbing2.user']);
                $dosenList = collect([
                    $myTugasAkhir->pembimbing1,
                    $myTugasAkhir->pembimbing2,
                ])->filter()->unique('id')->values();
            }
        } elseif ($user->isDosen() && $user->dosenProfile) {
            $dosenList = collect([$user->dosenProfile->loadMissing('user')]);
            $bimbinganTaList = $user->dosenProfile->tugasAkhirBimbingan()
                ->with(['mahasiswa.user', 'anggota.user'])
                ->get();
        }

        return view('bimbingan.index', compact('janjiList', 'dosenList', 'myTugasAkhir', 'bimbinganTaList'));
    }

    public function store(StoreJanjiBimbinganRequest $request): RedirectResponse
    {
        $user = $request->user() ?? Auth::user();
        $validated = $request->validated();

        if ($user && $user->isMahasiswa()) {
            $tugasAkhir = $user->tugasAkhir();
            if (! $tugasAkhir) {
                abort(403, 'Akses ditolak: Anda belum memiliki Tugas Akhir aktif.');
            }

            // Jika form mengirim tugas_akhir_id, pastikan milik kelompoknya
            if ($request->filled('tugas_akhir_id') && (int) $request->tugas_akhir_id !== $tugasAkhir->id) {
                abort(403, 'Akses ditolak: Anda hanya dapat mengajukan janji bimbingan untuk Tugas Akhir kelompok Anda sendiri.');
            }

            if (! $tugasAkhir->isAnggota($user)) {
                abort(403, 'Akses ditolak: Anda bukan anggota kelompok Tugas Akhir ini.');
            }

            if ($tugasAkhir->isLulusFinal()) {
                return redirect()->back()->with('error', 'Tugas Akhir sudah lulus final. Janji bimbingan baru tidak dapat diajukan.');
            }

            if (empty($validated['dosen_id'])) {
                abort(422, 'Dosen pembimbing wajib dipilih.');
            }

            $allowedDosenIds = array_values(array_filter([
                $tugasAkhir->dosen_pembimbing_1_id ? (int) $tugasAkhir->dosen_pembimbing_1_id : null,
                $tugasAkhir->dosen_pembimbing_2_id ? (int) $tugasAkhir->dosen_pembimbing_2_id : null,
            ]));

            if (! in_array((int) $validated['dosen_id'], $allowedDosenIds, true)) {
                abort(403, 'Akses ditolak: Anda hanya dapat mengajukan janji bimbingan kepada Dosen Pembimbing 1 atau Pembimbing 2 Anda.');
            }

            $validated['tugas_akhir_id'] = $tugasAkhir->id;
            $validated['inisiator'] = 'mahasiswa';
        } else {
            // Inisiator Dosen: hanya boleh untuk mahasiswa bimbingannya sendiri
            $dosenProfile = $user?->dosenProfile;
            if (! $dosenProfile) {
                abort(403, 'Akses ditolak: Profil dosen tidak ditemukan.');
            }

            $tugasAkhir = TugasAkhir::find($validated['tugas_akhir_id'] ?? null);
            if (! $tugasAkhir || ! $dosenProfile->isPembimbingOf($tugasAkhir)) {
                abort(403, 'Akses ditolak: Anda hanya dapat mengajukan janji bimbingan kepada mahasiswa bimbingan Anda.');
            }

            $validated['inisiator'] = 'dosen';
            $validated['dosen_id'] = $dosenProfile->id;
        }

        $validated['status'] = 'menunggu_persetujuan';

        DB::transaction(function () use ($validated) {
            JanjiBimbingan::create($validated);
        });

        return redirect()->back()
            ->with('success', 'Jadwal janji bimbingan berhasil diajukan dan dikirimkan!');
    }

    /**
     * Memperbarui lokasi ruangan / tautan meeting (mis. setelah booking ruangan via Staf BAAK di luar sistem).
     */
    public function updateLokasi(UpdateJanjiBimbinganLokasiRequest $request, JanjiBimbingan $janjiBimbingan): RedirectResponse
    {
        $user = $request->user() ?? Auth::user();
        $janjiBimbingan->loadMissing('tugasAkhir');

        $isAuthorized = false;
        if ($user && $user->isMahasiswa()) {
            $ta = $user->tugasAkhir();
            $isAuthorized = $ta !== null
                && (int) $ta->id === (int) $janjiBimbingan->tugas_akhir_id
                && $ta->isAnggota($user);
        } elseif ($user && $user->isDosen()) {
            $isAuthorized = $user->dosenProfile !== null
                && (int) $user->dosenProfile->id === (int) $janjiBimbingan->dosen_id;
        }

        if (! $isAuthorized) {
            abort(403, 'Akses ditolak: Anda tidak berwenang memperbarui lokasi janji bimbingan ini.');
        }

        if (! in_array($janjiBimbingan->status, ['menunggu_persetujuan', 'disetujui'], true)) {
            return redirect()->back()
                ->with('error', 'Lokasi tidak dapat diubah untuk janji bimbingan yang sudah selesai atau ditolak.');
        }

        $validated = $request->validated();

        DB::transaction(function () use ($janjiBimbingan, $validated) {
            $data = [
                'lokasi_atau_link' => trim((string) $validated['lokasi_atau_link']),
            ];
            if (! empty($validated['metode'])) {
                $data['metode'] = $validated['metode'];
            }

            $janjiBimbingan->update($data);
        });

        return redirect()->back()
            ->with('success', 'Lokasi ruangan / tautan janji bimbingan berhasil diperbarui.');
    }

    public function updateStatus(Request $request, JanjiBimbingan $janjiBimbingan): RedirectResponse
    {
        $user = $request->user() ?? Auth::user();
        if (! $user || ! $user->isDosen()) {
            abort(403, 'Akses ditolak: Hanya Dosen yang berwenang memperbarui status janji bimbingan.');
        }

        $dosenProfile = $user->dosenProfile;
        if (! $dosenProfile || $janjiBimbingan->dosen_id !== $dosenProfile->id) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk mengubah status janji bimbingan dosen lain.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:disetujui,ditolak,selesai'],
            'tanggal_waktu' => ['nullable', 'date'],
            'catatan_hasil' => [
                'nullable',
                'required_if:status,selesai',
                'string',
                'min:10',
                'max:2000',
            ],
            'alasan_penolakan' => ['nullable', 'string', 'max:500'],
        ], [
            'status.required' => 'Status janji bimbingan wajib dipilih.',
            'status.in' => 'Status janji bimbingan tidak valid.',
            'catatan_hasil.required_if' => 'Catatan hasil bimbingan wajib diisi ketika menandai sesi bimbingan telah selesai.',
            'catatan_hasil.min' => 'Catatan hasil bimbingan minimal berisi 10 karakter.',
            'catatan_hasil.max' => 'Catatan hasil bimbingan maksimal berisi 2000 karakter.',
        ]);

        $previousDate = $janjiBimbingan->tanggal_waktu?->toDateTimeString();
        DB::transaction(function () use ($validated, $janjiBimbingan) {
            $data = [
                'status' => $validated['status'],
            ];
            if (! empty($validated['tanggal_waktu'])) {
                $data['tanggal_waktu'] = $validated['tanggal_waktu'];
            }

            if ($validated['status'] === 'selesai') {
                $data['catatan_hasil'] = $validated['catatan_hasil'];
            } elseif ($validated['status'] === 'ditolak') {
                $data['alasan_penolakan'] = $validated['alasan_penolakan'] ?? null;
            }

            $janjiBimbingan->update($data);
        });

        $newDate = $janjiBimbingan->fresh()->tanggal_waktu?->toDateTimeString();
        if ($validated['status'] === 'disetujui' || ($newDate !== null && $newDate !== $previousDate)) {
            $tugasAkhir = $janjiBimbingan->tugasAkhir()->with(['anggota.user', 'mahasiswa.user'])->first();
            $recipients = $tugasAkhir
                ? $tugasAkhir->anggota->pluck('user')->push($tugasAkhir->mahasiswa?->user)->filter()->unique('id')
                : collect();
            $rescheduled = $newDate !== null && $newDate !== $previousDate;
            $message = $rescheduled
                ? 'Janji bimbingan dijadwalkan ulang ke '.$janjiBimbingan->fresh()->tanggal_waktu->format('d M Y H:i').'.'
                : 'Janji bimbingan Anda telah disetujui oleh Dosen Pembimbing.';
            $recipients->each(fn ($recipient) => $recipient->notify(new \App\Notifications\AcademicStatusNotification(
                $rescheduled ? 'Janji bimbingan dijadwalkan ulang' : 'Janji bimbingan disetujui',
                $message,
                route('bimbingan.index')
            )));
        }

        $message = match ($validated['status']) {
            'disetujui' => 'Janji bimbingan berhasil disetujui!',
            'ditolak' => 'Janji bimbingan telah ditolak.',
            'selesai' => 'Sesi bimbingan berhasil ditandai selesai beserta catatan hasil bimbingan!',
        };

        return redirect()->back()->with('success', $message);
    }
}
