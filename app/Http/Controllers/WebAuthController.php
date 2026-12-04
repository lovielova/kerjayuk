<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class WebAuthController extends Controller
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    public function showLogin(Request $request): View
    {
        $selectedRole = in_array($request->query('role'), ['pelamar', 'perusahaan'], true)
            ? $request->query('role')
            : old('role');

        return view('auth.login', [
            'selectedRole' => $selectedRole,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'role' => ['nullable', 'in:pelamar,perusahaan'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return back()
                ->withErrors(['email' => 'Email atau password tidak sesuai.'])
                ->onlyInput('email', 'role');
        }

        if (! $user->is_active) {
            return back()
                ->withErrors(['email' => 'Akun kamu sedang dinonaktifkan oleh admin.'])
                ->onlyInput('email', 'role');
        }

        if ($user->role === 'admin') {
            return back()
                ->withErrors(['email' => 'Akun admin harus masuk lewat jalur khusus /admin/login.'])
                ->onlyInput('email');
        }

        $selectedRole = $validated['role'] ?? null;
        if ($selectedRole !== null && $user->role !== $selectedRole) {
            $expectedLabel = $user->role === 'perusahaan' ? 'Perusahaan' : 'Pelamar';

            return back()
                ->withErrors(['email' => "Akun ini terdaftar sebagai {$user->role}, silakan masuk lewat jalur {$expectedLabel}."])
                ->onlyInput('email', 'role');
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('jobs.index'))
            ->with('status', 'Berhasil masuk! Selamat datang kembali.');
    }

    public function showAdminLogin(): View
    {
        return view('auth.admin-login');
    }

    public function adminLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return back()
                ->withErrors(['email' => 'Email atau password admin tidak sesuai.'])
                ->onlyInput('email');
        }

        if ($user->role !== 'admin') {
            return back()
                ->withErrors(['email' => 'Halaman ini khusus untuk akun admin.'])
                ->onlyInput('email');
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('jobs.index'))
            ->with('status', 'Berhasil masuk sebagai Admin KerjaYuk.');
    }

    public function showRegister(Request $request): View
    {
        $selectedRole = in_array($request->query('role'), ['pelamar', 'perusahaan'], true)
            ? $request->query('role')
            : old('role');

        return view('auth.register', [
            'selectedRole' => $selectedRole,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            $this->authService->registrationRules(requirePasswordConfirmation: true)
        );

        $user = $this->authService->registerUser($validated);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('jobs.index')
            ->with('status', 'Akun berhasil dibuat! Selamat bergabung di KerjaYuk.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('jobs.index')
            ->with('status', 'Kamu sudah keluar dari akun.');
    }
}
