<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Job;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebPelamarDashboardController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        if ($user->role !== 'pelamar') {
            abort(403, 'Hanya akun pelamar yang dapat mengakses dashboard pelamar.');
        }

        $applications = Application::with('job.company')
            ->where('user_id', $user->id)
            ->latest('id')
            ->get();

        $statusCounts = [
            Application::STATUS_DIKIRIM => $applications->where('status', Application::STATUS_DIKIRIM)->count(),
            Application::STATUS_DITINJAU => $applications->where('status', Application::STATUS_DITINJAU)->count(),
            Application::STATUS_DITERIMA => $applications->where('status', Application::STATUS_DITERIMA)->count(),
            Application::STATUS_DITOLAK => $applications->where('status', Application::STATUS_DITOLAK)->count(),
        ];

        $bookmarkedJobs = $user->bookmarkedJobs()
            ->with('company')
            ->latest('job_bookmarks.id')
            ->get();

        $appliedJobIds = $applications->pluck('job_id')->all();

        $recommendedJobs = Job::with('company')
            ->publiclyVisible()
            ->where('status', 'buka')
            ->where('deadline', '>', now())
            ->when(! empty($appliedJobIds), fn ($q) => $q->whereNotIn('id', $appliedJobIds))
            ->latest('id')
            ->take(4)
            ->get();

        return view('pelamar.dashboard', [
            'user' => $user,
            'applications' => $applications,
            'statusCounts' => $statusCounts,
            'bookmarkedJobs' => $bookmarkedJobs,
            'recommendedJobs' => $recommendedJobs,
            'completion' => $user->profileCompletionPercentage(),
        ]);
    }

    public function toggleBookmark(Request $request, int|string $id): RedirectResponse
    {
        $user = $request->user();
        if ($user->role !== 'pelamar') {
            abort(403, 'Hanya akun pelamar yang dapat menyimpan lowongan.');
        }

        $job = Job::findOrFail($id);

        if ($user->bookmarkedJobs()->where('job_id', $job->id)->exists()) {
            $user->bookmarkedJobs()->detach($job->id);

            return back()->with('status', 'Lowongan dihapus dari daftar simpan.');
        }

        $user->bookmarkedJobs()->attach($job->id);

        return back()->with('status', 'Lowongan disimpan ke daftar bookmark kamu.');
    }
}
