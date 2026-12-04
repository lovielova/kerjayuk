<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationMessage;
use App\Models\User;
use App\Services\ApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebApplicationInteractionController extends Controller
{
    public function __construct(private readonly ApplicationService $applicationService)
    {
    }

    private function authorizeParticipant(User $user, Application $application): void
    {
        if (! $this->applicationService->canAccessCv($user, $application)) {
            abort(403, 'Anda tidak berhak mengakses detail lamaran ini.');
        }
    }

    public function show(Request $request, int|string $id): View
    {
        $application = Application::with(['job.company', 'user', 'messages.user'])->findOrFail($id);
        $this->authorizeParticipant($request->user(), $application);

        return view('applications.show', [
            'application' => $application,
        ]);
    }

    public function storeMessage(Request $request, int|string $id): RedirectResponse
    {
        $application = Application::with(['job.company', 'user'])->findOrFail($id);
        $user = $request->user();
        $this->authorizeParticipant($user, $application);

        if (! $application->canMessage()) {
            return back()->with('error', 'Percakapan hanya tersedia setelah lamaran berstatus DITINJAU.');
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:1500'],
        ]);

        ApplicationMessage::create([
            'application_id' => $application->id,
            'user_id' => $user->id,
            'body' => trim($validated['body']),
        ]);

        return back()->with('status', 'Pesan berhasil dikirim.');
    }

    public function saveFollowup(Request $request, int|string $id): RedirectResponse
    {
        $application = Application::with(['job.company', 'user'])->findOrFail($id);
        $user = $request->user();

        if ($user->role !== 'perusahaan' || $application->job?->company?->user_id !== $user->id) {
            abort(403, 'Hanya perusahaan pemilik lowongan yang dapat mengisi tindak lanjut.');
        }

        if ($application->status !== Application::STATUS_DITERIMA) {
            return back()->with('error', 'Tindak lanjut hanya dapat diisi setelah lamaran berstatus DITERIMA.');
        }

        $validated = $request->validate([
            'followup_type' => ['required', 'in:wawancara,onboarding'],
            'followup_at' => ['required', 'date'],
            'followup_location' => ['required', 'string', 'max:255'],
            'followup_pic' => ['required', 'string', 'max:255'],
            'followup_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $application->update([
            'followup_type' => $validated['followup_type'],
            'followup_at' => $validated['followup_at'],
            'followup_location' => $validated['followup_location'],
            'followup_pic' => $validated['followup_pic'],
            'followup_notes' => $validated['followup_notes'] ?? null,
        ]);

        return back()->with('status', 'Detail tindak lanjut berhasil disimpan.');
    }

    public function respondFollowup(Request $request, int|string $id): RedirectResponse
    {
        $application = Application::with(['job.company', 'user'])->findOrFail($id);
        $user = $request->user();

        if ($user->role !== 'pelamar' || $application->user_id !== $user->id) {
            abort(403, 'Hanya pelamar bersangkutan yang dapat mengirim konfirmasi kehadiran.');
        }

        if ($application->status !== Application::STATUS_DITERIMA || ! $application->hasFollowup()) {
            return back()->with('error', 'Konfirmasi kehadiran hanya tersedia setelah perusahaan mengisi tindak lanjut pada lamaran DITERIMA.');
        }

        $validated = $request->validate([
            'response' => ['required', 'in:hadir,tidak_hadir'],
        ]);

        $application->update([
            'followup_response' => $validated['response'],
            'followup_responded_at' => now(),
        ]);

        return back()->with('status', 'Konfirmasi kehadiran berhasil dikirim.');
    }
}
