<?php

namespace App\Http\Controllers;

use App\Services\CvStorage;
use App\Exceptions\ApplicationRuleException;
use App\Models\Company;
use App\Models\CompanyDocument;
use App\Services\PdfUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WebProfileController extends Controller
{
    public function __construct(private readonly PdfUploadService $pdfUploadService)
    {
    }

    public function edit(Request $request): View
    {
        $user = $request->user();
        $company = $user->role === 'perusahaan'
            ? Company::with(['documents', 'verificationEvents.admin'])->firstOrCreate(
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

        $validated = $request->validate(WebCompanyController::companyProfileValidationRules($company));

        $storedDoc = null;
        if ($request->hasFile('legal_document')) {
            try {
                $storedDoc = $this->pdfUploadService->validateAndStore(
                    $request->file('legal_document'),
                    'company_docs',
                    'legal_document',
                    'Dokumen legalitas'
                );
            } catch (ApplicationRuleException $e) {
                throw ValidationException::withMessages(
                    $e->errors ?: ['legal_document' => [$e->getMessage()]]
                );
            }
        }

        $fields = collect($validated)->except('legal_document')->all();
        if (! empty($fields['pic_phone']) && empty($fields['kontak'])) {
            $fields['kontak'] = $fields['pic_phone'];
        }

        try {
            DB::transaction(function () use ($company, $fields, $storedDoc) {
                $company->update($fields);

                if ($storedDoc !== null) {
                    CompanyDocument::create([
                        'company_id' => $company->id,
                        'original_name' => $storedDoc['original_name'],
                        'path' => $storedDoc['path'],
                        'size' => $storedDoc['size'],
                        'mime_type' => $storedDoc['mime_type'],
                        'uploaded_at' => now(),
                    ]);
                }
            });
        } catch (\Throwable $e) {
            if ($storedDoc !== null && ! empty($storedDoc['path'])) {
                Storage::disk('local')->delete($storedDoc['path']);
            }

            throw $e;
        }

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
        $docPaths = $user->company ? $user->company->documents()->pluck('path')->filter()->all() : [];

        Auth::guard('web')->logout();

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });

        foreach (array_merge($cvPaths, $docPaths) as $path) {
            if (is_string($path) && $path !== '' && $path !== 'cv/sample-budi.pdf') {
                CvStorage::usesAzure() && str_starts_with($path, 'cv/')
    ? CvStorage::delete($path)
    : Storage::disk('local')->delete($path);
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
