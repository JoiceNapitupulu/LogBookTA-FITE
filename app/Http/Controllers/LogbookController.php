<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLogbookRequest;
use App\Http\Requests\CreateLogbookFromAppointmentRequest;
use App\Http\Requests\UpdateLogbookReviewRequest;
use App\Models\DosenProfile;
use App\Models\Logbook;
use App\Models\TugasAkhir;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LogbookController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'bab' => ['nullable', 'regex:/^(?:[1-7]|BAB [1-7])$/'],
        ]);
        $selectedBab = $request->filled('bab')
            ? (str_starts_with((string) $request->bab, 'BAB ') ? $request->bab : 'BAB '.$request->bab)
            : null;

        $user = Auth::user();

        if ($user->isTA() || $user->isBaak()) {
            abort(403, 'Akses ditolak: Fitur Logbook Aktivitas hanya tersedia untuk Mahasiswa TA dan Dosen Pembimbing.');
        }

        $query = Logbook::with([
            'tugasAkhir.mahasiswa.user',
            'tugasAkhir.anggota.user',
            'verifiedBy.user',
        ]);
        $myTa = null;

        if ($user->isMahasiswa()) {
            $myTa = $user->tugasAkhir();

            if ($myTa) {
                $myTa->loadMissing('anggota.user');
                $query->where('tugas_akhir_id', $myTa->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($user->isDosen()) {
            $dosenProfile = $user->dosenProfile ?? DosenProfile::where('user_id', $user->id)->first();
            if ($dosenProfile) {
                $bimbinganTaIds = $dosenProfile->tugasAkhirBimbingan()->pluck('id');
                $query->whereIn('tugas_akhir_id', $bimbinganTaIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        // Filters
        if ($request->filled('status')) {
            $query->where('status_verifikasi', $request->status);
        }
        if ($selectedBab) {
            $query->where(function ($chapterQuery) use ($selectedBab) {
                $chapterQuery->whereJsonContains('bab_progresses', $selectedBab)
                    ->orWhere('bab_progress', $selectedBab);
            });
        }

        $logbooks = $query->latest('tanggal')->paginate(15)->withQueryString();

        return view('logbook.index', compact('logbooks', 'myTa', 'selectedBab'));
    }

    public function store(StoreLogbookRequest $request): RedirectResponse
    {
        $user = $request->user() ?? Auth::user();
        if (! $user || ! $user->isMahasiswaTa()) {
            abort(403, 'Akses ditolak: Hanya Mahasiswa Tugas Akhir yang berwenang mengisi entri logbook.');
        }

        $validated = $request->validated();
        $tugasAkhir = $user->tugasAkhir();
        if (! $tugasAkhir) {
            abort(403, 'Akses ditolak: Anda belum terdaftar dalam pengerjaan Tugas Akhir.');
        }

        // Mahasiswa di luar kelompok tidak bisa store logbook ke TA orang lain
        if ($request->filled('tugas_akhir_id') && (int) $request->tugas_akhir_id !== $tugasAkhir->id) {
            abort(403, 'Akses ditolak: Anda hanya dapat mengisi logbook untuk Tugas Akhir kelompok Anda sendiri.');
        }

        if (! $tugasAkhir->isAnggota($user)) {
            abort(403, 'Akses ditolak: Anda bukan anggota kelompok Tugas Akhir ini.');
        }

        $validated['tugas_akhir_id'] = $tugasAkhir->id;
        $validated['bab_progress'] = $validated['bab_progresses'][0];

        if ($request->hasFile('file_dokumen_mhs')) {
            $path = $request->file('file_dokumen_mhs')->store('uploads/logbooks', 'public');
            $validated['file_dokumen_mhs'] = $path;
        }

        $validated['status_verifikasi'] = 'pending';

        Logbook::create($validated);

        return redirect()->back()
            ->with('success', 'Entri logbook baru berhasil dicatat dan diajukan ke Dosen Pembimbing.');
    }

    public function fromAppointment(CreateLogbookFromAppointmentRequest $request, \App\Models\JanjiBimbingan $janjiBimbingan): RedirectResponse
    {
        $user = $request->user();
        $ta = $user->tugasAkhir();
        abort_unless($ta && $ta->isAnggota($user) && $janjiBimbingan->tugas_akhir_id === $ta->id, 403);
        abort_unless($janjiBimbingan->status === 'selesai', 422, 'Logbook hanya dapat dibuat dari janji bimbingan yang selesai.');

        $janjiBimbingan->logbooks()->firstOrCreate([], [
            'tugas_akhir_id' => $ta->id,
            'tanggal' => $janjiBimbingan->tanggal_waktu->toDateString(),
            'bab_progress' => 'Lainnya',
            'bab_progresses' => ['Lainnya'],
            'deskripsi_kegiatan' => $janjiBimbingan->catatan_hasil,
            'status_verifikasi' => 'pending',
        ]);

        return redirect()->route('logbook.index')->with('success', 'Draf logbook dari hasil bimbingan telah dibuat untuk direview dosen pembimbing.');
    }

    public function updateReview(UpdateLogbookReviewRequest $request, Logbook $logbook): RedirectResponse
    {
        $user = $request->user() ?? Auth::user();
        if (! $user || ! $user->isDosen()) {
            abort(403, 'Akses ditolak: Hanya Dosen Pembimbing yang berwenang mereview logbook mahasiswa.');
        }

        $dosenProfile = $user->dosenProfile;
        if (! $dosenProfile || ! $dosenProfile->isPembimbingOf($logbook->tugasAkhir)) {
            abort(403, 'Akses ditolak: Anda bukan dosen pembimbing untuk tugas akhir mahasiswa ini.');
        }

        $validated = $request->validated();

        if ($request->hasFile('file_revisi_dosen')) {
            $path = $request->file('file_revisi_dosen')->store('uploads/revisi', 'public');
            $validated['file_revisi_dosen'] = $path;
        }

        $validated['verified_by_dosen_id'] = $dosenProfile->id;

        $logbook->update($validated);

        return redirect()->back()
            ->with('success', 'Catatan evaluasi & status verifikasi logbook berhasil disimpan.');
    }
}
