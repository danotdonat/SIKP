<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SatuanKerja extends Model
{
    use HasFactory;

    protected $table = 'satuan_kerja';

    protected $fillable = [
        'kode',
        'nama',
        'keterangan',
    ];

    public function personel(): HasMany
    {
        return $this->hasMany(Personel::class, 'satuan_kerja_id');
    }
}
