<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WebProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $company = $user->role === 'perusahaan'
            ? Company::firstOrCreate(
                ['user_id' => $user->id],
                ['nama' => $user->name, 'lokasi' => '-']
            )
            : null;

        return view('profile.edit', [
            'user' => $user,
            'company' => $company,
            'completion' => $user->role === 'pelamar' ? $user->profileCompletionPercentage() : null,
        ]);
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $user->update($validated);

        return back()->with('status', 'Informasi akun berhasil diperbarui.');
    }

    public function updatePelamarProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->role !== 'pelamar') {
            abort(403, 'Hanya pelamar yang dapat memperbarui profil pelamar.');
        }

        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:40'],
            'kota' => ['nullable', 'string', 'max:120'],
            'kampus' => ['nullable', 'string', 'max:180'],
            'jurusan' => ['nullable', 'string', 'max:180'],
            'tahun_lulus' => ['nullable', 'integer', 'min:1980', 'max:2040'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
        ]);

        $user->update($validated);

        return back()->with('status', 'Profil pelamar berhasil diperbarui.');
    }

    public function updateCompanyProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->role !== 'perusahaan') {
            abort(403, 'Hanya akun perusahaan yang dapat memperbarui profil perusahaan.');
        }

        $company = Company::firstOrCreate(
            ['user_id' => $user->id],
            ['nama' => $user->name, 'lokasi' => '-']
        );

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'lokasi' => ['required', 'string', 'max:255'],
            'industri' => ['nullable', 'string', 'max:150'],
            'website' => ['nullable', 'url', 'max:255'],
            'ukuran' => ['nullable', 'string', 'max:100'],
            'kontak' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
        ]);

        $company->update($validated);

        return back()->with('status', 'Profil perusahaan berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => $validated['password'],
        ]);

        return back()->with('status', 'Password berhasil diganti.');
    }

    public function destroyAccount(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password:web'],
        ]);

        $user = $request->user();

        $cvPaths = $user->applications()->pluck('path_cv')->filter()->all();

        Auth::guard('web')->logout();

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });

        foreach ($cvPaths as $path) {
            if (is_string($path) && $path !== '' && $path !== 'cv/sample-budi.pdf') {
                Storage::disk('local')->delete($path);
            }
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('jobs.index')
            ->with('status', 'Akunmu berhasil dihapus.');
    }

    public function showPublicCompany(Request $request, int|string $id): View
    {
        $company = Company::with('user')->findOrFail($id);
        $viewer = $request->user();
        $isOwnerOrAdmin = $viewer && ($viewer->role === 'admin' || $viewer->id === $company->user_id);

        $jobsQuery = $company->jobs()->latest('id');
        if (! $isOwnerOrAdmin) {
            $jobsQuery->publiclyVisible();
        }

        return view('companies.show', [
            'company' => $company,
            'jobs' => $jobsQuery->get(),
        ]);
    }
}
