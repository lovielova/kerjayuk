<?php

namespace App\Http\Controllers;

use App\Exceptions\ApplicationRuleException;
use App\Models\Application;
use App\Models\Company;
use App\Models\Job;
use App\Services\ApplicationService;
use App\Services\JobService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebCompanyController extends Controller
{
    public function __construct(
        private readonly JobService $jobService,
        private readonly ApplicationService $applicationService,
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

        return view('company.profile-edit', [
            'company' => $company,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $company = $this->requireCompany($request);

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

        return redirect()->route('company.dashboard')
            ->with('status', 'Profil perusahaan berhasil diperbarui.');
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
