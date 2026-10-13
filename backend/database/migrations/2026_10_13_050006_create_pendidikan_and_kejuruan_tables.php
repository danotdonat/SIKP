<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendidikan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personel_id')->constrained('personel')->cascadeOnDelete();
            $table->string('jenjang', 30)->comment('D3, S1, S2, S3');
            $table->string('gelar', 50)->comment('Gelar akademik resmi');
            $table->string('institusi', 150);
            $table->unsignedSmallInteger('tahun_lulus');
            $table->string('file_ijazah_path')->nullable();
            $table->enum('status', ['DIAJUKAN', 'DISETUJUI', 'DITOLAK'])->default('DIAJUKAN')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->date('used_for_reduction_at')->nullable()->comment('Tanggal TMT kenaikan pangkat saat insentif ini dikonsumsi (one-time use)');
            $table->timestamps();
        });

        Schema::create('kejuruan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personel_id')->constrained('personel')->cascadeOnDelete();
            $table->string('nama_kejuruan', 150);
            $table->string('penyelenggara', 150);
            $table->date('tanggal_lulus');
            $table->string('file_sertifikat_path')->nullable();
            $table->enum('status', ['DIAJUKAN', 'DISETUJUI', 'DITOLAK'])->default('DIAJUKAN')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->date('used_for_reduction_at')->nullable()->comment('Tanggal TMT kenaikan pangkat saat insentif ini dikonsumsi (one-time use)');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kejuruan');
        Schema::dropIfExists('pendidikan');
    }
};
