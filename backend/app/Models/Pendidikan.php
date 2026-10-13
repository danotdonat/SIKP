<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pendidikan extends Model
{
    use HasFactory;

    protected $table = 'pendidikan';

    protected $fillable = [
        'personel_id',
        'jenjang',
        'gelar',
        'institusi',
        'tahun_lulus',
        'file_ijazah_path',
        'status',
        'verified_by',
        'verified_at',
        'catatan_verifikasi',
        'used_for_reduction_at',
    ];

    protected function casts(): array
    {
        return [
            'tahun_lulus' => 'integer',
            'verified_at' => 'datetime',
            'used_for_reduction_at' => 'date',
        ];
    }

    public function personel(): BelongsTo
    {
        return $this->belongsTo(Personel::class, 'personel_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
