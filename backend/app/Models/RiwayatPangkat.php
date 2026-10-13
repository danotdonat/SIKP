<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPangkat extends Model
{
    use HasFactory;

    protected $table = 'riwayat_pangkat';

    protected $fillable = [
        'personel_id',
        'pangkat_id',
        'tmt_pangkat',
        'no_sk',
        'tgl_sk',
        'jenis_kenaikan',
        'file_sk_path',
    ];

    protected function casts(): array
    {
        return [
            'tmt_pangkat' => 'date',
            'tgl_sk' => 'date',
        ];
    }

    public function personel(): BelongsTo
    {
        return $this->belongsTo(Personel::class, 'personel_id');
    }

    public function pangkat(): BelongsTo
    {
        return $this->belongsTo(Pangkat::class, 'pangkat_id');
    }
}
