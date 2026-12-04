<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Job;
use App\Models\JobReport;
use App\Models\User;
use App\Notifications\KerjaYukNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WebJobController extends Controller
{
    /**
     * Display the job listing homepage with filter support.
     */
    public function index(Request $request): View
    {
        $filters = $request->only(['lokasi', 'tipe', 'q']);

        $jobs = Job::with('company')
            ->publiclyVisible()
            ->filter($filters)
            ->latest('id')
            ->get();

        $bookmarkedIds = [];
        if ($request->user() && $request->user()->role === 'pelamar') {
            $bookmarkedIds = $request->user()->bookmarkedJobs()->pluck('jobs.id')->all();
        }

        return view('jobs.index', [
            'jobs' => $jobs,
            'filters' => $filters,
            'bookmarkedIds' => $bookmarkedIds,
        ]);
    }

    /**
     * Display a single job posting detail page.
     */
    public function show(Request $request, int|string $id): View
    {
        $job = Job::with('company.user')->findOrFail($id);
        if (! $job->isVisibleTo($request->user())) {
            abort(404);
        }

        $existingApplication = null;
        $existingReport = null;
        $isBookmarked = false;
        if ($request->user() && $request->user()->role === 'pelamar') {
            $existingApplication = Application::where('job_id', $job->id)
                ->where('user_id', $request->user()->id)
                ->first();
            $existingReport = JobReport::where('job_id', $job->id)
                ->where('user_id', $request->user()->id)
                ->first();
            $isBookmarked = $request->user()->bookmarkedJobs()->where('job_id', $job->id)->exists();
        }

        return view('jobs.show', [
            'job' => $job,
            'existingApplication' => $existingApplication,
            'existingReport' => $existingReport,
            'isBookmarked' => $isBookmarked,
        ]);
    }

    public function report(Request $request, int|string $id): RedirectResponse
    {
        $user = $request->user();
        if (! $user || $user->role !== 'pelamar') {
            abort(403, 'Hanya akun pelamar yang dapat melaporkan lowongan.');
        }

        $job = Job::with('company')->findOrFail($id);
        if (! $job->isVisibleTo($user)) {
            abort(404);
        }

        if (JobReport::where('job_id', $job->id)->where('user_id', $user->id)->exists()) {
            return back()->with('error', 'Kamu sudah melaporkan lowongan ini sebelumnya.');
        }

        $validated = $request->validate([
            'reason' => ['required', Rule::in(array_keys(JobReport::REASONS))],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        JobReport::create([
            'job_id' => $job->id,
            'user_id' => $user->id,
            'reason' => $validated['reason'],
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'status' => JobReport::STATUS_BARU,
        ]);

        User::where('role', 'admin')->get()->each(function (User $admin) use ($job, $user) {
            $admin->notify(new KerjaYukNotification(
                title: 'Laporan Lowongan Baru',
                message: "Pelamar {$user->name} melaporkan lowongan '{$job->judul}'.",
                url: route('admin.reports.index', [], false),
                category: 'moderation',
            ));
        });

        return back()->with('status', 'Laporanmu berhasil dikirim dan akan segera ditinjau admin.');
    }
}
