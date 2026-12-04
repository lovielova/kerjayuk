<?php

namespace App\Http\Controllers;

use App\Exceptions\ApplicationRuleException;
use App\Models\AdminActivityLog;
use App\Models\Application;
use App\Models\Company;
use App\Models\CompanyDocument;
use App\Models\CompanyVerificationEvent;
use App\Models\Job;
use App\Models\User;
use App\Notifications\KerjaYukNotification;
use App\Services\ApplicationService;
use App\Services\JobService;
use App\Services\PdfUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class WebCompanyController extends Controller
{
    public function __construct(
        private readonly JobService $jobService,
        private readonly ApplicationService $applicationService,
        private readonly PdfUploadService $pdfUploadService,
    ) {
    }

    private function requireCompany(Request $request): Company
    {
        $user = $request->user();

        if (! $user || $user->role !== 'perusahaan') {
            abort(403, 'Hanya akun perusahaan yang dapat mengakses halaman ini.');
        }

        return Company::firstOrCreate(
            ['user_id' => $user->id],
            [
                'nama' => $user->name,
                'lokasi' => '-',
            ]
        );
    }

    private function requireOwnedJob(Request $request, int|string $id): Job
    {
        $company = $this->requireCompany($request);
        $job = Job::with('company')->findOrFail($id);

        if ($job->company_id !== $company->id) {
            abort(403, 'Anda tidak berhak mengakses lowongan ini.');
        }

        return $job;
    }

    public function dashboard(Request $request): View
    {
        $company = $this->requireCompany($request);
        $company->load(['documents', 'verificationEvents.admin']);
        $jobs = $company->jobs()->withCount('applications')->latest('id')->get();
        $jobIds = $jobs->pluck('id')->all();

        $allApps = empty($jobIds)
            ? collect()
            : Application::whereIn('job_id', $jobIds)->get();

        $statusCounts = [
            Application::STATUS_DIKIRIM => $allApps->where('status', Application::STATUS_DIKIRIM)->count(),
            Application::STATUS_DITINJAU => $allApps->where('status', Application::STATUS_DITINJAU)->count(),
            Application::STATUS_DITERIMA => $allApps->where('status', Application::STATUS_DITERIMA)->count(),
            Application::STATUS_DITOLAK => $allApps->where('status', Application::STATUS_DITOLAK)->count(),
        ];

        $openJobsCount = $jobs->filter(fn (Job $job) => ! $job->isClosed())->count();

        return view('company.dashboard', [
            'company' => $company,
            'jobs' => $jobs,
            'totalApplications' => $jobs->sum('applications_count'),
            'openJobsCount' => $openJobsCount,
            'closedJobsCount' => $jobs->count() - $openJobsCount,
            'newApplicantsCount' => $statusCounts[Application::STATUS_DIKIRIM],
            'statusCounts' => $statusCounts,
        ]);
    }

    public function editProfile(Request $request): View
    {
        $company = $this->requireCompany($request);
        $company->load(['documents', 'verificationEvents.admin']);

        return view('company.profile-edit', [
            'company' => $company,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function companyProfileValidationRules(Company $company): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'nib' => ['nullable', 'digits:13', Rule::unique('companies', 'nib')->ignore($company->id)],
            'lokasi' => ['required', 'string', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'industri' => ['nullable', 'string', 'max:150'],
            'ukuran' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url', 'regex:/^https?:\/\//i', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'regex:/^https?:\/\//i', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:255'],
            'pic_nama' => ['nullable', 'string', 'max:255'],
            'pic_jabatan' => ['nullable', 'string', 'max:150'],
            'pic_phone' => ['nullable', 'string', 'max:40'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'legal_document' => ['nullable', 'file', 'mimes:pdf', 'max:2048'],
        ];
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $company = $this->requireCompany($request);

        $validated = $request->validate(self::companyProfileValidationRules($company));
        $this->saveCompanyProfileAndOptionalDoc($company, $validated, $request->file('legal_document'));

        return redirect()->route('company.dashboard')
            ->with('status', 'Profil perusahaan berhasil diperbarui.');
    }

    public function resubmitVerification(Request $request): RedirectResponse
    {
        $company = $this->requireCompany($request);

        if (! $company->canResubmit()) {
            return back()->with('error', 'Pengajuan ulang hanya tersedia saat status perusahaan Perlu Perbaikan atau Ditolak.');
        }

        $rules = self::companyProfileValidationRules($company);
        $rules['nib'] = ['required', 'digits:13', Rule::unique('companies', 'nib')->ignore($company->id)];
        $rules['industri'] = ['required', 'string', 'max:150'];
        $rules['alamat'] = ['required', 'string', 'max:1000'];
        $rules['website'] = ['required', 'url', 'regex:/^https?:\/\//i', 'max:255'];
        $rules['pic_nama'] = ['required', 'string', 'max:255'];
        $rules['pic_jabatan'] = ['required', 'string', 'max:150'];
        $rules['pic_phone'] = ['required', 'string', 'max:40'];
        $rules['resubmit_notes'] = ['nullable', 'string', 'max:500'];

        $validated = $request->validate($rules);

        if (! $request->hasFile('legal_document') && ! $company->documents()->exists()) {
            throw ValidationException::withMessages([
                'legal_document' => ['Unggah dokumen legalitas PDF terlebih dahulu sebelum mengajukan ulang.'],
            ]);
        }

        $this->saveCompanyProfileAndOptionalDoc($company, $validated, $request->file('legal_document'));

        DB::transaction(function () use ($company, $validated) {
            $company->update([
                'verification_status' => Company::VERIFICATION_PENDING,
                'rejection_reason' => null,
                'verified_at' => null,
            ]);

            CompanyVerificationEvent::create([
                'company_id' => $company->id,
                'action' => CompanyVerificationEvent::ACTION_RESUBMITTED,
                'notes' => ! empty($validated['resubmit_notes'])
                    ? trim($validated['resubmit_notes'])
                    : 'Perusahaan memperbarui data dan mengajukan ulang verifikasi.',
            ]);
        });

        User::where('role', 'admin')->get()->each(function (User $admin) use ($company) {
            $admin->notify(new KerjaYukNotification(
                title: 'Pengajuan Ulang Verifikasi Perusahaan',
                message: "Perusahaan {$company->nama} telah memperbaiki data dan mengajukan ulang verifikasi.",
                url: "/admin/companies/{$company->id}",
                category: 'verification',
            ));
        });

        return redirect()->route('company.dashboard')
            ->with('status', 'Data perusahaan berhasil diperbarui dan diajukan ulang untuk verifikasi admin.');
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function saveCompanyProfileAndOptionalDoc(Company $company, array $validated, mixed $file): void
    {
        $storedDoc = null;
        if ($file !== null) {
            try {
                $storedDoc = $this->pdfUploadService->validateAndStore(
                    $file,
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

        $fields = collect($validated)->except(['legal_document', 'resubmit_notes'])->all();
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
    }

    public function downloadDocument(Request $request, int|string $id): Response
    {
        $document = CompanyDocument::with('company')->findOrFail($id);
        $user = $request->user();

        if (! $document->canBeAccessedBy($user)) {
            abort(403, 'Anda tidak berhak mengakses dokumen legalitas ini.');
        }

        if (! Storage::disk('local')->exists($document->path)) {
            abort(404, 'File dokumen legalitas tidak ditemukan.');
        }

        $inline = $request->boolean('inline');
        if ($user && $user->role === 'admin') {
            AdminActivityLog::record(
                $user,
                $inline ? 'view_company_document' : 'download_company_document',
                'company_document',
                $document->id,
                ($inline ? 'Melihat' : 'Mengunduh')." dokumen legalitas {$document->original_name} milik {$document->company?->nama}."
            );
        }

        $safeName = $this->pdfUploadService->sanitizeDisplayName($document->original_name);
        $disposition = ($inline ? 'inline' : 'attachment').'; filename="'.$safeName.'"';

        $content = Storage::disk('local')->get($document->path);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function createJob(Request $request): View
    {
        $this->requireCompany($request);

        return view('company.jobs-form', [
            'job' => null,
        ]);
    }

    public function storeJob(Request $request): RedirectResponse
    {
        $company = $this->requireCompany($request);
        $validated = $request->validate($this->jobService->rules());
        $this->jobService->createForCompany($company, $validated);

        return redirect()->route('company.dashboard')
            ->with('status', 'Lowongan baru berhasil dibuat.');
    }

    public function editJob(Request $request, int|string $id): View
    {
        $job = $this->requireOwnedJob($request, $id);

        return view('company.jobs-form', [
            'job' => $job,
        ]);
    }

    public function updateJob(Request $request, int|string $id): RedirectResponse
    {
        $job = $this->requireOwnedJob($request, $id);
        $validated = $request->validate($this->jobService->rules(isUpdate: true));
        $job->update($validated);

        return redirect()->route('company.dashboard')
            ->with('status', 'Lowongan berhasil diperbarui.');
    }

    public function destroyJob(Request $request, int|string $id): RedirectResponse
    {
        $job = $this->requireOwnedJob($request, $id);
        $job->delete();

        return redirect()->route('company.dashboard')
            ->with('status', 'Lowongan berhasil dihapus.');
    }

    public function jobApplications(Request $request, int|string $id): View
    {
        $job = $this->requireOwnedJob($request, $id);
        $filters = $request->only(['q', 'status']);

        $query = $job->applications()->with('user')->latest('id');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['q'])) {
            $keyword = trim((string) $filters['q']);
            $query->where(function ($sub) use ($keyword) {
                $sub->where('pesan', 'like', '%'.$keyword.'%')
                    ->orWhereHas('user', function ($userQuery) use ($keyword) {
                        $userQuery->where('name', 'like', '%'.$keyword.'%')
                            ->orWhere('email', 'like', '%'.$keyword.'%');
                    });
            });
        }

        $applications = $query->get();

        $pipeline = [
            Application::STATUS_DIKIRIM => $applications->where('status', Application::STATUS_DIKIRIM)->values(),
            Application::STATUS_DITINJAU => $applications->where('status', Application::STATUS_DITINJAU)->values(),
            Application::STATUS_DITERIMA => $applications->where('status', Application::STATUS_DITERIMA)->values(),
            Application::STATUS_DITOLAK => $applications->where('status', Application::STATUS_DITOLAK)->values(),
        ];

        return view('company.applications', [
            'job' => $job,
            'applications' => $applications,
            'pipeline' => $pipeline,
            'filters' => $filters,
        ]);
    }

    public function updateApplicationStatus(Request $request, int|string $id): RedirectResponse
    {
        $company = $this->requireCompany($request);
        $application = Application::with('job.company')->findOrFail($id);

        if ($application->job?->company_id !== $company->id) {
            abort(403, 'Anda tidak berhak mengubah status lamaran ini.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:DIKIRIM,DITINJAU,DITERIMA,DITOLAK,sent,reviewed,accepted,rejected'],
        ]);

        try {
            $updated = $this->applicationService->transitionStatus($application, $validated['status']);
        } catch (ApplicationRuleException $e) {
            return back()
                ->withErrors(['status' => $e->getMessage()])
                ->with('error', $e->getMessage());
        }

        return back()->with('status', 'Status lamaran diperbarui menjadi '.$updated->status.'.');
    }
}
