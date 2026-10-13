<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_kp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personel_id')->constrained('personel')->cascadeOnDelete();
            $table->foreignId('pangkat_asal_id')->constrained('pangkat')->restrictOnDelete();
            $table->foreignId('pangkat_tujuan_id')->nullable()->constrained('pangkat')->nullOnDelete();
            $table->string('periode_dasar', 20)->comment('Contoh: 2021-P1');
            $table->string('periode_jatuh_tempo', 20)->comment('Contoh: 2024-P2');
            $table->date('tgl_jatuh_tempo')->index()->comment('1 Januari atau 1 Juli');
            $table->date('batas_pengajuan')->index()->comment('H-90 sebelum tgl_jatuh_tempo');
            $table->unsignedInteger('total_pengurangan_periode')->default(0);
            $table->json('detail_pengurangan')->nullable();
            $table->enum('status_kelayakan', ['BELUM_WAKTUNYA', 'SIAP_DIUSULKAN', 'MENTOK_JENJANG'])->default('BELUM_WAKTUNYA')->index();
            $table->string('rule_version', 50)->nullable();
            $table->timestamp('dihitung_pada')->useCurrent();
            $table->timestamps();

            $table->unique(['personel_id'], 'unique_active_jadwal_personel');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_kp');
    }
};
