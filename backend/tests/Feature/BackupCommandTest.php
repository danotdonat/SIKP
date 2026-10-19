<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupCommandTest extends TestCase
{
    public function test_artisan_backup_command_menghasilkan_file_backup(): void
    {
        $backupDir = storage_path('app/backups');

        $this->artisan('sikp:backup')
            ->assertExitCode(0);

        // Verifikasi folder backup dibuat
        $this->assertTrue(File::exists($backupDir));

        // Verifikasi ada file backup database SQL yang terbentuk
        $sqlFiles = File::glob("{$backupDir}/db_backup_*.sql");
        $this->assertNotEmpty($sqlFiles, 'File backup database SQL harus terbuat.');

        // Verifikasi log audit tercatat
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'BACKUP',
            'table_name' => 'system_backups',
        ]);
    }
}
