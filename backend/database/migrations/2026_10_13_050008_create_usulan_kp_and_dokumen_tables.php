<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usulan_kp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personel_id')->constrained('personel')->cascadeOnDelete();
            $table->foreignId('jadwal_id')->nullable()->constrained('jadwal_kp')->nullOnDelete();
            $table->enum('status', [
                'DRAFT',
                'DIAJUKAN',
                'DIPERIKSA_SDM',
                'PERLU_PERBAIKAN',
                'DITERUSKAN',
                'SELESAI',
                'DITOLAK'
            ])->default('DRAFT')->index();
            $table->string('nomor_surat_usulan', 150)->nullable();
            $table->text('catatan_pemohon')->nullable();
            $table->text('catatan_sdm')->nullable();
            $table->timestamps();
        });

        Schema::create('usulan_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_id')->constrained('usulan_kp')->cascadeOnDelete();
            $table->string('status_sebelumnya', 50)->nullable();
            $table->string('status_baru', 50);
            $table->foreignId('diubah_oleh')->constrained('users')->cascadeOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('usulan_dokumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_id')->constrained('usulan_kp')->cascadeOnDelete();
            $table->string('jenis_dokumen_kode', 50)->comment('doc-sk-terakhir, doc-smk, doc-skhp, dll');
            $table->string('nama_dokumen', 150);
            $table->string('file_path');
            $table->string('original_filename');
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usulan_dokumen');
        Schema::dropIfExists('usulan_status_logs');
        Schema::dropIfExists('usulan_kp');
    }
};
