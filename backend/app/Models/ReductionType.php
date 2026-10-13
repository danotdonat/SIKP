<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReductionType extends Model
{
    use HasFactory;

    protected $table = 'reduction_types';

    protected $fillable = [
        'kode',
        'nama',
        'periode_dikurangi',
        'is_stackable',
        'maks_per_pangkat',
        'berlaku_mulai',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'periode_dikurangi' => 'integer',
            'is_stackable' => 'boolean',
            'maks_per_pangkat' => 'integer',
            'berlaku_mulai' => 'date',
            'is_active' => 'boolean',
        ];
    }
}
