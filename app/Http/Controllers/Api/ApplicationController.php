<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    private const MAX_CV_BYTES = 2048 * 1024;

    private const ALLOWED_PDF_MIMES = [
        'application/pdf',
        'application/x-pdf',
    ];

    /**
     * Apply to a job posting with a PDF CV upload following exact validation order.
     */
    public function apply(Request $request, int|string $id): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'pelamar') {
            return response()->json([
                'message' => 'Hanya akun pelamar yang dapat melamar lowongan.',
            ], 403);
        }

        // 1. Lowongan tidak ada -> 404
        $job = Job::find($id);
        if (! $job) {
            return response()->json([
                'message' => 'Lowongan tidak ditemukan.',
            ], 404);
        }

        // 2. Lowongan sudah lewat deadline atau status tutup -> 422
        if ($job->isClosed()) {
            return response()->json([
                'message' => 'Lowongan sudah ditutup atau melewati deadline.',
            ], 422);
        }

        // 3. Pelamar sudah pernah melamar lowongan ini -> 409
        $alreadyApplied = Application::where('job_id', $job->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($alreadyApplied) {
            return response()->json([
                'message' => 'Anda sudah melamar lowongan ini.',
            ], 409);
        }

        // 4. File CV bukan PDF (cek mime dan ekstensi) -> 422
        if (! $request->hasFile('cv') || ! $request->file('cv')->isValid()) {
            return response()->json([
                'message' => 'File CV wajib diunggah.',
                'errors' => ['cv' => ['File CV wajib diunggah.']],
            ], 422);
        }

        $file = $request->file('cv');
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = strtolower((string) $file->getMimeType());
        $clientMime = strtolower((string) $file->getClientMimeType());

        $isPdfExtension = $extension === 'pdf';
        $isPdfMime = in_array($mimeType, self::ALLOWED_PDF_MIMES, true)
            && ($clientMime === '' || in_array($clientMime, self::ALLOWED_PDF_MIMES, true));

        if (! $isPdfExtension || ! $isPdfMime) {
            return response()->json([
                'message' => 'File CV harus berformat PDF.',
                'errors' => ['cv' => ['File CV harus berformat PDF.']],
            ], 422);
        }

        // 5. Ukuran file lebih dari 2 MB (2048 KB) -> 422
        if ($file->getSize() > self::MAX_CV_BYTES) {
            return response()->json([
                'message' => 'Ukuran file CV tidak boleh lebih dari 2 MB.',
                'errors' => ['cv' => ['Ukuran file CV maksimal 2048 KB (2 MB).']],
            ], 422);
        }

        // 6. Simpan ke disk 'local' (storage/app/private/cv) dan buat lamaran status DIKIRIM -> 201
        $path = $file->store('cv', 'local');

        $application = Application::create([
            'job_id' => $job->id,
            'user_id' => $user->id,
            'path_cv' => $path,
            'status' => Application::STATUS_DIKIRIM,
        ]);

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
            'status' => ['required', 'in:DIKIRIM,DITINJAU,DITERIMA,DITOLAK'],
        ]);

        if (! $application->canTransitionTo($validated['status'])) {
            return response()->json([
                'message' => 'Transisi status lamaran tidak valid.',
            ], 422);
        }

        $application->update([
            'status' => $validated['status'],
        ]);

        return response()->json([
            'data' => $application->fresh(['job.company', 'user']),
        ], 200);
    }

    /**
     * Download the applicant's CV file (only owning company or the applicant).
     */
    public function downloadCv(Request $request, int|string $id): StreamedResponse|JsonResponse
    {
        $application = Application::with('job.company')->find($id);

        if (! $application) {
            return response()->json([
                'message' => 'Lamaran tidak ditemukan.',
            ], 404);
        }

        $user = $request->user();
        $isApplicant = $application->user_id === $user->id;
        $isCompanyOwner = $user->role === 'perusahaan' && $application->job?->company?->user_id === $user->id;

        if (! $isApplicant && ! $isCompanyOwner) {
            return response()->json([
                'message' => 'Anda tidak berhak mengunduh CV ini.',
            ], 403);
        }

        if (! Storage::disk('local')->exists($application->path_cv)) {
            return response()->json([
                'message' => 'File CV tidak ditemukan.',
            ], 404);
        }

        return Storage::disk('local')->download($application->path_cv);
    }
}
