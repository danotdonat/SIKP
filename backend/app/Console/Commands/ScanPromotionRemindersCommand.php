<?php

namespace App\Console\Commands;

use App\Jobs\SendPromotionReminderJob;
use App\Models\JadwalKp;
use App\Models\NotifikasiLog;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ScanPromotionRemindersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sikp:scan-reminders {--force : Kirimkan notifikasi tanpa memeriksa duplikasi hari ini}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memindai jadwal jatuh tempo personel dan mengirim pengingat otomatis (H-90, H-60, H-30, H-14, H-7, H-1) ke WhatsApp via gateway (Fonnte/n8n)';

    /**
     * Jendela hari pengingat resmi sesuai PRD & ARCHITECTURE.md.
     */
    protected array $milestones = [90, 60, 30, 14, 7, 1];

    public function handle(): int
    {
        $this->info('Memulai pemindaian jadwal kenaikan pangkat personel SIKP...');

        $today = Carbon::today();
        $isForce = (bool) $this->option('force');

        // Pengamanan operasional: cegah mass notification tidak sengaja saat interaktif
        if ($isForce && $this->input->isInteractive()) {
            if (!$this->confirm('PERINGATAN: Flag --force akan mengirim notifikasi ke seluruh personel tanpa memeriksa batas milestone & deduplikasi hari ini. Lanjutkan?', false)) {
                $this->warn('Eksekusi pemindaian pengingat dibatalkan oleh pengguna.');
                return self::SUCCESS;
            }
        }

        $jadwalList = JadwalKp::with(['personel', 'pangkatTujuan'])
            ->whereNotNull('batas_pengajuan')
            ->get();

        if ($jadwalList->isEmpty()) {
            $this->warn('Tidak ada data jadwal kenaikan pangkat aktif untuk dipindai.');
            return self::SUCCESS;
        }

        $dispatchedCount = 0;

        foreach ($jadwalList as $jadwal) {
            $personel = $jadwal->personel;
            if (!$personel || $personel->status_dinas !== 'AKTIF') {
                continue;
            }

            $batasPengajuan = Carbon::parse($jadwal->batas_pengajuan)->startOfDay();
            $sisaHari = (int) $today->diffInDays($batasPengajuan, false);

            // Cek apakah sisa hari masuk dalam salah satu milestone resmi
            $matchedMilestone = null;
            if ($isForce) {
                $matchedMilestone = $sisaHari > 0 ? $sisaHari : 30;
            } elseif (in_array($sisaHari, $this->milestones, true)) {
                $matchedMilestone = $sisaHari;
            }

            if ($matchedMilestone === null) {
                continue;
            }

            $milestoneLabel = "H-{$matchedMilestone}";

            // Periksa pencegahan duplikasi pengiriman di hari yang sama
            if (!$isForce) {
                $alreadySentToday = NotifikasiLog::where('personel_id', $personel->id)
                    ->whereDate('created_at', $today)
                    ->where('pesan', 'like', "%{$milestoneLabel}%")
                    ->exists();

                if ($alreadySentToday) {
                    $this->line("Dilewati: Personel {$personel->nama_lengkap} sudah menerima notifikasi {$milestoneLabel} hari ini.");
                    continue;
                }
            }

            $tglBatasFormatted = $batasPengajuan->translatedFormat('d F Y');
            $pesan = "Halo Rekan {$personel->nama_lengkap}, pengingat administrasi SIKP Bagian SDM Polres: Pengajuan berkas kenaikan pangkat periode {$jadwal->periode_jatuh_tempo} tersisa {$matchedMilestone} hari lagi [{$milestoneLabel}] (Batas Pengajuan: {$tglBatasFormatted}). Silakan lengkapi berkas Anda di aplikasi SIKP via jaringan privat Tailscale.";

            // 1. Catat notifikasi In-App untuk ditampilkan di Portal Anggota
            NotifikasiLog::create([
                'personel_id' => $personel->id,
                'saluran' => 'IN_APP',
                'pesan' => $pesan,
                'status' => 'TERKIRIM',
                'is_read' => false,
                'sent_at' => now(),
            ]);

            // 2. Catat log WhatsApp berstatus PENDING lalu antrekan pengiriman via gateway (Fonnte/n8n).
            //    Log terpisah dari in-app agar halaman Log Notifikasi WA SDM menampilkan status kirim nyata.
            if (!empty($personel->no_wa)) {
                $waLog = NotifikasiLog::create([
                    'personel_id' => $personel->id,
                    'saluran' => 'WHATSAPP',
                    'no_wa' => $personel->no_wa,
                    'pesan' => $pesan,
                    'status' => 'PENDING',
                    'is_read' => true,
                ]);
                SendPromotionReminderJob::dispatch($personel, $pesan, $milestoneLabel, $waLog->id);
            }

            $this->info("Pengingat {$milestoneLabel} berhasil dijadwalkan untuk: {$personel->nama_lengkap} ({$personel->nrp})");
            $dispatchedCount++;
        }

        $this->info("Pemindaian selesai. Total pengingat yang dikirim/diantrekan: {$dispatchedCount}");
        return self::SUCCESS;
    }
}
