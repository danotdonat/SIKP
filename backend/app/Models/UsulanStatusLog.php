<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsulanStatusLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'usulan_status_logs';

    protected $fillable = [
        'usulan_id',
        'status_sebelumnya',
        'status_baru',
        'diubah_oleh',
        'catatan',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(UsulanKp::class, 'usulan_id');
    }

    public function diubahOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }

    /**
     * Alias relasi pengubah status yang dipakai endpoint detail usulan (status_logs.user).
     * Hanya kolom identitas dasar yang dimuat agar data akun lain tidak ikut terekspos.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh')->select(['id', 'name', 'nrp']);
    }
}
