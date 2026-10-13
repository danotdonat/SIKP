<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_pangkat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personel_id')->constrained('personel')->cascadeOnDelete();
            $table->foreignId('pangkat_id')->constrained('pangkat')->restrictOnDelete();
            $table->date('tmt_pangkat')->index()->comment('Terhitung Mulai Tanggal Pangkat');
            $table->string('no_sk', 100);
            $table->date('tgl_sk');
            $table->string('jenis_kenaikan', 50)->default('REGULER');
            $table->string('file_sk_path')->nullable();
            $table->timestamps();

            $table->index(['personel_id', 'tmt_pangkat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_pangkat');
    }
};
