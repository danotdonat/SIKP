<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personel_id')->nullable()->constrained('personel')->cascadeOnDelete();
            $table->enum('saluran', ['IN_APP', 'WHATSAPP'])->default('IN_APP')->index();
            $table->string('no_wa', 30)->nullable();
            $table->text('pesan');
            $table->enum('status', ['PENDING', 'TERKIRIM', 'GAGAL'])->default('PENDING')->index();
            $table->boolean('is_read')->default(false)->index();
            $table->text('error_reason')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_nrp', 50)->nullable()->index();
            $table->string('action', 50)->index()->comment('LOGIN, LOGOUT, CREATE, UPDATE, DELETE, EXPORT');
            $table->string('table_name', 100)->nullable()->index();
            $table->string('record_id', 100)->nullable()->index();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 50)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifikasi_logs');
    }
};
