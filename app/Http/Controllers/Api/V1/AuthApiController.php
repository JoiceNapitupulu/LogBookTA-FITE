<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\TugasAkhirResource;
use App\Http\Resources\UserResource;
use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthApiController extends Controller
{
    use ApiResponse;

    /**
     * Login dengan Email, NIM, NIDN, atau Kode Dosen untuk mendapatkan Sanctum Bearer Token.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $loginInput = trim($validated['username']);
        $user = User::where('email', $loginInput)->first();

        if (! $user) {
            $mhs = MahasiswaProfile::whereRaw('UPPER(nim) = ?', [strtoupper($loginInput)])->first();
            $user = $mhs?->user;
        }

        if (! $user) {
            $dosen = DosenProfile::whereRaw('UPPER(kode_dosen) = ?', [strtoupper($loginInput)])
                ->orWhere('nidn', $loginInput)
                ->first();
            $user = $dosen?->user;
        }

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return $this->fail('Username atau kata sandi tidak cocok dengan data institusi FITE.', 401);
        }

        $deviceName = trim((string) ($validated['device_name'] ?? 'api-client'));
        $token = $user->createToken($deviceName !== '' ? $deviceName : 'api-client')->plainTextToken;

        $user->load(['mahasiswaProfile', 'dosenProfile']);

        return $this->ok([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 'Login berhasil.');
    }

    /**
     * Profil pengguna yang sedang login beserta ringkasan TA aktif dan jumlah notifikasi belum dibaca.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load(['mahasiswaProfile', 'dosenProfile']);

        $activeTa = null;
        if ($user->isMahasiswa()) {
            $ta = $user->tugasAkhir();
            if ($ta) {
                $ta->load(['mahasiswa.user', 'anggota.user', 'pembimbing1.user', 'pembimbing2.user', 'batchTa']);
                $activeTa = new TugasAkhirResource($ta);
            }
        }

        return $this->ok([
            'user' => new UserResource($user),
            'active_tugas_akhir' => $activeTa,
            'unread_notifications_count' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Cabut Sanctum Bearer Token yang sedang digunakan.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return $this->ok(null, 'Logout berhasil. Token telah dicabut.');
    }
}
