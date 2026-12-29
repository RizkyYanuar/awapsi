<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(
                $this->dashboardRoute(Auth::user())
            );
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        // Jika pengguna sudah login, langsung arahkan ke dashboard
        if (Auth::check()) {
            return redirect()->route(
                $this->dashboardRoute(Auth::user())
            );
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        // Periksa status akun
        if ($user && ! $user->isAktif()) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Akun Anda berstatus nonaktif. Silakan hubungi Ketua AWAPSI.'
                ]);
        }

        // Proses autentikasi
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Email atau password yang Anda masukkan tidak sesuai.'
                ]);
        }

        // Perbarui session setelah login
        $request->session()->regenerate();

        $user = Auth::user();

        // Pastikan akun aktif
        if (! $user->isAktif()) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors([
                    'email' => 'Akun Anda berstatus nonaktif. Silakan hubungi Ketua AWAPSI.'
                ]);
        }

        return redirect()->route(
            $this->dashboardRoute($user)
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah berhasil keluar dari sistem.');
    }

    private function dashboardRoute(User $user): string
    {
        return match ($user->role) {
            'ketua' => 'dashboard.ketua',
            'manager' => 'dashboard.manager',
            'wasit' => 'dashboard.wasit',
            default => abort(403, 'Role pengguna tidak dikenali.')
        };
    }
}
