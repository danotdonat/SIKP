<?php

namespace Tests\Feature;

use App\Models\Personel;
use App\Models\User;
use Tests\TestCase;

class PersonelApiTest extends TestCase
{
    public function test_personel_biasa_dilarang_mengakses_profil_personel_lain(): void
    {
        $userBudi = User::where('nrp', '95010234')->first();
        $personelLain = Personel::where('nrp', '!=', '95010234')->first();

        // Login sebagai Bripda Budi dan coba akses personel lain
        $response = $this->actingAs($userBudi, 'sanctum')
            ->getJson("/api/v1/personel/{$personelLain->id}");

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error' => [
                    'code' => 'FORBIDDEN_ACCESS',
                ],
            ]);
    }

    public function test_personel_biasa_bisa_mengakses_profil_sendiri(): void
    {
        $userBudi = User::where('nrp', '95010234')->first();
        $personelBudi = Personel::where('nrp', '95010234')->first();

        $response = $this->actingAs($userBudi, 'sanctum')
            ->getJson("/api/v1/personel/{$personelBudi->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'nrp' => '95010234',
                ],
            ]);
    }

    public function test_admin_sdm_dapat_melihat_seluruh_personel(): void
    {
        $userSdm = User::where('nrp', 'sdm_operator1')->first();

        $response = $this->actingAs($userSdm, 'sanctum')
            ->getJson('/api/v1/personel');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }
}
