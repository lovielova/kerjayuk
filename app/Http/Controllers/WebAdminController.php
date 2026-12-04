<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\Application;
use App\Models\Company;
use App\Models\CompanyVerificationEvent;
use App\Models\Job;
use App\Models\User;
use App\Notifications\KerjaYukNotification;
use App\Services\CompanyVerificationChecklistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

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

        $userSearch = trim((string) $request->query('user_q', ''));
        $jobSearch = trim((string) $request->query('job_q', ''));

        $pendingCompanies = Company::with('user')
            ->where('verification_status', Company::VERIFICATION_PENDING)
            ->latest('id')
            ->get();

        $allCompanies = Company::with('user')->latest('id')->get();

        $users = User::query()
            ->when($userSearch !== '', function ($query) use ($userSearch) {
                $query->where(function ($sub) use ($userSearch) {
                    $sub->where('name', 'like', '%'.$userSearch.'%')
                        ->orWhere('email', 'like', '%'.$userSearch.'%')
                        ->orWhere('role', 'like', '%'.$userSearch.'%');
                });
            })
            ->latest('id')
            ->get();

        $jobs = Job::with('company.user')
            ->when($jobSearch !== '', function ($query) use ($jobSearch) {
                $query->where(function ($sub) use ($jobSearch) {
                    $sub->where('judul', 'like', '%'.$jobSearch.'%')
                        ->orWhere('lokasi', 'like', '%'.$jobSearch.'%');
                });
            })
            ->latest('id')
            ->get();

        $logs = AdminActivityLog::with('admin')->latest('id')->take(25)->get();

        return view('admin.dashboard', [
            'stats' => [
                'pelamar' => User::where('role', 'pelamar')->count(),
                'perusahaan' => Company::count(),
                'lowongan' => Job::count(),
                'lamaran' => Application::count(),
                'pending' => $pendingCompanies->count(),
            ],
            'pendingCompanies' => $pendingCompanies,
            'allCompanies' => $allCompanies,
            'users' => $users,
            'jobs' => $jobs,
            'logs' => $logs,
            'userSearch' => $userSearch,
            'jobSearch' => $jobSearch,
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

    public function toggleUserActive(Request $request, int|string $id): RedirectResponse
    {
        $admin = $this->requireAdmin($request);
        $targetUser = User::findOrFail($id);

        if ($targetUser->id === $admin->id) {
            return back()->with('error', 'Admin tidak dapat menonaktifkan akun sendiri.');
        }

        $nextActive = ! $targetUser->is_active;
        $targetUser->update(['is_active' => $nextActive]);

        if (! $nextActive) {
            $targetUser->tokens()->delete();
        }

        AdminActivityLog::record(
            $admin,
            $nextActive ? 'activate_user' : 'deactivate_user',
            User::class,
            $targetUser->id,
            ($nextActive ? 'Mengaktifkan' : 'Menonaktifkan')." akun {$targetUser->email}"
        );

        return back()->with('status', 'Status aktif pengguna diperbarui.');
    }

    public function moderateJob(Request $request, int|string $id): RedirectResponse
    {
        $admin = $this->requireAdmin($request);
        $job = Job::with('company')->findOrFail($id);

        $validated = $request->validate([
            'action' => ['required', 'in:hide,unhide,force_close'],
            'moderation_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $reason = $validated['moderation_reason'] ?? null;

        if ($validated['action'] === 'hide') {
            $job->update(['is_hidden' => true, 'moderation_reason' => $reason]);
            $detail = "Menyembunyikan lowongan '{$job->judul}'".($reason ? " ({$reason})" : '');
        } elseif ($validated['action'] === 'unhide') {
            $job->update(['is_hidden' => false, 'moderation_reason' => null]);
            $detail = "Menampilkan kembali lowongan '{$job->judul}'";
        } else {
            $job->update(['status' => 'tutup', 'moderation_reason' => $reason]);
            $detail = "Menutup paksa lowongan '{$job->judul}'".($reason ? " ({$reason})" : '');
        }

        AdminActivityLog::record(
            $admin,
            'moderate_job_'.$validated['action'],
            Job::class,
            $job->id,
            $detail
        );

        return back()->with('status', 'Moderasi lowongan berhasil diterapkan.');
    }
}
