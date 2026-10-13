<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JadwalKp extends Model
{
    use HasFactory;

    protected $table = 'jadwal_kp';

    protected $fillable = [
        'personel_id',
        'pangkat_asal_id',
        'pangkat_tujuan_id',
        'periode_dasar',
        'periode_jatuh_tempo',
        'tgl_jatuh_tempo',
        'batas_pengajuan',
        'total_pengurangan_periode',
        'detail_pengurangan',
        'status_kelayakan',
        'rule_version',
        'dihitung_pada',
    ];

    protected function casts(): array
    {
        return [
            'tgl_jatuh_tempo' => 'date',
            'batas_pengajuan' => 'date',
            'total_pengurangan_periode' => 'integer',
            'detail_pengurangan' => 'array',
            'dihitung_pada' => 'datetime',
        ];
    }

    public function personel(): BelongsTo
    {
        return $this->belongsTo(Personel::class, 'personel_id');
    }

    public function pangkatAsal(): BelongsTo
    {
        return $this->belongsTo(Pangkat::class, 'pangkat_asal_id');
    }

    public function pangkatTujuan(): BelongsTo
    {
        return $this->belongsTo(Pangkat::class, 'pangkat_tujuan_id');
    }

    public function usulanKp(): HasOne
    {
        return $this->hasOne(UsulanKp::class, 'jadwal_id');
    }
}
