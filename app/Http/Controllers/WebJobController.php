<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Job;
use Illuminate\Http\Request;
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
            ->filter($filters)
            ->latest('id')
            ->get();

        return view('jobs.index', [
            'jobs' => $jobs,
            'filters' => $filters,
        ]);
    }

    /**
     * Display a single job posting detail page.
     */
    public function show(Request $request, int|string $id): View
    {
        $job = Job::with('company')->findOrFail($id);

        $existingApplication = null;
        if ($request->user() && $request->user()->role === 'pelamar') {
            $existingApplication = Application::where('job_id', $job->id)
                ->where('user_id', $request->user()->id)
                ->first();
        }

        return view('jobs.show', [
            'job' => $job,
            'existingApplication' => $existingApplication,
        ]);
    }
}
