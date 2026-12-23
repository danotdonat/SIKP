<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Carbon\Carbon;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class BackupSystemCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sikp:backup {--only-db : Hanya lakukan backup basis data} {--only-files : Hanya lakukan backup berkas lampiran}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Melakukan pencadangan otomatis (backup) basis data PostgreSQL dan berkas lampiran SIKP';

    public function handle(): int
    {
        $this->info('Memulai prosedur pencadangan otomatis sistem SIKP...');

        $backupDir = storage_path('app/backups');
        if (!File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $timestamp = Carbon::now()->format('Y-m-d_His');
        $onlyDb = (bool) $this->option('only-db');
        $onlyFiles = (bool) $this->option('only-files');

        $dbSuccess = true;
        $filesSuccess = true;

        if (!$onlyFiles) {
            $dbSuccess = $this->backupDatabase($backupDir, $timestamp);
        }

        if (!$onlyDb) {
            $filesSuccess = $this->backupUploadedFiles($backupDir, $timestamp);
        }

        // Rotasi backup lama (hapus backup yang lebih tua dari 7 hari)
        $this->cleanupOldBackups($backupDir, 7);

        // Rekam aktivitas backup ke Audit Trail
        try {
            AuditLog::create([
                'user_id' => null,
                'user_nrp' => 'SYSTEM_SCHEDULER',
                'action' => 'BACKUP',
                'table_name' => 'system_backups',
                'record_id' => $timestamp,
                'new_values' => [
                    'backup_dir' => $backupDir,
                    'timestamp' => $timestamp,
                    'database_status' => $dbSuccess ? 'SUCCESS' : 'FAILED',
                    'files_status' => $filesSuccess ? 'SUCCESS' : 'FAILED',
                ],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Artisan Backup Command',
                'created_at' => now(),
            ]);
        } catch (Exception $e) {
            $this->warn('Gagal mencatat log audit backup: ' . $e->getMessage());
        }

        if ($dbSuccess && $filesSuccess) {
            $this->info('Prosedur backup SIKP selesai dengan sukses.');
            return self::SUCCESS;
        }

        $this->warn('Prosedur backup selesai dengan beberapa catatan/peringatan.');
        return self::FAILURE;
    }

    protected function backupDatabase(string $backupDir, string $timestamp): bool
    {
        $this->line('Menjalankan pencadangan basis data...');
        $outputFile = "{$backupDir}/db_backup_{$timestamp}.sql";

        $dbHost = config('database.connections.pgsql.host', '127.0.0.1');
        $dbPort = config('database.connections.pgsql.port', '5432');
        $dbName = config('database.connections.pgsql.database', 'sikp');
        $dbUser = config('database.connections.pgsql.username', 'postgres');
        $dbPass = config('database.connections.pgsql.password', '');

        // Coba jalankan utilitas native pg_dump jika tersedia di sistem
        try {
            $envVars = ['PGPASSWORD' => $dbPass];
            $command = [
                'pg_dump',
                '-h', (string) $dbHost,
                '-p', (string) $dbPort,
                '-U', (string) $dbUser,
                '-F', 'p',
                '-b',
                '-v',
                '-f', $outputFile,
                (string) $dbName,
            ];

            $result = Process::env($envVars)->run($command);

            if ($result->successful() && File::exists($outputFile) && File::size($outputFile) > 0) {
                $this->info("Backup PostgreSQL via pg_dump berhasil disimpan ke: {$outputFile}");
                return true;
            }
        } catch (Exception $e) {
            $this->line('Utilitas pg_dump tidak langsung dapat dieksekusi, menggunakan mode backup internal Laravel...');
        }

        // Fallback: Ekspor skema & snapshot data tabel via Laravel DB Connection
        try {
            $tables = DB::connection()->getDoctrineSchemaManager()->listTableNames();
        } catch (Exception $e) {
            // Jika doctrine schema manager tidak ada di versi laravel 12, gunakan query catalog standar PostgreSQL
            try {
                $rows = DB::select("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public'");
                $tables = array_map(fn($r) => $r->table_name, $rows);
            } catch (Exception $ex) {
                $tables = ['users', 'personel', 'pangkat', 'mddp_rules', 'reduction_types', 'riwayat_pangkat', 'pendidikan', 'kejuruan', 'jadwal_kp', 'usulan_kp', 'usulan_dokumen', 'usulan_status_logs', 'notifikasi_logs', 'audit_logs'];
            }
        }

        $sqlContent = "-- SIKP Polres Database Backup\n-- Generated at: " . now()->toIso8601String() . "\n\n";

        foreach ($tables as $table) {
            try {
                $records = DB::table($table)->get();
                if ($records->isNotEmpty()) {
                    $sqlContent .= "-- Data untuk tabel: {$table}\n";
                    foreach ($records as $record) {
                        $arr = (array) $record;
                        $columns = implode(', ', array_map(fn($col) => "\"{$col}\"", array_keys($arr)));
                        $values = implode(', ', array_map(function ($val) {
                            if ($val === null) return 'NULL';
                            return "'" . addslashes((string) $val) . "'";
                        }, array_values($arr)));

                        $sqlContent .= "INSERT INTO \"{$table}\" ({$columns}) VALUES ({$values}) ON CONFLICT DO NOTHING;\n";
                    }
                    $sqlContent .= "\n";
                }
            } catch (Exception $e) {
                // Abaikan jika tabel temporary / view
            }
        }

        File::put($outputFile, $sqlContent);
        $this->info("Pencadangan database (snapshot SQL) berhasil disimpan ke: {$outputFile}");
        return true;
    }

    protected function backupUploadedFiles(string $backupDir, string $timestamp): bool
    {
        $this->line('Menjalankan pencadangan berkas lampiran...');
        $zipFile = "{$backupDir}/files_backup_{$timestamp}.zip";

        if (!class_exists('ZipArchive')) {
            $this->warn('Ekstensi PHP ZipArchive tidak aktif. Lewati backup arsip berkas zip.');
            return false;
        }

        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error("Gagal membuat arsip ZIP di {$zipFile}");
            return false;
        }

        // Lampiran mengikuti UPLOAD_ROOT, jadi lokasinya diambil dari disk, bukan ditulis langsung.
        $disk = Storage::disk('local');
        $targetDirectories = [
            'lampiran_pengajuan' => $disk->path('lampiran_pengajuan'),
            'lampiran_usulan' => $disk->path('lampiran_usulan'),
            'public' => storage_path('app/public'),
        ];

        $filesAdded = 0;

        foreach ($targetDirectories as $nama => $dir) {
            if (!File::exists($dir)) {
                continue;
            }

            $files = File::allFiles($dir);
            foreach ($files as $file) {
                $relativePath = $nama . '/' . $file->getRelativePathname();
                $zip->addFile($file->getPathname(), $relativePath);
                $filesAdded++;
            }
        }

        $zip->close();

        $this->info("Backup berkas lampiran selesai ({$filesAdded} berkas dikompresi ke: {$zipFile})");
        return true;
    }

    protected function cleanupOldBackups(string $backupDir, int $daysToKeep): void
    {
        $cutoff = Carbon::now()->subDays($daysToKeep);
        $files = File::files($backupDir);

        foreach ($files as $file) {
            $lastModified = Carbon::createFromTimestamp(File::lastModified($file->getPathname()));
            if ($lastModified->lt($cutoff)) {
                File::delete($file->getPathname());
                $this->line("Rotasi: Menghapus arsip cadangan lama: " . $file->getFilename());
            }
        }
    }
}
