<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    public function test_login_sukses_mengembalikan_token_sanctum(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'nrp' => '95010234',
            'password' => 'PasswordAman123!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Login berhasil',
            ])
            ->assertJsonStructure([
                'success',
                'data' => [
                    'token',
                    'token_type',
                    'user' => ['id', 'nrp', 'role'],
                ],
            ]);
    }

    public function test_login_gagal_password_salah_mengembalikan_401(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'nrp' => '95010234',
            'password' => 'PasswordSalahTotal',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'error' => [
                    'code' => 'INVALID_CREDENTIALS',
                ],
            ]);
    }

    public function test_endpoint_me_membutuhkan_autentikasi_bearer(): void
    {
        $response = $this->getJson('/api/v1/auth/me');
        $response->assertStatus(401);
    }
}
