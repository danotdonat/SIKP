<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MddpRule extends Model
{
    use HasFactory;

    protected $table = 'mddp_rules';

    protected $fillable = [
        'pangkat_asal_id',
        'pangkat_tujuan_id',
        'periode_min',
        'berlaku_mulai',
        'sumber_juklak',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'periode_min' => 'integer',
            'berlaku_mulai' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function pangkatAsal(): BelongsTo
    {
        return $this->belongsTo(Pangkat::class, 'pangkat_asal_id');
    }

    public function pangkatTujuan(): BelongsTo
    {
        return $this->belongsTo(Pangkat::class, 'pangkat_tujuan_id');
    }
}
