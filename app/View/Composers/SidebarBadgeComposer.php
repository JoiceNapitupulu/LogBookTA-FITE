<?php

namespace App\View\Composers;

use App\Models\JanjiBimbingan;
use App\Models\Logbook;
use App\Models\PembimbingInvitation;
use App\Models\ProposalTa;
use App\Models\TugasAkhir;
use App\Models\TugasAkhirChangeRequest;
use App\Models\UjianTa;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SidebarBadgeComposer
{
    public function compose(View $view): void
    {
        $badges = [
            'batch' => 0,
            'logbook' => 0,
            'bimbingan' => 0,
            'ujian' => 0,
            'arsip' => 0,
            'perubahan' => 0,
        ];

        $user = Auth::user();
        if (! $user) {
            $view->with('sidebarBadges', $badges);

            return;
        }

        if ($user->isDosen() && $user->dosenProfile) {
            $dosenId = (int) $user->dosenProfile->id;

            $badges['logbook'] = Logbook::query()
                ->where('status_verifikasi', 'pending')
                ->whereHas('tugasAkhir', function ($q) use ($dosenId): void {
                    $q->aktif()->where(function ($sub) use ($dosenId): void {
                        $sub->where('dosen_pembimbing_1_id', $dosenId)
                            ->orWhere('dosen_pembimbing_2_id', $dosenId);
                    });
                })
                ->count();

            $badges['bimbingan'] = JanjiBimbingan::query()
                ->where('dosen_id', $dosenId)
                ->where('status', 'menunggu_persetujuan')
                ->count();

            $badges['ujian'] = UjianTa::query()
                ->where(function ($outer) use ($dosenId): void {
                    $outer->where(function ($approval) use ($dosenId): void {
                        $approval->where('status_persetujuan_pembimbing', 'menunggu_verifikasi')
                            ->where('is_hasil_terkunci', false)
                            ->whereNotIn('status_ujian', ['terjadwal', 'lulus', 'tidak_lulus', 'revisi'])
                            ->where(function ($sup) use ($dosenId): void {
                                $sup->where(function ($p1) use ($dosenId): void {
                                    $p1->where(function ($s) {
                                        $s->whereNull('persetujuan_pembimbing_1')
                                            ->orWhere('persetujuan_pembimbing_1', 'menunggu_verifikasi');
                                    })->whereHas('tugasAkhir', fn ($q) => $q->where('dosen_pembimbing_1_id', $dosenId));
                                })->orWhere(function ($p2) use ($dosenId): void {
                                    $p2->where(function ($s) {
                                        $s->whereNull('persetujuan_pembimbing_2')
                                            ->orWhere('persetujuan_pembimbing_2', 'menunggu_verifikasi');
                                    })->whereHas('tugasAkhir', fn ($q) => $q->where('dosen_pembimbing_2_id', $dosenId));
                                });
                            });
                    })->orWhere(function ($rev) use ($dosenId): void {
                        $rev->where('is_hasil_terkunci', false)
                            ->whereIn('status_revisi', ['menunggu_revisi', 'menunggu_verifikasi_revisi'])
                            ->where(function ($file): void {
                                $file->whereNotNull('file_revisi_mahasiswa')
                                    ->orWhereNotNull('link_revisi_mahasiswa');
                            })
                            ->where(function ($party) use ($dosenId): void {
                                $party->where(function ($p1) use ($dosenId): void {
                                    $p1->where('dosen_penguji_1_id', $dosenId)
                                        ->where('acc_revisi_penguji_1', 'menunggu');
                                })->orWhere(function ($p2) use ($dosenId): void {
                                    $p2->where('dosen_penguji_2_id', $dosenId)
                                        ->where('acc_revisi_penguji_2', 'menunggu');
                                })->orWhere(function ($pb) use ($dosenId): void {
                                    $pb->where('acc_revisi_pembimbing', 'menunggu')
                                        ->whereHas('tugasAkhir', function ($q) use ($dosenId): void {
                                            $q->where('dosen_pembimbing_1_id', $dosenId)
                                                ->orWhere('dosen_pembimbing_2_id', $dosenId);
                                        });
                                });
                            });
                    });
                })
                ->count();

            $pendingInvitations = PembimbingInvitation::query()
                ->where('invited_dosen_id', $dosenId)
                ->where('status', 'menunggu')
                ->count();

            $pendingProposals = ProposalTa::query()
                ->whereIn('status', [ProposalTa::STATUS_DIAJUKAN, ProposalTa::STATUS_TAHAP1_DIREVIEW])
                ->where(function ($q) use ($dosenId): void {
                    $q->whereHas('kandidatDosen', fn ($k) => $k->where('dosen_id', $dosenId))
                        ->orWhereHas('topik', function ($t) use ($dosenId): void {
                            $t->where('dosen_id', $dosenId)
                                ->orWhereHas('dosens', fn ($d) => $d->where('dosen_profiles.id', $dosenId));
                        });
                })
                ->count();

            $koordinatorProdi = $user->dosenProfile?->prodi;
            $pendingChanges = $user->isKoordinator()
                ? TugasAkhirChangeRequest::query()
                    ->whereIn('status', ['menunggu', 'menunggu_persetujuan'])
                    ->when($koordinatorProdi, fn ($q) => $q->whereHas('tugasAkhir', fn ($tq) => $tq->where('prodi', $koordinatorProdi)))
                    ->count()
                : 0;

            $badges['batch'] = $pendingInvitations + $pendingProposals + $pendingChanges;
            $badges['perubahan'] = $pendingChanges;
        } elseif ($user->isBaak()) {
            $badges['ujian'] = UjianTa::query()
                ->where('status_persetujuan_pembimbing', 'diizinkan')
                ->whereNotNull('dosen_penguji_1_id')
                ->whereNotNull('dosen_penguji_2_id')
                ->where(function ($q): void {
                    $q->whereNull('tanggal_ujian')
                        ->orWhereNull('ruangan');
                })
                ->count();
        } elseif ($user->isTA()) {
            $badges['arsip'] = TugasAkhir::query()
                ->eligiblePerpustakaanClear()
                ->whereDoesntHave('arsip')
                ->where(function ($q): void {
                    $q->where('is_perpustakaan_clear', false)
                        ->orWhereNull('perpustakaan_clear_at');
                })
                ->count();
        }

        $view->with('sidebarBadges', $badges);
    }
}
