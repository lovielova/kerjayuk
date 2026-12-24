<?php

namespace App\Http\Controllers;

use App\Services\CvStorage;
use App\Exceptions\ApplicationRuleException;
use App\Models\Application;
use App\Services\ApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WebApplicationController extends Controller
{
    public function __construct(private readonly ApplicationService $applicationService)
    {
    }

    /**
     * Submit an application from the web detail page using shared business rules.
     */
    public function apply(Request $request, int|string $id): RedirectResponse
    {
        $user = $request->user();

        if ($user->role !== 'pelamar') {
            abort(403, 'Hanya akun pelamar yang dapat melamar lowongan.');
        }

        $pesan = $request->input('pesan');
        if ($pesan !== null && mb_strlen((string) $pesan) > 2000) {
            return back()
                ->withInput()
                ->withErrors(['pesan' => 'Pesan maksimal 2000 karakter.']);
        }

        try {
            $this->applicationService->apply(
                $user,
                $id,
                $request->file('cv'),
                is_string($pesan) ? $pesan : null,
            );
        } catch (ApplicationRuleException $e) {
            if ($e->statusCode === 404) {
                abort(404, $e->getMessage());
            }

            return back()
                ->withInput()
                ->withErrors($e->errors ?: ['cv' => $e->getMessage()])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('applications.my')
            ->with('status', 'Lamaran kamu berhasil dikirim!');
    }

    /**
     * Display the authenticated applicant's submitted applications.
     */
    public function myApplications(Request $request): View
    {
        $user = $request->user();

        if ($user->role !== 'pelamar') {
            abort(403, 'Hanya akun pelamar yang dapat mengakses halaman Lamaran Saya.');
        }

        $applications = Application::with('job.company')
            ->where('user_id', $user->id)
            ->latest('id')
            ->get();

        return view('applications.my', [
            'applications' => $applications,
        ]);
    }

    /**
     * Download CV file for authorized applicant or owning company.
     */
        public function downloadCv(Request $request, int|string $id): StreamedResponse|RedirectResponse
    {
        $application = Application::with('job.company')->findOrFail($id);

        if (! $this->applicationService->canAccessCv($request->user(), $application)) {
            abort(403, 'Anda tidak berhak mengunduh CV ini.');
        }

        if (CvStorage::usesAzure()) {
            abort_unless(CvStorage::exists($application->path_cv), 404, 'File CV tidak ditemukan.');

            return redirect()->away(CvStorage::temporaryUrl($application->path_cv));
        }

        if (! Storage::disk('local')->exists($application->path_cv)) {
            abort(404, 'File CV tidak ditemukan.');
        }

        return Storage::disk('local')->download($application->path_cv);
    }
}
