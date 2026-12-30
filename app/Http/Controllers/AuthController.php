<?php

namespace App\Http\Controllers;

use App\Models\DosenProfile;
use App\Models\MahasiswaProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function login(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginInput = trim($request->input('username'));
        $password = $request->input('password');
        $remember = $request->boolean('remember');

        // 1. Cek langsung via Email
        $user = User::where('email', $loginInput)->first();

        // 2. Jika bukan email, cek via NIM Mahasiswa (case-insensitive)
        if (! $user) {
            $mhs = MahasiswaProfile::whereRaw('UPPER(nim) = ?', [strtoupper($loginInput)])->first();

            if ($mhs) {
                $user = $mhs->user;
            }
        }

        // 3. Jika bukan, cek via NIDN atau Kode Dosen (case-insensitive)
        if (! $user) {
            $dosen = DosenProfile::whereRaw('UPPER(kode_dosen) = ?', [strtoupper($loginInput)])
                ->orWhere('nidn', $loginInput)
                ->first();

            if ($dosen) {
                $user = $dosen->user;
            }
        }

        if ($user && Auth::attempt(['email' => $user->email, 'password' => $password], $remember)) {
            $request->session()->regenerate();

            $authenticatedUser = Auth::user();

            return redirect()->intended(route('dashboard'))
                ->with(
                    'success',
                    'Selamat datang di Workspace Tugas Akhir FITE IT Del, ' . $authenticatedUser->name
                );
        }

        return back()->withErrors([
            'username' => 'Username atau kata sandi tidak cocok dengan data institusi FITE.',
        ])->onlyInput('username');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('info', 'Anda telah keluar dari Workspace FITE.');
    }
}