<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pangkat extends Model
{
    use HasFactory;

    protected $table = 'pangkat';

    protected $fillable = [
        'kode',
        'nama',
        'golongan',
        'urutan',
        'is_maks_jenjang',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_maks_jenjang' => 'boolean',
        ];
    }

    public function mddpRuleAsal(): HasOne
    {
        return $this->hasOne(MddpRule::class, 'pangkat_asal_id')->where('is_active', true);
    }

    public function riwayatPangkat(): HasMany
    {
        return $this->hasMany(RiwayatPangkat::class, 'pangkat_id');
    }
}
