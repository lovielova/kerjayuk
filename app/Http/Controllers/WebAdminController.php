<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\Application;
use App\Models\Company;
use App\Models\CompanyVerificationEvent;
use App\Models\Job;
use App\Models\JobReport;
use App\Models\User;
use App\Notifications\KerjaYukNotification;
use App\Services\CompanyVerificationChecklistService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WebAdminController extends Controller
{
    public function __construct(
        private readonly CompanyVerificationChecklistService $checklistService,
    ) {
    }

    private function requireAdmin(Request $request): User
    {
        $user = $request->user();
        if (! $user || $user->role !== 'admin') {
            abort(403, 'Hanya admin yang dapat mengakses halaman ini.');
        }

        return $user;
    }

    public function dashboard(Request $request): View
    {
        $this->requireAdmin($request);

        $pendingQueue = Company::with('user')
            ->whereIn('verification_status', [Company::VERIFICATION_PENDING, Company::VERIFICATION_REVISION])
            ->oldest('created_at')
            ->take(5)
            ->get();

        $logs = AdminActivityLog::with('admin')->latest('id')->take(10)->get();

        $dailyUsers = $this->buildDailySeries(User::class, 14);
        $dailyApplications = $this->buildDailySeries(Application::class, 14);

        return view('admin.dashboard', [
            'stats' => [
                'pelamar' => User::where('role', 'pelamar')->count(),
                'perusahaan' => Company::count(),
                'verified_companies' => Company::where('verification_status', Company::VERIFICATION_VERIFIED)->count(),
                'lowongan' => Job::count(),
                'lamaran' => Application::count(),
                'pending' => Company::where('verification_status', Company::VERIFICATION_PENDING)->count(),
                'revision' => Company::where('verification_status', Company::VERIFICATION_REVISION)->count(),
            ],
            'pendingQueue' => $pendingQueue,
            'logs' => $logs,
            'dailyUsers' => $dailyUsers,
            'dailyApplications' => $dailyApplications,
        ]);
    }

    public function verifications(Request $request): View
    {
        $this->requireAdmin($request);

        $status = (string) $request->query('status', Company::VERIFICATION_PENDING);
        $allowedStatuses = ['all', Company::VERIFICATION_PENDING, Company::VERIFICATION_REVISION, Company::VERIFICATION_VERIFIED, Company::VERIFICATION_REJECTED];
        if (! in_array($status, $allowedStatuses, true)) {
            $status = Company::VERIFICATION_PENDING;
        }

        $q = trim((string) $request->query('q', ''));

        $counts = [
            'all' => Company::count(),
            Company::VERIFICATION_PENDING => Company::where('verification_status', Company::VERIFICATION_PENDING)->count(),
            Company::VERIFICATION_REVISION => Company::where('verification_status', Company::VERIFICATION_REVISION)->count(),
            Company::VERIFICATION_VERIFIED => Company::where('verification_status', Company::VERIFICATION_VERIFIED)->count(),
            Company::VERIFICATION_REJECTED => Company::where('verification_status', Company::VERIFICATION_REJECTED)->count(),
        ];

        $query = Company::with(['user', 'latestDocument'])
            ->when($status !== 'all', fn ($builder) => $builder->where('verification_status', $status))
            ->when($q !== '', function ($builder) use ($q) {
                $builder->where(function ($sub) use ($q) {
                    $sub->where('nama', 'like', '%'.$q.'%')
                        ->orWhere('nib', 'like', '%'.$q.'%')
                        ->orWhere('lokasi', 'like', '%'.$q.'%')
                        ->orWhereHas('user', fn ($uq) => $uq->where('email', 'like', '%'.$q.'%'));
                });
            });

        if (in_array($status, [Company::VERIFICATION_PENDING, Company::VERIFICATION_REVISION], true)) {
            $query->oldest('created_at');
        } else {
            $query->latest('id');
        }

        $companies = $query->paginate(10)->withQueryString();

        return view('admin.verifications', [
            'companies' => $companies,
            'status' => $status,
            'counts' => $counts,
            'search' => $q,
        ]);
    }

    public function companies(Request $request): View
    {
        $this->requireAdmin($request);

        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $companies = Company::with('user')
            ->withCount('jobs')
            ->when($status !== '' && in_array($status, [
                Company::VERIFICATION_PENDING,
                Company::VERIFICATION_REVISION,
                Company::VERIFICATION_VERIFIED,
                Company::VERIFICATION_REJECTED,
            ], true), fn ($builder) => $builder->where('verification_status', $status))
            ->when($q !== '', function ($builder) use ($q) {
                $builder->where(function ($sub) use ($q) {
                    $sub->where('nama', 'like', '%'.$q.'%')
                        ->orWhere('nib', 'like', '%'.$q.'%')
                        ->orWhere('lokasi', 'like', '%'.$q.'%')
                        ->orWhere('industri', 'like', '%'.$q.'%')
                        ->orWhereHas('user', fn ($uq) => $uq->where('email', 'like', '%'.$q.'%'));
                });
            })
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.companies', [
            'companies' => $companies,
            'search' => $q,
            'status' => $status,
        ]);
    }

    public function exportCompaniesCsv(Request $request): StreamedResponse
    {
        $admin = $this->requireAdmin($request);

        AdminActivityLog::record(
            $admin,
            'export_companies_csv',
            Company::class,
            null,
            'Mengunduh ekspor CSV daftar perusahaan.'
        );

        $filename = 'kerjayuk-perusahaan-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'ID',
                'Nama Perusahaan',
                'NIB',
                'Industri',
                'Lokasi',
                'Website',
                'Nama PIC',
                'Email PIC',
                'Status Verifikasi',
                'Jumlah Lowongan',
                'Tanggal Daftar',
            ]);

            Company::with('user')
                ->withCount('jobs')
                ->orderBy('id')
                ->chunk(200, function ($rows) use ($handle) {
                    foreach ($rows as $company) {
                        fputcsv($handle, [
                            $company->id,
                            $this->csvSafe($company->nama),
                            $this->csvSafe((string) $company->nib),
                            $this->csvSafe((string) $company->industri),
                            $this->csvSafe((string) $company->lokasi),
                            $this->csvSafe((string) $company->website),
                            $this->csvSafe((string) ($company->pic_nama ?: $company->user?->name)),
                            $this->csvSafe((string) $company->user?->email),
                            $company->verification_status,
                            $company->jobs_count,
                            $company->created_at?->format('Y-m-d H:i:s'),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function showCompany(Request $request, int|string $id): View
    {
        $this->requireAdmin($request);

        $company = Company::with([
            'user',
            'documents',
            'verificationEvents.admin',
            'jobs' => fn ($query) => $query->withCount('applications')->latest('id'),
        ])->findOrFail($id);

        $checklist = $this->checklistService->evaluate($company);
        $documentAvailability = $company->documents->mapWithKeys(function ($doc) {
            return [$doc->id => Storage::disk('local')->exists($doc->path)];
        });

        return view('admin.company-show', [
            'company' => $company,
            'checklist' => $checklist,
            'documentAvailability' => $documentAvailability,
        ]);
    }

    public function updateCompanyInternalNotes(Request $request, int|string $id): RedirectResponse
    {
        $admin = $this->requireAdmin($request);
        $company = Company::findOrFail($id);

        $validated = $request->validate([
            'admin_internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $company->update([
            'admin_internal_notes' => $validated['admin_internal_notes'] ?? null,
        ]);

        AdminActivityLog::record(
            $admin,
            'update_company_internal_notes',
            Company::class,
            $company->id,
            "Memperbarui catatan internal admin untuk {$company->nama}"
        );

        return back()->with('status', 'Catatan internal admin berhasil disimpan.');
    }

    public function verifyCompany(Request $request, int|string $id): RedirectResponse
    {
        $admin = $this->requireAdmin($request);
        $company = Company::with('user')->findOrFail($id);

        $validated = $request->validate([
            'decision' => ['required', 'in:verified,rejected,revision,revoked'],
            'rejection_reason' => ['required_if:decision,rejected,revision,revoked', 'nullable', 'string', 'max:1000'],
        ], [
            'rejection_reason.required_if' => 'Alasan atau catatan wajib diisi untuk keputusan ini.',
        ]);

        $decision = $validated['decision'];
        $reason = trim((string) ($validated['rejection_reason'] ?? ''));

        if ($decision === Company::VERIFICATION_VERIFIED) {
            $company->update([
                'verification_status' => Company::VERIFICATION_VERIFIED,
                'rejection_reason' => null,
                'verified_at' => now(),
            ]);
            $eventAction = CompanyVerificationEvent::ACTION_APPROVED;
            $logAction = 'verify_company_approved';
            $logDetail = "Menyetujui verifikasi {$company->nama}";
            $notifTitle = 'Perusahaan Terverifikasi';
            $notifMessage = "Selamat! Perusahaan {$company->nama} sudah terverifikasi. Lowonganmu kini tampil publik.";
        } elseif ($decision === Company::VERIFICATION_REVISION) {
            $company->update([
                'verification_status' => Company::VERIFICATION_REVISION,
                'rejection_reason' => $reason,
                'verified_at' => null,
            ]);
            $eventAction = CompanyVerificationEvent::ACTION_REVISION_REQUESTED;
            $logAction = 'verify_company_revision';
            $logDetail = "Meminta perbaikan data {$company->nama}: {$reason}";
            $notifTitle = 'Permintaan Perbaikan Data Perusahaan';
            $notifMessage = "Admin meminta perbaikan data verifikasi {$company->nama}: {$reason}";
        } elseif ($decision === 'revoked') {
            $company->update([
                'verification_status' => Company::VERIFICATION_REJECTED,
                'rejection_reason' => $reason,
                'verified_at' => null,
            ]);
            $eventAction = CompanyVerificationEvent::ACTION_REVOKED;
            $logAction = 'verify_company_revoked';
            $logDetail = "Mencabut verifikasi {$company->nama}: {$reason}";
            $notifTitle = 'Verifikasi Perusahaan Dicabut';
            $notifMessage = "Verifikasi perusahaan {$company->nama} dicabut oleh admin: {$reason}. Lowongan sementara disembunyikan dari publik.";
        } else {
            $company->update([
                'verification_status' => Company::VERIFICATION_REJECTED,
                'rejection_reason' => $reason,
                'verified_at' => null,
            ]);
            $eventAction = CompanyVerificationEvent::ACTION_REJECTED;
            $logAction = 'verify_company_rejected';
            $logDetail = "Menolak verifikasi {$company->nama}: {$reason}";
            $notifTitle = 'Verifikasi Perusahaan Ditolak';
            $notifMessage = "Verifikasi {$company->nama} ditolak: {$reason}";
        }

        CompanyVerificationEvent::create([
            'company_id' => $company->id,
            'admin_id' => $admin->id,
            'action' => $eventAction,
            'notes' => $reason !== '' ? $reason : 'Perusahaan dinyatakan lolos verifikasi.',
        ]);

        AdminActivityLog::record(
            $admin,
            $logAction,
            Company::class,
            $company->id,
            $logDetail
        );

        if ($company->user) {
            $company->user->notify(new KerjaYukNotification(
                title: $notifTitle,
                message: $notifMessage,
                url: route('company.dashboard', [], false),
                category: 'verification',
            ));
        }

        return back()->with('status', 'Status verifikasi perusahaan berhasil diperbarui.');
    }

    public function users(Request $request): View
    {
        $this->requireAdmin($request);

        $q = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');
        $active = (string) $request->query('active', '');

        $users = User::with('company')
            ->when($q !== '', function ($builder) use ($q) {
                $builder->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', '%'.$q.'%')
                        ->orWhere('email', 'like', '%'.$q.'%');
                });
            })
            ->when($role !== '' && in_array($role, ['pelamar', 'perusahaan', 'admin'], true), fn ($b) => $b->where('role', $role))
            ->when($active !== '' && in_array($active, ['1', '0'], true), fn ($b) => $b->where('is_active', $active === '1'))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'search' => $q,
            'role' => $role,
            'active' => $active,
        ]);
    }

    public function exportUsersCsv(Request $request): StreamedResponse
    {
        $admin = $this->requireAdmin($request);

        AdminActivityLog::record(
            $admin,
            'export_users_csv',
            User::class,
            null,
            'Mengunduh ekspor CSV daftar pengguna.'
        );

        $filename = 'kerjayuk-pengguna-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'ID',
                'Nama',
                'Email',
                'Role',
                'Status Aktif',
                'Kota/Kampus/Perusahaan',
                'Tanggal Daftar',
            ]);

            User::with('company')->orderBy('id')->chunk(200, function ($rows) use ($handle) {
                foreach ($rows as $user) {
                    $affiliation = $user->role === 'perusahaan'
                        ? ($user->company?->nama ?? '-')
                        : ($user->kampus ?: ($user->kota ?: '-'));

                    fputcsv($handle, [
                        $user->id,
                        $this->csvSafe($user->name),
                        $this->csvSafe($user->email),
                        $user->role,
                        $user->is_active ? 'Aktif' : 'Nonaktif',
                        $this->csvSafe((string) $affiliation),
                        $user->created_at?->format('Y-m-d H:i:s'),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function showUser(Request $request, int|string $id): View
    {
        $this->requireAdmin($request);
        $targetUser = User::with(['company', 'applications.job'])->findOrFail($id);

        return view('admin.user-show', [
            'targetUser' => $targetUser,
        ]);
    }

    public function toggleUserActive(Request $request, int|string $id): RedirectResponse
    {
        $admin = $this->requireAdmin($request);
        $targetUser = User::findOrFail($id);

        if ($targetUser->id === $admin->id) {
            return back()->with('error', 'Admin tidak dapat menonaktifkan akun sendiri.');
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $nextActive = ! $targetUser->is_active;
        $targetUser->update(['is_active' => $nextActive]);

        if (! $nextActive) {
            $targetUser->tokens()->delete();
        }

        $reason = trim((string) ($validated['reason'] ?? ''));
        $detail = ($nextActive ? 'Mengaktifkan' : 'Menonaktifkan')." akun {$targetUser->email}".($reason !== '' ? " ({$reason})" : '');

        AdminActivityLog::record(
            $admin,
            $nextActive ? 'activate_user' : 'deactivate_user',
            User::class,
            $targetUser->id,
            $detail
        );

        $targetUser->notify(new KerjaYukNotification(
            title: $nextActive ? 'Akun Diaktifkan Kembali' : 'Akun Dinonaktifkan',
            message: $nextActive
                ? 'Akun KerjaYuk kamu telah diaktifkan kembali oleh admin.'
                : 'Akun KerjaYuk kamu dinonaktifkan oleh admin.'.($reason !== '' ? " Alasan: {$reason}" : ''),
            url: '/',
            category: 'system',
        ));

        return back()->with('status', 'Status aktif pengguna diperbarui.');
    }

    public function jobs(Request $request): View
    {
        $this->requireAdmin($request);

        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $visibility = (string) $request->query('visibility', '');

        $jobs = Job::with('company.user')
            ->withCount('applications')
            ->when($q !== '', function ($builder) use ($q) {
                $builder->where(function ($sub) use ($q) {
                    $sub->where('judul', 'like', '%'.$q.'%')
                        ->orWhere('lokasi', 'like', '%'.$q.'%')
                        ->orWhereHas('company', fn ($cq) => $cq->where('nama', 'like', '%'.$q.'%'));
                });
            })
            ->when($status !== '' && in_array($status, ['buka', 'tutup'], true), fn ($b) => $b->where('status', $status))
            ->when($visibility === 'hidden', fn ($b) => $b->where('is_hidden', true))
            ->when($visibility === 'visible', fn ($b) => $b->where('is_hidden', false))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.jobs', [
            'jobs' => $jobs,
            'search' => $q,
            'status' => $status,
            'visibility' => $visibility,
        ]);
    }

    public function moderateJob(Request $request, int|string $id): RedirectResponse
    {
        $admin = $this->requireAdmin($request);
        $job = Job::with('company.user')->findOrFail($id);

        $validated = $request->validate([
            'action' => ['required', 'in:hide,unhide,force_close'],
            'moderation_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $reason = trim((string) ($validated['moderation_reason'] ?? ''));

        if ($validated['action'] === 'hide') {
            $job->update(['is_hidden' => true, 'moderation_reason' => $reason !== '' ? $reason : null]);
            $detail = "Menyembunyikan lowongan '{$job->judul}'".($reason !== '' ? " ({$reason})" : '');
        } elseif ($validated['action'] === 'unhide') {
            $job->update(['is_hidden' => false, 'moderation_reason' => null]);
            $detail = "Menampilkan kembali lowongan '{$job->judul}'".($reason !== '' ? " ({$reason})" : '');
        } else {
            $job->update(['status' => 'tutup', 'moderation_reason' => $reason !== '' ? $reason : null]);
            $detail = "Menutup paksa lowongan '{$job->judul}'".($reason !== '' ? " ({$reason})" : '');
        }

        AdminActivityLog::record(
            $admin,
            'moderate_job_'.$validated['action'],
            Job::class,
            $job->id,
            $detail
        );

        if ($job->company?->user) {
            $notifTitle = match ($validated['action']) {
                'hide' => 'Lowongan Disembunyikan Admin',
                'unhide' => 'Lowongan Dipulihkan Admin',
                default => 'Lowongan Ditutup Paksa Admin',
            };
            $job->company->user->notify(new KerjaYukNotification(
                title: $notifTitle,
                message: $detail,
                url: route('company.dashboard', [], false),
                category: 'moderation',
            ));
        }

        return back()->with('status', 'Moderasi lowongan berhasil diterapkan.');
    }

    public function reports(Request $request): View
    {
        $this->requireAdmin($request);

        $status = (string) $request->query('status', 'all');
        $allowedStatuses = ['all', JobReport::STATUS_BARU, JobReport::STATUS_DITINJAU, JobReport::STATUS_SELESAI];
        if (! in_array($status, $allowedStatuses, true)) {
            $status = 'all';
        }

        $counts = [
            'all' => JobReport::count(),
            JobReport::STATUS_BARU => JobReport::where('status', JobReport::STATUS_BARU)->count(),
            JobReport::STATUS_DITINJAU => JobReport::where('status', JobReport::STATUS_DITINJAU)->count(),
            JobReport::STATUS_SELESAI => JobReport::where('status', JobReport::STATUS_SELESAI)->count(),
        ];

        $reports = JobReport::with(['job.company', 'reporter', 'resolver'])
            ->when($status !== 'all', fn ($b) => $b->where('status', $status))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.reports', [
            'reports' => $reports,
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    public function resolveReport(Request $request, int|string $id): RedirectResponse
    {
        $admin = $this->requireAdmin($request);
        $report = JobReport::with(['job.company.user', 'reporter'])->findOrFail($id);

        $validated = $request->validate([
            'action' => ['required', 'in:review,hide_job,force_close_job,resolve'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $action = $validated['action'];
        $notes = trim((string) ($validated['admin_notes'] ?? ''));
        $job = $report->job;

        if ($action === 'review') {
            $report->update([
                'status' => JobReport::STATUS_DITINJAU,
                'admin_notes' => $notes !== '' ? $notes : $report->admin_notes,
            ]);
            $logDetail = "Menandai laporan #{$report->id} sebagai Ditinjau.";
        } else {
            if ($job && $action === 'hide_job') {
                $job->update([
                    'is_hidden' => true,
                    'moderation_reason' => $notes !== '' ? $notes : 'Disembunyikan berdasarkan laporan pelamar.',
                ]);
                $logDetail = "Menyembunyikan lowongan '{$job->judul}' dari laporan #{$report->id}.";
            } elseif ($job && $action === 'force_close_job') {
                $job->update([
                    'status' => 'tutup',
                    'moderation_reason' => $notes !== '' ? $notes : 'Ditutup paksa berdasarkan laporan pelamar.',
                ]);
                $logDetail = "Menutup paksa lowongan '{$job->judul}' dari laporan #{$report->id}.";
            } else {
                $logDetail = "Menyelesaikan laporan #{$report->id}".($notes !== '' ? " ({$notes})" : '').'.';
            }

            $report->update([
                'status' => JobReport::STATUS_SELESAI,
                'admin_notes' => $notes !== '' ? $notes : $report->admin_notes,
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]);

            if ($job && $job->company?->user && in_array($action, ['hide_job', 'force_close_job'], true)) {
                $job->company->user->notify(new KerjaYukNotification(
                    title: 'Tindak Lanjut Laporan Lowongan',
                    message: $logDetail,
                    url: route('company.dashboard', [], false),
                    category: 'moderation',
                ));
            }
        }

        AdminActivityLog::record(
            $admin,
            'report_'.$action,
            JobReport::class,
            $report->id,
            $logDetail
        );

        return back()->with('status', 'Laporan lowongan berhasil diproses.');
    }

    public function logs(Request $request): View
    {
        $this->requireAdmin($request);

        $adminId = (string) $request->query('admin_id', '');
        $action = trim((string) $request->query('action', ''));
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $logs = AdminActivityLog::with('admin')
            ->when($adminId !== '', fn ($b) => $b->where('admin_id', (int) $adminId))
            ->when($action !== '', fn ($b) => $b->where('action', 'like', '%'.$action.'%'))
            ->when($dateFrom !== '', fn ($b) => $b->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($b) => $b->whereDate('created_at', '<=', $dateTo))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $admins = User::where('role', 'admin')->orderBy('name')->get(['id', 'name', 'email']);
        $distinctActions = AdminActivityLog::select('action')->distinct()->orderBy('action')->pluck('action');

        return view('admin.logs', [
            'logs' => $logs,
            'admins' => $admins,
            'distinctActions' => $distinctActions,
            'filters' => [
                'admin_id' => $adminId,
                'action' => $action,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function editSettings(Request $request): View
    {
        $admin = $this->requireAdmin($request);

        return view('admin.settings', [
            'admin' => $admin,
        ]);
    }

    public function updateSettingsProfile(Request $request): RedirectResponse
    {
        $admin = $this->requireAdmin($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->id)],
        ]);

        $admin->update($validated);

        AdminActivityLog::record(
            $admin,
            'update_admin_profile',
            User::class,
            $admin->id,
            'Memperbarui profil administrator.'
        );

        return back()->with('status', 'Profil administrator berhasil diperbarui.');
    }

    public function updateSettingsPassword(Request $request): RedirectResponse
    {
        $admin = $this->requireAdmin($request);

        $validated = $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $admin->update([
            'password' => $validated['password'],
        ]);

        AdminActivityLog::record(
            $admin,
            'update_admin_password',
            User::class,
            $admin->id,
            'Mengganti password administrator.'
        );

        return back()->with('status', 'Password administrator berhasil diperbarui.');
    }

    /**
     * Build 14-day daily counts for lightweight SVG/CSS charts.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelClass
     * @return array{days: list<array{label: string, date: string, count: int}>, max: int, total: int}
     */
    private function buildDailySeries(string $modelClass, int $daysCount): array
    {
        $start = Carbon::now()->subDays($daysCount - 1)->startOfDay();
        $rows = $modelClass::where('created_at', '>=', $start)->get(['id', 'created_at']);

        $grouped = $rows->groupBy(fn ($item) => $item->created_at?->format('Y-m-d'));

        $days = [];
        $max = 1;
        $total = 0;

        for ($i = 0; $i < $daysCount; $i++) {
            $day = $start->copy()->addDays($i);
            $key = $day->format('Y-m-d');
            $count = isset($grouped[$key]) ? $grouped[$key]->count() : 0;
            if ($count > $max) {
                $max = $count;
            }
            $total += $count;

            $days[] = [
                'label' => $day->format('d/m'),
                'date' => $key,
                'count' => $count,
            ];
        }

        return [
            'days' => $days,
            'max' => $max,
            'total' => $total,
        ];
    }

    private function csvSafe(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
