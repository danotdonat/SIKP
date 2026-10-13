<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mddp_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pangkat_asal_id')->constrained('pangkat')->cascadeOnDelete();
            $table->foreignId('pangkat_tujuan_id')->constrained('pangkat')->cascadeOnDelete();
            $table->unsignedInteger('periode_min')->default(8)->comment('Jumlah semester minimal (misal: 4 thn = 8 periode)');
            $table->date('berlaku_mulai')->default('2016-01-01');
            $table->string('sumber_juklak')->nullable()->comment('Dasar aturan resmi (Perkap/Perpol/Surat Telegram)');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['pangkat_asal_id', 'pangkat_tujuan_id', 'berlaku_mulai'], 'mddp_unique_transition');
        });

        Schema::create('reduction_types', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama', 100);
            $table->unsignedInteger('periode_dikurangi')->default(1)->comment('Jumlah periode semester yang dipangkas');
            $table->boolean('is_stackable')->default(true)->comment('Bisa ditumpuk dengan jenis pengurangan lain');
            $table->unsignedInteger('maks_per_pangkat')->default(1)->comment('Batas kuota maksimal per tingkatan pangkat');
            $table->date('berlaku_mulai')->default('2016-01-01');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reduction_types');
        Schema::dropIfExists('mddp_rules');
    }
};
