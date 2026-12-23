<?php

namespace App\Services;

use App\Models\Personel;
use App\Models\RiwayatPangkat;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Mendaftarkan satu personel baru: data pokok, pangkat terakhir, akun login, dan jadwal KP.
 */
class PersonelRegistrationService
{
    public function __construct(
        protected PromotionCalculationService $calculationService
    ) {}

    /** @return array{personel: Personel, riwayat: RiwayatPangkat, kata_sandi_awal: string} */
    public function register(array $data): array
    {
        // Seluruhnya satu transaksi: personel tanpa riwayat pangkat atau tanpa akun tidak dapat diproses.
        return DB::transaction(function () use ($data) {
            $kataSandiAwal = Str::password(14, symbols: false);

            // FR-04: akun personel dibuat SDM/TIK dengan kata sandi awal yang wajib diganti saat login pertama.
            $user = User::create([
                'nrp' => $data['nrp'],
                'name' => $data['nama_lengkap'],
                'email' => $data['email'] ?? null,
                'password' => $kataSandiAwal,
                'is_active' => true,
                'must_change_password' => true,
            ]);
            $user->assignRole('personel');

            $personel = Personel::create([
                ...Arr::only($data, [
                    'nrp', 'nama_lengkap', 'nama_panggilan', 'tgl_lahir', 'jk', 'satuan_kerja_id',
                    'jabatan', 'no_wa', 'email', 'alamat',
                ]),
                'status_dinas' => $data['status_dinas'] ?? 'AKTIF',
                'user_id' => $user->id,
            ]);

            $riwayat = $personel->riwayatPangkat()->create([
                ...Arr::only($data, ['pangkat_id', 'tmt_pangkat', 'no_sk', 'tgl_sk']),
                'jenis_kenaikan' => 'REGULER',
            ]);

            $this->calculationService->calculateForPersonel($personel);

            return ['personel' => $personel, 'riwayat' => $riwayat, 'kata_sandi_awal' => $kataSandiAwal];
        });
    }
}
