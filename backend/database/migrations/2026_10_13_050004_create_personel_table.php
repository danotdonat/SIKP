<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nrp', 30)->unique()->index();
            $table->string('nama_lengkap', 150);
            $table->string('nama_panggilan', 50)->nullable();
            $table->date('tgl_lahir');
            $table->enum('jk', ['L', 'P'])->default('L');
            $table->foreignId('satuan_kerja_id')->constrained('satuan_kerja')->restrictOnDelete();
            $table->string('jabatan', 150);
            $table->enum('status_dinas', ['AKTIF', 'MUTASI', 'PENSIUN'])->default('AKTIF')->index();
            $table->string('no_wa', 30)->nullable();
            $table->string('email', 100)->nullable();
            $table->text('alamat')->nullable();
            $table->string('foto_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personel');
    }
};
