<?php

namespace App\Console\Commands;

use App\Models\JanjiBimbingan;
use App\Models\Logbook;
use App\Models\ProposalTa;
use App\Models\TugasAkhir;
use App\Notifications\AcademicStatusNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendAcademicSlaReminders extends Command
{
    protected $signature = 'academic:send-sla-reminders';
    protected $description = 'Kirim pengingat aktivitas logbook dan respons pengajuan akademik yang melewati SLA.';

    public function handle(): int
    {
        $cutoff14 = now()->subDays(14);
        TugasAkhir::aktif()->with(['mahasiswa.user', 'anggota.user'])->get()->each(function (TugasAkhir $ta) use ($cutoff14): void {
            $lastActivity = Logbook::where('tugas_akhir_id', $ta->id)->max('tanggal');
            if ($lastActivity && ! now()->parse($lastActivity)->lt($cutoff14)) return;
            $recipients = $ta->anggota->pluck('user')->push($ta->mahasiswa?->user)->filter()->unique('id');
            foreach ($recipients as $recipient) {
                $key = 'sla-logbook-'.$ta->id.'-'.$recipient->id.'-'.now()->toDateString();
                if (Cache::add($key, true, now()->endOfDay())) {
                    $recipient->notify(new AcademicStatusNotification('Pengingat aktivitas logbook', 'Belum ada aktivitas logbook selama lebih dari 14 hari.', route('logbook.index')));
                }
            }
        });

        ProposalTa::with(['topik.dosen.user', 'anggota.user', 'mahasiswa.user'])
            ->where('status', 'diajukan')->where('created_at', '<=', now()->subDays(7))->get()
            ->each(function (ProposalTa $proposal): void {
                $dosen = $proposal->topik?->dosens()->with('user')->get() ?? collect([$proposal->topik?->dosen])->filter();
                $this->notifyOnce($dosen->pluck('user')->filter(), 'sla-proposal-'.$proposal->id, 'Proposal menunggu respons', 'Proposal Topik belum direspons selama lebih dari 7 hari.', route('topik.index'));
            });

        JanjiBimbingan::with(['dosen.user', 'tugasAkhir.mahasiswa.user', 'tugasAkhir.anggota.user'])
            ->whereIn('status', ['diajukan', 'menunggu'])->where('created_at', '<=', now()->subDays(7))->get()
            ->each(function (JanjiBimbingan $janji): void {
                $this->notifyOnce(collect([$janji->dosen?->user])->filter(), 'sla-janji-'.$janji->id, 'Janji bimbingan menunggu respons', 'Janji bimbingan belum direspons selama lebih dari 7 hari.', route('bimbingan.index'));
            });

        return self::SUCCESS;
    }

    private function notifyOnce($recipients, string $key, string $title, string $message, string $url): void
    {
        foreach ($recipients as $recipient) {
            $dailyKey = $key.'-'.$recipient->id.'-'.now()->toDateString();
            if (Cache::add($dailyKey, true, now()->endOfDay())) {
                $recipient->notify(new AcademicStatusNotification($title, $message, $url));
            }
        }
    }
}
