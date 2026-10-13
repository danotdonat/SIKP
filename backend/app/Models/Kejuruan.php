<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kejuruan extends Model
{
    use HasFactory;

    protected $table = 'kejuruan';

    protected $fillable = [
        'personel_id',
        'nama_kejuruan',
        'penyelenggara',
        'tanggal_lulus',
        'file_sertifikat_path',
        'status',
        'verified_by',
        'verified_at',
        'catatan_verifikasi',
        'used_for_reduction_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lulus' => 'date',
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
