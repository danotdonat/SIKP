<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pangkat', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 100);
            $table->string('golongan', 50)->comment('Tamtama, Bintara, Perwira Pertama, Perwira Menengah');
            $table->unsignedInteger('urutan')->index()->comment('Tingkat hierarki kepangkatan dari terendah');
            $table->boolean('is_maks_jenjang')->default(false)->comment('Apakah pangkat mentok pada golongannya');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pangkat');
    }
};
