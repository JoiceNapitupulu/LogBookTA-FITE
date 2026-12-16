<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreArsipRequest;
use App\Models\ArsipTugasAkhir;
use App\Models\TugasAkhir;
use App\Models\UjianTa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ArsipController extends Controller
{
    public function index(Request $request): View
    {
        return $this->catalog($request, false);
    }

    public function create(Request $request): View
    {
        abort_unless($this->canUpload($request->user()), 403);

        return $this->catalog($request, true);
    }

    private function catalog(Request $request, bool $openUpload): View
    {
        $query = ArsipTugasAkhir::with('uploadedBy');

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('judul', 'like', "%{$q}%")
                    ->orWhere('penulis', 'like', "%{$q}%")
                    ->orWhere('nim', 'like', "%{$q}%")
                    ->orWhere('nama_dospem_1', 'like', "%{$q}%")
                    ->orWhere('kata_kunci', 'like', "%{$q}%");
            });
        }

        if ($request->filled('prodi') && $request->prodi !== 'all') {
            $query->where('prodi', $request->prodi);
        }

        if ($request->filled('tahun') && $request->tahun !== 'all') {
            $query->where('tahun_lulus', $request->tahun);
        }

        $arsipList = $query->latest('tahun_lulus')->paginate(12)->withQueryString();

        $availableYears = ArsipTugasAkhir::select('tahun_lulus')
            ->distinct()
            ->orderByDesc('tahun_lulus')
            ->pluck('tahun_lulus');

        $archiveableTugasAkhir = collect();
        if ($this->canUpload($request->user())) {
            $archiveableTugasAkhir = TugasAkhir::query()
                ->where('status', 'lulus_final')
                ->whereHas('ujianTa', fn ($q) => $q
                    ->where('jenis_ujian', UjianTa::JENIS_UJIAN_SIDANG_AKHIR)
                    ->where('status_ujian', 'lulus')
                    ->whereIn('status_revisi', ['revisi_disetujui', 'tidak_ada']))
                ->with(['mahasiswa.user', 'pembimbing1.user', 'pembimbing2.user'])
                ->orderBy('judul')
                ->get();
        }

        return view('arsip.index', compact('arsipList', 'availableYears', 'archiveableTugasAkhir', 'openUpload'));
    }

    public function store(StoreArsipRequest $request): RedirectResponse
    {
        $user = $request->user() ?? Auth::user();
        if (! $this->canUpload($user)) {
            abort(403, 'Akses ditolak: Hanya Teaching Assistant atau Koordinator TA yang berwenang mengunggah arsip tugas akhir.');
        }

        $validated = $request->validated();

        if ($request->hasFile('file_dokumen')) {
            $path = $request->file('file_dokumen')->store('uploads/arsip', 'public');
            $validated['file_dokumen'] = $path;
        }

        $validated['uploaded_by_user_id'] = $user->id;

        ArsipTugasAkhir::create($validated);

        return redirect()->route('arsip.index')
            ->with('success', 'Naskah Tugas Akhir alumni berhasil diarsipkan ke Repositori Digital FITE.');
    }

    private function canUpload($user): bool
    {
        return $user && ($user->isTA() || $user->isKoordinator());
    }
}
