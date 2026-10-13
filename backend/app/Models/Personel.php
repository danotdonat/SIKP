<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Personel extends Model
{
    use HasFactory;

    protected $table = 'personel';

    protected $fillable = [
        'user_id',
        'nrp',
        'nama_lengkap',
        'nama_panggilan',
        'tgl_lahir',
        'jk',
        'satuan_kerja_id',
        'jabatan',
        'status_dinas',
        'no_wa',
        'email',
        'alamat',
        'foto_path',
    ];

    protected function casts(): array
    {
        return [
            'tgl_lahir' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function satuanKerja(): BelongsTo
    {
        return $this->belongsTo(SatuanKerja::class, 'satuan_kerja_id');
    }

    public function riwayatPangkat(): HasMany
    {
        return $this->hasMany(RiwayatPangkat::class, 'personel_id')->orderBy('tmt_pangkat', 'desc');
    }

    public function pangkatTerakhir(): HasOne
    {
        return $this->hasOne(RiwayatPangkat::class, 'personel_id')->latestOfMany('tmt_pangkat');
    }

    public function pendidikan(): HasMany
    {
        return $this->hasMany(Pendidikan::class, 'personel_id')->orderBy('tahun_lulus', 'desc');
    }

    public function kejuruan(): HasMany
    {
        return $this->hasMany(Kejuruan::class, 'personel_id')->orderBy('tanggal_lulus', 'desc');
    }

    public function jadwalKp(): HasOne
    {
        return $this->hasOne(JadwalKp::class, 'personel_id');
    }

    public function usulanKp(): HasMany
    {
        return $this->hasMany(UsulanKp::class, 'personel_id')->orderBy('created_at', 'desc');
    }
}
