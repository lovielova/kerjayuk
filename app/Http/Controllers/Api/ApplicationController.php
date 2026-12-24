<?php

namespace App\Http\Controllers\Api;

use App\Services\CvStorage;
use Illuminate\Http\RedirectResponse;
use App\Exceptions\ApplicationRuleException;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Job;
use App\Services\ApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    public function __construct(private readonly ApplicationService $applicationService)
    {
    }

    /**
     * Apply to a job posting with a PDF CV upload following exact validation order.
     */
    public function apply(Request $request, int|string $id): JsonResponse
    {
        try {
            $application = $this->applicationService->apply(
                $request->user(),
                $id,
                $request->file('cv'),
                $request->input('pesan'),
            );
        } catch (ApplicationRuleException $e) {
            $payload = ['message' => $e->getMessage()];
            if ($e->errors !== []) {
                $payload['errors'] = $e->errors;
            }

            return response()->json($payload, $e->statusCode);
        }

        return response()->json([
            'data' => $application->load('job.company'),
        ], 201);
    }

    /**
     * List applications submitted by the authenticated applicant.
     */
    public function myApplications(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'pelamar') {
            return response()->json([
                'message' => 'Hanya akun pelamar yang dapat mengakses daftar lamaran ini.',
            ], 403);
        }

        $applications = Application::with('job.company')
            ->where('user_id', $user->id)
            ->latest('id')
            ->get();

        return response()->json([
            'data' => $applications,
        ], 200);
    }

    /**
     * List applications for a job owned by the authenticated company.
     */
    public function jobApplications(Request $request, int|string $id): JsonResponse
    {
        $job = Job::with('company')->find($id);

        if (! $job) {
            return response()->json([
                'message' => 'Lowongan tidak ditemukan.',
            ], 404);
        }

        $user = $request->user();
        if ($user->role !== 'perusahaan' || $job->company?->user_id !== $user->id) {
            return response()->json([
                'message' => 'Anda tidak berhak melihat daftar lamaran ini.',
            ], 403);
        }

        $applications = $job->applications()->with('user')->latest('id')->get();

        return response()->json([
            'data' => $applications,
        ], 200);
    }

    /**
     * Advance an application's status by one allowed step.
     */
    public function updateStatus(Request $request, int|string $id): JsonResponse
    {
        $application = Application::with('job.company')->find($id);

        if (! $application) {
            return response()->json([
                'message' => 'Lamaran tidak ditemukan.',
            ], 404);
        }

        $user = $request->user();
        if ($user->role !== 'perusahaan' || $application->job?->company?->user_id !== $user->id) {
            return response()->json([
                'message' => 'Anda tidak berhak mengubah status lamaran ini.',
            ], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:DIKIRIM,DITINJAU,DITERIMA,DITOLAK,sent,reviewed,accepted,rejected'],
        ]);

        try {
            $updated = $this->applicationService->transitionStatus($application, $validated['status']);
        } catch (ApplicationRuleException $e) {
            return response()->json(['message' => $e->getMessage()], $e->statusCode);
        }

        return response()->json([
            'data' => $updated,
        ], 200);
    }

    /**
     * Download the applicant's CV file (only owning company or the applicant).
     */
        public function downloadCv(Request $request, int|string $id): StreamedResponse|RedirectResponse|JsonResponse
    {
        $application = Application::with('job.company')->find($id);

        if (! $application) {
            return response()->json([
                'message' => 'Lamaran tidak ditemukan.',
            ], 404);
        }

        if (! $this->applicationService->canAccessCv($request->user(), $application)) {
            return response()->json([
                'message' => 'Anda tidak berhak mengunduh CV ini.',
            ], 403);
        }

        if (CvStorage::usesAzure()) {
            abort_unless(CvStorage::exists($application->path_cv), 404, 'File CV tidak ditemukan.');

            return redirect()->away(CvStorage::temporaryUrl($application->path_cv));
        }

        if (! Storage::disk('local')->exists($application->path_cv)) {
            return response()->json([
                'message' => 'File CV tidak ditemukan.',
            ], 404);
        }

        return Storage::disk('local')->download($application->path_cv);
    }
}
