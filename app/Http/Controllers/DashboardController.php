<?php

namespace App\Http\Controllers;

use App\Models\AnggotaTugasAkhir;
use App\Models\ArsipTugasAkhir;
use App\Models\BatchTa;
use App\Models\DosenProfile;
use App\Models\JanjiBimbingan;
use App\Models\Logbook;
use App\Models\MahasiswaProfile;
use App\Models\ProposalTa;
use App\Models\TugasAkhir;
use App\Models\UjianTa;
use App\Models\User;
use App\Services\PreTaStageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, PreTaStageService $preTaStageService): View|RedirectResponse
    {
        $user = Auth::user();

        $data = array_merge(
            ['user' => $user],
            $this->buildMahasiswaContext($user, $request, $preTaStageService),
            $this->buildDosenContext($user),
            $this->buildAcademicOverviewMetrics(),
            $this->buildBaakContext($user),
            $this->buildTaContext($user),
        );

        return view('dashboard.index', $data);
    }

    private function buildMahasiswaContext(User $user, Request $request, PreTaStageService $preTaStageService): array
    {
        $mahasiswaProfile = null;
        $tugasAkhir = null;
        $logbooks = collect();
        $janjiBimbingan = collect();
        $ujianTa = null;
        $taSteps = [];
        $formalStages = [];
        $activeWorkspaceTab = in_array($request->query('tab'), ['kelola', 'progres'], true)
            ? $request->query('tab')
            : 'kelola';
        $batchTaTerbuka = collect();
        $batchTaDiikuti = collect();

        if ($user->isMahasiswa()) {
            $mahasiswaProfile = $user->mahasiswaProfile;
            $tugasAkhir = $user->tugasAkhir();

            if ($user->isMahasiswaTa() && $mahasiswaProfile) {
                $batchTaTerbuka = BatchTa::buka()
                    ->where(function ($query) use ($mahasiswaProfile): void {
                        $query->where('prodi', $mahasiswaProfile->prodi)
                            ->orWhereNull('prodi');
                    })
                    ->whereDoesntHave('enrollments', fn ($query) => $query->where('mahasiswa_id', $mahasiswaProfile->id))
                    ->terbaru()
                    ->get();

                $batchTaDiikuti = BatchTa::where(function ($query) use ($mahasiswaProfile): void {
                    $query->where('prodi', $mahasiswaProfile->prodi)
                        ->orWhereNull('prodi');
                })
                    ->whereHas(
                        'enrollments',
                        fn ($query) => $query->where('mahasiswa_id', $mahasiswaProfile->id)
                    )
                    ->terbaru()
                    ->get();
            }

            if ($tugasAkhir) {
                $tugasAkhir->loadMissing([
                    'pembimbing1.user',
                    'pembimbing2.user',
                    'anggota.user',
                    'batchTa',
                    'logbooks' => fn ($q) => $q->with('verifiedBy.user')->latest('tanggal'),
                    'janjiBimbingan' => fn ($q) => $q->with('dosen.user')->latest('tanggal_waktu'),
                    'ujianTa' => fn ($q) => $q->with(['verifiedByTa', 'penguji1.user', 'penguji2.user'])->latest(),
                ]);

                $logbooks = $tugasAkhir->logbooks;
                $janjiBimbingan = $tugasAkhir->janjiBimbingan;
                $ujianTa = $tugasAkhir->ujianTa->first();
                $taSteps = $this->buildOfficialTaSteps($tugasAkhir, $logbooks);
                $formalStages = $preTaStageService->buildStages($tugasAkhir);
            }
        }

        return compact(
            'mahasiswaProfile',
            'tugasAkhir',
            'batchTaTerbuka',
            'batchTaDiikuti',
            'logbooks',
            'janjiBimbingan',
            'ujianTa',
            'taSteps',
            'formalStages',
            'activeWorkspaceTab',
        );
    }

    private function buildDosenContext(User $user): array
    {
        $dosenProfile = null;
        $mahasiswaBimbingan = collect();
        $pendingReviewsCount = 0;
        $upcomingMeetingsCount = 0;

        if ($user->isDosen()) {
            $dosenProfile = $user->dosenProfile ?? DosenProfile::where('user_id', $user->id)->first();

            if ($dosenProfile) {
                $mahasiswaBimbingan = $dosenProfile->tugasAkhirBimbingan()
                    ->with([
                        'mahasiswa.user',
                        'anggota.user',
                        'logbooks' => fn ($q) => $q->latest('tanggal')->limit(1),
                        'pembimbing1.user',
                        'pembimbing2.user',
                    ])
                    ->get();

                $tugasAkhirIds = $mahasiswaBimbingan->pluck('id');

                $pendingReviewsCount = Logbook::whereIn('tugas_akhir_id', $tugasAkhirIds)
                    ->where('status_verifikasi', 'pending')
                    ->count();

                $upcomingMeetingsCount = JanjiBimbingan::where('dosen_id', $dosenProfile->id)
                    ->where('tanggal_waktu', '>=', now())
                    ->where('status', 'disetujui')
                    ->count();
            }
        }

        return compact(
            'dosenProfile',
            'mahasiswaBimbingan',
            'pendingReviewsCount',
            'upcomingMeetingsCount',
        );
    }

    private function buildBaakContext(User $user): array
    {
        $baakPerluRuangCount = 0;
        $baakMendatangCount = 0;
        $baakTotalTerjadwalCount = 0;
        $baakUpcomingExams = collect();
        $baakActionQueue = collect();

        if ($user->isBaak()) {
            $baakBaseQuery = UjianTa::query()
                ->where('status_persetujuan_pembimbing', 'diizinkan')
                ->whereNotNull('dosen_penguji_1_id')
                ->whereNotNull('dosen_penguji_2_id');

            $baakPerluRuangCount = (clone $baakBaseQuery)
                ->where(fn ($q) => $q->whereNull('tanggal_ujian')->orWhereNull('ruangan'))
                ->count();

            $baakMendatangCount = (clone $baakBaseQuery)
                ->whereDate('tanggal_ujian', '>=', now()->toDateString())
                ->whereNotNull('ruangan')
                ->where('status_ujian', 'terjadwal')
                ->count();

            $baakTotalTerjadwalCount = (clone $baakBaseQuery)
                ->whereNotNull('tanggal_ujian')
                ->whereNotNull('ruangan')
                ->count();

            $baakUpcomingExams = (clone $baakBaseQuery)
                ->with([
                    'tugasAkhir.mahasiswa.user',
                    'tugasAkhir.anggota.user',
                    'penguji1.user',
                    'penguji2.user',
                ])
                ->whereDate('tanggal_ujian', '>=', now()->toDateString())
                ->orderBy('tanggal_ujian')
                ->orderBy('jam_mulai')
                ->limit(6)
                ->get();

            $baakActionQueue = (clone $baakBaseQuery)
                ->with([
                    'tugasAkhir.mahasiswa.user',
                    'tugasAkhir.anggota.user',
                ])
                ->where(fn ($q) => $q->whereNull('tanggal_ujian')->orWhereNull('ruangan'))
                ->orderBy('tanggal_ujian')
                ->limit(6)
                ->get();
        }

        return compact(
            'baakPerluRuangCount',
            'baakMendatangCount',
            'baakTotalTerjadwalCount',
            'baakUpcomingExams',
            'baakActionQueue',
        );
    }

    private function buildTaContext(User $user): array
    {
        $taPendingClearCount = 0;
        $taSiapArsipCount = 0;
        $taPendingClearList = collect();

        if ($user->isTA()) {
            $pendingClearQuery = TugasAkhir::query()
                ->eligiblePerpustakaanClear()
                ->whereDoesntHave('arsip')
                ->where(function ($q): void {
                    $q->where('is_perpustakaan_clear', false)
                        ->orWhereNull('perpustakaan_clear_at');
                });

            $taPendingClearCount = (clone $pendingClearQuery)->count();
            $taSiapArsipCount = TugasAkhir::query()->siapDiarsipkan()->count();
            $taPendingClearList = (clone $pendingClearQuery)
                ->with(['mahasiswa.user', 'anggota.user'])
                ->orderBy('judul')
                ->limit(5)
                ->get();
        }

        return compact(
            'taPendingClearCount',
            'taSiapArsipCount',
            'taPendingClearList',
        );
    }

    private function buildAcademicOverviewMetrics(): array
    {
        $totalTaAktif = TugasAkhir::aktif()->count();
        $totalMhsSiapSidang = TugasAkhir::whereIn('status', ['seminar_ta', 'sidang_akhir'])->count();
        $totalArsipCount = ArsipTugasAkhir::count();
        $pendingUjianCount = UjianTa::menungguVerifikasi()->count();
        $unassignedExamsCount = UjianTa::siapJadwal()->count();
        $unscheduledBaakCount = UjianTa::menungguFasilitas()->count();

        $activeTaIds = TugasAkhir::aktif()->pluck('id');
        $activeTaMhsIds = TugasAkhir::aktif()->pluck('mahasiswa_id')
            ->merge(AnggotaTugasAkhir::whereIn('tugas_akhir_id', $activeTaIds)->pluck('mahasiswa_id'))
            ->filter()
            ->unique()
            ->values();

        $pendingProposalQuery = ProposalTa::whereIn('status', [
            ProposalTa::STATUS_DIAJUKAN,
            ProposalTa::STATUS_TAHAP1_DIREVIEW,
        ]);
        $pendingProposalIds = (clone $pendingProposalQuery)->pluck('id');
        $pendingProposalMhsIds = (clone $pendingProposalQuery)->pluck('mahasiswa_id')
            ->merge(
                DB::table('anggota_proposal_ta')
                    ->whereIn('proposal_ta_id', $pendingProposalIds)
                    ->pluck('mahasiswa_id')
            )
            ->filter()
            ->unique()
            ->values();

        $belumEntryCount = MahasiswaProfile::where('is_ta', true)
            ->whereNotIn('id', $activeTaMhsIds)
            ->whereNotIn('id', $pendingProposalMhsIds)
            ->count();
        $menungguReviewProposalCount = $pendingProposalIds->count();

        return compact(
            'totalTaAktif',
            'totalMhsSiapSidang',
            'totalArsipCount',
            'pendingUjianCount',
            'unassignedExamsCount',
            'unscheduledBaakCount',
            'belumEntryCount',
            'menungguReviewProposalCount',
        );
    }

    /**
     * Menyusun 10 tahapan resmi progres Tugas Akhir mahasiswa
     * Urutan wajib:
     * 1. Proposal
     * 2. Bab 1
     * 3. Bab 2
     * 4. Bab 3
     * 5. Seminar TA 1
     * 6. Bab 5
     * 7. Bab 6
     * 8. Seminar Hasil
     * 9. Bab 7
     * 10. Sidang akhir
     */
    private function buildOfficialTaSteps(TugasAkhir $tugasAkhir, $logbooks): array
    {
        $ujianList = $tugasAkhir->ujianTa ?? collect();
        $memberIds = $tugasAkhir->anggota->pluck('id')->push($tugasAkhir->mahasiswa_id)->filter()->unique();

        // 1. Status Proposal
        // Selesai jika proposal kelompok diterima/lolos, dospem sudah ditugaskan, atau status TA sudah melewati proposal
        $hasLolosProposal = ProposalTa::whereIn('mahasiswa_id', $memberIds)
            ->whereIn('status', [ProposalTa::STATUS_DITERIMA, 'lolos'])
            ->exists();

        $hasSubmittedProposal = ProposalTa::whereIn('mahasiswa_id', $memberIds)
            ->whereIn('status', ['diajukan', 'tahap1_direview'])
            ->exists();

        $isProposalApproved = $hasLolosProposal 
            || !empty($tugasAkhir->dosen_pembimbing_1_id)
            || in_array($tugasAkhir->status, ['pengerjaan', 'sempro', 'seminar_ta', 'seminar_ta_1', 'seminar_hasil', 'sidang_akhir', 'selesai']);

        if ($isProposalApproved) {
            $proposalStatus = 'approved';
            $proposalLabel = 'Disetujui';
        } elseif ($hasSubmittedProposal || $tugasAkhir->status === 'proposal') {
            $proposalStatus = 'pending';
            $proposalLabel = 'Menunggu';
        } else {
            $proposalStatus = 'empty';
            $proposalLabel = 'Belum';
        }

        // Helper untuk menghitung status bab logbook
        $getBabStatus = function (string $babName) use ($logbooks): array {
            $normalizedTarget = strtoupper(trim($babName));
            $matchedLogs = $logbooks->filter(function ($log) use ($normalizedTarget) {
                $babs = [];
                if (!empty($log->bab_progresses)) {
                    $babs = is_array($log->bab_progresses)
                        ? $log->bab_progresses
                        : (json_decode($log->bab_progresses, true) ?: []);
                }
                if (!empty($log->bab_progress) && !in_array($log->bab_progress, $babs)) {
                    $babs[] = $log->bab_progress;
                }

                $upperBabs = array_map(function ($item) {
                    $clean = strtoupper(trim((string) $item));
                    if (preg_match('/^(?:BAB\s*)?([1-7])$/', $clean, $m)) {
                        return 'BAB ' . $m[1];
                    }
                    return $clean;
                }, $babs);

                if (in_array($normalizedTarget, $upperBabs)) {
                    return true;
                }

                if ($normalizedTarget === 'BAB 5' && in_array('PENGUJIAN', $upperBabs)) {
                    return true;
                }

                return false;
            });

            if ($matchedLogs->where('status_verifikasi', 'disetujui')->isNotEmpty()) {
                return ['approved', 'Disetujui'];
            }
            if ($matchedLogs->where('status_verifikasi', 'revisi')->isNotEmpty()) {
                return ['revision', 'Revisi'];
            }
            if ($matchedLogs->where('status_verifikasi', 'pending')->isNotEmpty()) {
                return ['pending', 'Menunggu'];
            }

            return ['empty', 'Belum'];
        };

        // Helper untuk menghitung status Ujian/Seminar
        $getExamStatus = function (string $jenisUjian, array $bypassTaStatuses = []) use ($ujianList, $tugasAkhir): array {
            $exams = $ujianList->where('jenis_ujian', $jenisUjian);

            // Cek jika status tugas akhir sudah melampaui tahapan ini
            $isBypassed = !empty($bypassTaStatuses) && in_array($tugasAkhir->status, $bypassTaStatuses);

            if ($exams->isEmpty()) {
                if ($isBypassed) {
                    return ['approved', 'Disetujui'];
                }
                return ['empty', 'Belum'];
            }

            $latestExam = $exams->sortByDesc('id')->first();

            // Readiness requires both Koordinator document verification and supervisor approval.
            if (
                $latestExam->isReadyForScheduling()
                && ! in_array($latestExam->status_ujian, ['revisi', 'tidak_lulus'], true)
            ) {
                return ['approved', 'Disetujui'];
            }

            // Revisions and failed outcomes stay unresolved instead of advancing the step.
            $isRevision = $latestExam->status_dokumen === 'berkas_kurang'
                || $latestExam->status_persetujuan_pembimbing === 'tidak_diizinkan'
                || $latestExam->status_ujian === 'revisi';

            if ($isRevision) {
                return ['revision', 'Revisi'];
            }

            if ($latestExam->status_ujian === 'tidak_lulus') {
                return ['revision', 'Tidak Lulus'];
            }

            // 3. Menunggu jika status dokumen menunggu verifikasi atau status ujian diajukan
            $isPending = $latestExam->status_dokumen === 'menunggu_verifikasi'
                || in_array($latestExam->status_ujian, ['diajukan', 'terjadwal'], true)
                || $latestExam->status_persetujuan_pembimbing === 'menunggu_verifikasi';

            if ($isPending) {
                return ['pending', 'Menunggu'];
            }

            return ['empty', 'Belum'];
        };

        [$bab1Status, $bab1Label] = $getBabStatus('BAB 1');
        [$bab2Status, $bab2Label] = $getBabStatus('BAB 2');
        [$bab3Status, $bab3Label] = $getBabStatus('BAB 3');
        [$sem1Status, $sem1Label] = $getExamStatus('seminar_ta_1', ['seminar_hasil', 'sidang_akhir', 'selesai']);
        [$bab5Status, $bab5Label] = $getBabStatus('BAB 5');
        [$bab6Status, $bab6Label] = $getBabStatus('BAB 6');
        [$semHasilStatus, $semHasilLabel] = $getExamStatus('seminar_hasil', ['sidang_akhir', 'selesai']);
        [$bab7Status, $bab7Label] = $getBabStatus('BAB 7');
        [$sidangStatus, $sidangLabel] = $getExamStatus('seminar_skripsi', ['selesai']);

        return [
            [
                'order' => 1,
                'name' => 'Proposal',
                'type' => 'proposal',
                'url' => route('topik.index'),
                'status' => $proposalStatus,
                'label' => $proposalLabel,
            ],
            [
                'order' => 2,
                'name' => 'Bab 1',
                'type' => 'bab',
                'bab' => 'BAB 1',
                'url' => route('logbook.index', ['bab' => 'BAB 1']),
                'status' => $bab1Status,
                'label' => $bab1Label,
            ],
            [
                'order' => 3,
                'name' => 'Bab 2',
                'type' => 'bab',
                'bab' => 'BAB 2',
                'url' => route('logbook.index', ['bab' => 'BAB 2']),
                'status' => $bab2Status,
                'label' => $bab2Label,
            ],
            [
                'order' => 4,
                'name' => 'Bab 3',
                'type' => 'bab',
                'bab' => 'BAB 3',
                'url' => route('logbook.index', ['bab' => 'BAB 3']),
                'status' => $bab3Status,
                'label' => $bab3Label,
            ],
            [
                'order' => 5,
                'name' => 'Seminar TA 1',
                'type' => 'seminar',
                'jenis_ujian' => 'seminar_ta_1',
                'url' => route('ujian.index'),
                'status' => $sem1Status,
                'label' => $sem1Label,
            ],
            [
                'order' => 6,
                'name' => 'Bab 5',
                'type' => 'bab',
                'bab' => 'BAB 5',
                'url' => route('logbook.index', ['bab' => 'BAB 5']),
                'status' => $bab5Status,
                'label' => $bab5Label,
            ],
            [
                'order' => 7,
                'name' => 'Bab 6',
                'type' => 'bab',
                'bab' => 'BAB 6',
                'url' => route('logbook.index', ['bab' => 'BAB 6']),
                'status' => $bab6Status,
                'label' => $bab6Label,
            ],
            [
                'order' => 8,
                'name' => 'Seminar Hasil',
                'type' => 'seminar',
                'jenis_ujian' => 'seminar_hasil',
                'url' => route('ujian.index'),
                'status' => $semHasilStatus,
                'label' => $semHasilLabel,
            ],
            [
                'order' => 9,
                'name' => 'Bab 7',
                'type' => 'bab',
                'bab' => 'BAB 7',
                'url' => route('logbook.index', ['bab' => 'BAB 7']),
                'status' => $bab7Status,
                'label' => $bab7Label,
            ],
            [
                'order' => 10,
                'name' => 'Sidang akhir',
                'type' => 'seminar',
                'jenis_ujian' => 'seminar_skripsi',
                'url' => route('ujian.index'),
                'status' => $sidangStatus,
                'label' => $sidangLabel,
            ],
        ];
    }
}
