<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WebAuthController extends Controller
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    public function showLogin(Request $request): View
    {
        $selectedRole = in_array($request->query('role'), ['pelamar', 'perusahaan', 'admin'], true)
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
            'role' => ['nullable', 'in:pelamar,perusahaan,admin'],
        ]);

        $selectedRole = $validated['role'] ?? null;

        if ($selectedRole === 'admin') {
            return $this->attemptAdminLogin(
                $request,
                $validated['email'],
                $validated['password'],
                redirectToDashboard: true
            );
        }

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
                ->withErrors(['email' => 'Akun admin harus masuk lewat jalur Admin.'])
                ->onlyInput('email');
        }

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

    public function showAdminLogin(): RedirectResponse
    {
        return redirect()->route('login', ['role' => 'admin']);
    }

    public function adminLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        return $this->attemptAdminLogin(
            $request,
            $validated['email'],
            $validated['password'],
            redirectToDashboard: false
        );
    }

    private function attemptAdminLogin(
        Request $request,
        string $email,
        string $password,
        bool $redirectToDashboard
    ): RedirectResponse {
        $throttleKey = 'admin-login:'.Str::lower($email).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors(['email' => "Terlalu banyak percobaan login admin. Silakan coba lagi dalam {$seconds} detik."])
                ->onlyInput('email', 'role');
        }

        $user = User::where('email', $email)->first();

        if (! $user || $user->role !== 'admin' || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email', 'role');
        }

        if (! $user->is_active) {
            return back()
                ->withErrors(['email' => 'Akun kamu sedang dinonaktifkan oleh admin.'])
                ->onlyInput('email', 'role');
        }

        RateLimiter::clear($throttleKey);
        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $target = $redirectToDashboard ? route('admin.dashboard') : route('jobs.index');

        return redirect()->intended($target)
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
        $role = (string) $request->input('role', 'pelamar');
        $validated = $request->validate(
            $this->authService->webRegistrationRules($role),
            $this->authService->webRegistrationMessages()
        );

        $user = $this->authService->registerUser(
            $validated,
            $role === 'perusahaan' ? $request->file('legal_document') : null
        );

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
