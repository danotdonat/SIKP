<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsulanDokumen extends Model
{
    use HasFactory;

    protected $table = 'usulan_dokumen';

    protected $fillable = [
        'usulan_id',
        'jenis_dokumen_kode',
        'nama_dokumen',
        'file_path',
        'original_filename',
        'is_verified',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
        ];
    }

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(UsulanKp::class, 'usulan_id');
    }
}
