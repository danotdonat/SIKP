<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UsulanKp extends Model
{
    use HasFactory;

    protected $table = 'usulan_kp';

    protected $fillable = [
        'personel_id',
        'jadwal_id',
        'status',
        'nomor_surat_usulan',
        'catatan_pemohon',
        'catatan_sdm',
    ];

    public function personel(): BelongsTo
    {
        return $this->belongsTo(Personel::class, 'personel_id');
    }

    public function jadwalKp(): BelongsTo
    {
        return $this->belongsTo(JadwalKp::class, 'jadwal_id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(UsulanStatusLog::class, 'usulan_id')->orderBy('created_at', 'desc');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(UsulanDokumen::class, 'usulan_id');
    }
}
