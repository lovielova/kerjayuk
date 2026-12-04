<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\Application;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use App\Notifications\KerjaYukNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebAdminController extends Controller
{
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

    public function verifyCompany(Request $request, int|string $id): RedirectResponse
    {
        $admin = $this->requireAdmin($request);
        $company = Company::with('user')->findOrFail($id);

        $validated = $request->validate([
            'decision' => ['required', 'in:verified,rejected'],
            'rejection_reason' => ['required_if:decision,rejected', 'nullable', 'string', 'max:500'],
        ]);

        $isApproved = $validated['decision'] === Company::VERIFICATION_VERIFIED;

        $company->update([
            'verification_status' => $validated['decision'],
            'rejection_reason' => $isApproved ? null : $validated['rejection_reason'],
            'verified_at' => $isApproved ? now() : null,
        ]);

        AdminActivityLog::record(
            $admin,
            $isApproved ? 'verify_company_approved' : 'verify_company_rejected',
            Company::class,
            $company->id,
            $isApproved
                ? "Menyetujui verifikasi {$company->nama}"
                : "Menolak verifikasi {$company->nama}: {$validated['rejection_reason']}"
        );

        if ($company->user) {
            $company->user->notify(new KerjaYukNotification(
                title: $isApproved ? 'Perusahaan Terverifikasi' : 'Verifikasi Perusahaan Ditolak',
                message: $isApproved
                    ? "Selamat! Perusahaan {$company->nama} sudah terverifikasi. Lowonganmu kini tampil publik."
                    : "Verifikasi {$company->nama} ditolak: {$validated['rejection_reason']}",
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
