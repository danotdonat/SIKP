<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ApiResponse;

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('nrp', $request->nrp)->with('personel.satuanKerja', 'personel.pangkatTerakhir.pangkat')->first();

        if (!$user) {
            return $this->errorResponse('Kredensial login tidak cocok.', 401, 'INVALID_CREDENTIALS');
        }

        // Cek status keaktifan akun
        if (!$user->is_active) {
            return $this->errorResponse('Akun Anda telah dinonaktifkan. Silakan hubungi TIK Polres.', 403, 'ACCOUNT_INACTIVE');
        }

        // Cek apakah akun sedang terkunci karena 5x salah password
        if ($user->locked_until && Carbon::now()->lt($user->locked_until)) {
            $sisaMenit = Carbon::now()->diffInMinutes($user->locked_until) + 1;
            return $this->errorResponse("Akun dikunci sementara karena 5x percobaan gagal. Silakan coba lagi dalam {$sisaMenit} menit.", 423, 'ACCOUNT_LOCKED');
        }

        // Verifikasi password
        if (!Hash::check($request->password, $user->password)) {
            $user->increment('failed_login_attempts');

            if ($user->failed_login_attempts >= 5) {
                $user->update([
                    'locked_until' => Carbon::now()->addMinutes(15),
                    'failed_login_attempts' => 0,
                ]);

                return $this->errorResponse('Terlalu banyak percobaan gagal. Akun dikunci selama 15 menit.', 423, 'ACCOUNT_LOCKED');
            }

            return $this->errorResponse('Kata sandi yang Anda masukkan salah.', 401, 'INVALID_CREDENTIALS', [
                'sisa_percobaan' => 5 - $user->failed_login_attempts,
            ]);
        }

        // Reset kegagalan dan update waktu login
        $user->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ]);

        // Buat Personal Access Token Sanctum
        $token = $user->createToken('auth-token')->plainTextToken;

        // Catat Audit Trail
        AuditLog::create([
            'user_id' => $user->id,
            'user_nrp' => $user->nrp,
            'action' => 'LOGIN',
            'table_name' => 'users',
            'record_id' => (string) $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        $roles = $user->getRoleNames();
        $primaryRole = $roles->first() ?? 'personel';

        $personelData = null;
        if ($user->personel) {
            $personelData = [
                'id' => $user->personel->id,
                'nama_lengkap' => $user->personel->nama_lengkap,
                'nama_panggilan' => $user->personel->nama_panggilan,
                'pangkat_saat_ini' => $user->personel->pangkatTerakhir?->pangkat?->nama ?? '-',
                'satuan_kerja' => $user->personel->satuanKerja?->nama ?? '-',
                'jabatan' => $user->personel->jabatan,
            ];
        }

        return $this->successResponse([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_at' => now()->addHours(12)->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'nrp' => $user->nrp,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $primaryRole,
                'roles' => $roles,
                'must_change_password' => $user->must_change_password,
                'personel' => $personelData,
            ],
        ], 'Login berhasil');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('personel.satuanKerja', 'personel.pangkatTerakhir.pangkat');

        return $this->successResponse([
            'user_id' => $user->id,
            'nrp' => $user->nrp,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->getRoleNames()->first() ?? 'personel',
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
            'personel' => $user->personel,
        ], 'Data profil berhasil dimuat');
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return $this->errorResponse('Kata sandi lama tidak sesuai.', 422, 'INVALID_OLD_PASSWORD');
        }

        $user->update([
            'password' => Hash::make($request->new_password),
            'must_change_password' => false,
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'user_nrp' => $user->nrp,
            'action' => 'UPDATE',
            'table_name' => 'users',
            'record_id' => (string) $user->id,
            'new_values' => ['password_changed' => true],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return $this->successResponse(null, 'Kata sandi berhasil diperbarui');
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        AuditLog::create([
            'user_id' => $user?->id,
            'user_nrp' => $user?->nrp,
            'action' => 'LOGOUT',
            'table_name' => 'users',
            'record_id' => (string) $user?->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        $request->user()->currentAccessToken()?->delete();

        return $this->successResponse(null, 'Sesi berhasil ditutup');
    }
}
