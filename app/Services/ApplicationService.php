<?php

namespace App\Services;

use App\Exceptions\ApplicationRuleException;
use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use App\Notifications\KerjaYukNotification;
use Illuminate\Http\UploadedFile;

class ApplicationService
{
    public function __construct(private readonly PdfUploadService $pdfUploadService)
    {
    }

    /**
     * Submit an application following exact business rule validation order.
     */
    public function apply(User $user, int|string $jobId, ?UploadedFile $file, ?string $pesan = null): Application
    {
        if ($user->role !== 'pelamar') {
            throw new ApplicationRuleException('Hanya akun pelamar yang dapat melamar lowongan.', 403);
        }

        // 1. Lowongan tidak ada -> 404
        $job = Job::find($jobId);
        if (! $job) {
            throw new ApplicationRuleException('Lowongan tidak ditemukan.', 404);
        }

        // 2. Lowongan sudah lewat deadline atau status tutup -> 422
        if ($job->isClosed()) {
            throw new ApplicationRuleException('Lowongan sudah ditutup atau melewati deadline.', 422);
        }

        // 3. Pelamar sudah pernah melamar lowongan ini -> 409
        $alreadyApplied = Application::where('job_id', $job->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($alreadyApplied) {
            throw new ApplicationRuleException('Anda sudah melamar lowongan ini.', 409);
        }

        // 4-6. Validasi PDF maks 2 MB & simpan ke disk 'local' (storage/app/private/cv)
        $stored = $this->pdfUploadService->validateAndStore($file, 'cv', 'cv', 'File CV');
        $path = $stored['path'];

        $application = Application::create([
            'job_id' => $job->id,
            'user_id' => $user->id,
            'path_cv' => $path,
            'pesan' => $pesan !== null && trim($pesan) !== '' ? trim($pesan) : null,
            'status' => Application::STATUS_DIKIRIM,
        ]);

        $companyOwner = $job->company?->user;
        if ($companyOwner) {
            $companyOwner->notify(new KerjaYukNotification(
                title: 'Lamaran Baru Masuk',
                message: "{$user->name} melamar pada lowongan {$job->judul}.",
                url: route('applications.show', $application->id, false),
                category: 'application',
            ));
        }

        return $application;
    }

    /**
     * Advance an application's status by one allowed step.
     */
    public function transitionStatus(Application $application, string $nextStatus): Application
    {
        $normalizedStatus = Application::normalizeStatus($nextStatus);

        if (! $application->canTransitionTo($normalizedStatus)) {
            throw new ApplicationRuleException(
                'Transisi status lamaran tidak valid.',
                422,
                ['status' => ['Transisi status lamaran tidak valid.']]
            );
        }

        $application->update(['status' => $normalizedStatus]);

        $applicant = $application->user;
        if ($applicant) {
            $applicant->notify(new KerjaYukNotification(
                title: 'Status Lamaran Diperbarui',
                message: "Status lamaranmu untuk {$application->job?->judul} kini {$normalizedStatus}.",
                url: route('applications.show', $application->id, false),
                category: 'status',
            ));
        }

        return $application->fresh(['job.company', 'user']);
    }

    /**
     * Check whether the user is allowed to download the application's CV.
     */
    public function canAccessCv(User $user, Application $application): bool
    {
        return $application->user_id === $user->id
            || ($user->role === 'perusahaan' && $application->job?->company?->user_id === $user->id);
    }
}
