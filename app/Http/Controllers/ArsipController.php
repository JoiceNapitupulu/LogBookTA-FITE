<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreArsipRequest;
use App\Http\Requests\VerifyPerpustakaanClearRequest;
use App\Models\ArsipTugasAkhir;
use App\Models\TugasAkhir;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function show(ArsipTugasAkhir $arsip): View
    {
        $arsip->load(['uploadedBy', 'tugasAkhir.perpustakaanVerifiedBy']);

        return view('arsip.show', compact('arsip'));
    }

    public function download(ArsipTugasAkhir $arsip): StreamedResponse|RedirectResponse
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        if (! $arsip->file_dokumen || ! $disk->exists($arsip->file_dokumen)) {
            return redirect()->route('arsip.show', $arsip)
                ->with('error', 'Berkas PDF arsip tidak ditemukan di penyimpanan server.');
        }

        $filename = Str::slug($arsip->judul ?: 'arsip-ta') . '.pdf';

        return $disk->download($arsip->file_dokumen, $filename);
    }

    private function catalog(Request $request, bool $openUpload): View
    {
        $query = ArsipTugasAkhir::with(['uploadedBy', 'tugasAkhir']);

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
        $pendingPerpustakaanTugasAkhir = collect();

        if ($this->canUpload($request->user())) {
            $archiveableTugasAkhir = TugasAkhir::query()
                ->siapDiarsipkan()
                ->with(['mahasiswa.user', 'anggota.user', 'pembimbing1.user', 'pembimbing2.user'])
                ->orderBy('judul')
                ->get();

            $pendingPerpustakaanTugasAkhir = TugasAkhir::query()
                ->eligiblePerpustakaanClear()
                ->whereDoesntHave('arsip')
                ->where(function ($q): void {
                    $q->where('is_perpustakaan_clear', false)
                        ->orWhereNull('perpustakaan_clear_at');
                })
                ->with(['mahasiswa.user', 'anggota.user', 'pembimbing1.user', 'pembimbing2.user'])
                ->orderBy('judul')
                ->get();
        }

        return view('arsip.index', compact(
            'arsipList',
            'availableYears',
            'archiveableTugasAkhir',
            'pendingPerpustakaanTugasAkhir',
            'openUpload'
        ));
    }

    public function verifyPerpustakaanClear(
        VerifyPerpustakaanClearRequest $request,
        TugasAkhir $tugasAkhir
    ): RedirectResponse {
        $user = $request->user() ?? Auth::user();

        DB::transaction(function () use ($request, $tugasAkhir, $user): void {
            $locked = TugasAkhir::query()
                ->whereKey($tugasAkhir->id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->update([
                'is_perpustakaan_clear' => true,
                'perpustakaan_clear_at' => $locked->perpustakaan_clear_at ?? now(),
                'perpustakaan_verified_by_user_id' => $user->id,
                'catatan_perpustakaan' => $request->validated('catatan_perpustakaan') ?? $locked->catatan_perpustakaan,
            ]);
        });

        return redirect()->route('arsip.index')
            ->with('success', 'Status Clear & Final Perpustakaan berhasil dicatat. Tugas Akhir kini siap dipublikasikan ke Pustaka Arsip.');
    }

    public function store(StoreArsipRequest $request): RedirectResponse
    {
        $user = $request->user() ?? Auth::user();
        if (! $this->canUpload($user)) {
            abort(403, 'Akses ditolak: Hanya Teaching Assistant yang berwenang mengunggah arsip tugas akhir.');
        }

        $validated = $request->validated();
        $validated['kata_kunci'] = trim((string) ($validated['kata_kunci'] ?? ''));

        DB::transaction(function () use ($request, $validated, $user): void {
            $ta = TugasAkhir::query()
                ->whereKey($validated['tugas_akhir_id'])
                ->lockForUpdate()
                ->first();

            if (! $ta || ! $ta->isPerpustakaanClear()) {
                throw ValidationException::withMessages([
                    'tugas_akhir_id' => 'Tugas Akhir belum dinyatakan Clear & Final oleh Perpustakaan.',
                ]);
            }

            if (ArsipTugasAkhir::query()->where('tugas_akhir_id', $ta->id)->exists()) {
                throw ValidationException::withMessages([
                    'tugas_akhir_id' => 'Tugas Akhir ini sudah pernah diarsipkan ke Pustaka TA Terdahulu.',
                ]);
            }

            if ($request->hasFile('file_dokumen')) {
                $path = $request->file('file_dokumen')->store('uploads/arsip', 'public');
                $validated['file_dokumen'] = $path;
            }

            $validated['uploaded_by_user_id'] = $user->id;
            $validated['perpustakaan_clear_at'] = $ta->perpustakaan_clear_at;

            ArsipTugasAkhir::create($validated);
        });

        return redirect()->route('arsip.index')
            ->with('success', 'Naskah Tugas Akhir alumni berhasil diarsipkan ke Repositori Digital FITE.');
    }

    private function canUpload($user): bool
    {
        return (bool) ($user && $user->isTA());
    }
}
