<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * Show Login Page
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Process Login
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (!Auth::attempt($credentials)) {
            return back()->withErrors([
                'email' => 'Email atau password tidak sesuai.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = Auth::user();

        // Akun nonaktif tidak boleh masuk
        if (!$user->isActive()) {
            return $this->logoutWithError(
                $request,
                'Akun Anda sedang tidak aktif. Silakan hubungi administrator.'
            );
        }

        return $this->redirectByRole($request, $user);
    }

    /**
     * Show Register Page (khusus Member)
     */
    public function showRegister()
    {
        return view('auth.register');
    }

    /**
     * Process Register — selalu membuat akun dengan role "member".
     * Role & status TIDAK diambil dari input user (mencegah privilege escalation).
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'], // di-hash otomatis oleh cast
            'role' => 'member',
            'status' => 'active',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('member.dashboard')
            ->with('success', 'Registrasi berhasil. Selamat datang!');
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectByRole(Request $request, User $user)
    {
        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'trainer' => redirect()->route('trainer.dashboard'),
            'member' => redirect()->route('member.dashboard'),
            default => $this->logoutWithError(
                $request,
                'Role akun tidak valid. Silakan hubungi administrator.'
            ),
        };
    }

    private function logoutWithError(Request $request, string $message)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
