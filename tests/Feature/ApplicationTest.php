<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cv_must_be_pdf(): void
    {
        Storage::fake('local');

        $applicant = User::factory()->create(['role' => 'pelamar']);
        $job = Job::factory()->create(['deadline' => now()->addDays(7)]);
        Sanctum::actingAs($applicant);

        $txtFile = UploadedFile::fake()->create('resume.txt', 100, 'text/plain');
        $this->postJson("/api/jobs/{$job->id}/apply", [
            'cv' => $txtFile,
        ])->assertStatus(422);

        $spoofedPdf = UploadedFile::fake()->create('resume.pdf', 100, 'text/plain');
        $this->postJson("/api/jobs/{$job->id}/apply", [
            'cv' => $spoofedPdf,
        ])->assertStatus(422);

        $validPdf = UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf');
        $response = $this->postJson("/api/jobs/{$job->id}/apply", [
            'cv' => $validPdf,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'DIKIRIM');

        Storage::disk('local')->assertExists($response->json('data.path_cv'));
    }

    public function test_cv_must_not_exceed_2mb(): void
    {
        Storage::fake('local');

        $applicant = User::factory()->create(['role' => 'pelamar']);
        $job = Job::factory()->create(['deadline' => now()->addDays(7)]);
        Sanctum::actingAs($applicant);

        $oversizedPdf = UploadedFile::fake()->create('large_cv.pdf', 2049, 'application/pdf');
        $this->postJson("/api/jobs/{$job->id}/apply", [
            'cv' => $oversizedPdf,
        ])->assertStatus(422);

        $maxSizePdf = UploadedFile::fake()->create('valid_cv.pdf', 2048, 'application/pdf');
        $this->postJson("/api/jobs/{$job->id}/apply", [
            'cv' => $maxSizePdf,
        ])->assertStatus(201);
    }

    public function test_applicant_cannot_apply_twice_to_same_job(): void
    {
        Storage::fake('local');

        $applicant = User::factory()->create(['role' => 'pelamar']);
        $job = Job::factory()->create(['deadline' => now()->addDays(7)]);
        Sanctum::actingAs($applicant);

        $this->postJson("/api/jobs/{$job->id}/apply", [
            'cv' => UploadedFile::fake()->create('cv1.pdf', 150, 'application/pdf'),
        ])->assertStatus(201);

        $this->postJson("/api/jobs/{$job->id}/apply", [
            'cv' => UploadedFile::fake()->create('cv2.pdf', 150, 'application/pdf'),
        ])->assertStatus(409);
    }

    public function test_cannot_apply_to_job_past_deadline(): void
    {
        Storage::fake('local');

        $applicant = User::factory()->create(['role' => 'pelamar']);
        $expiredJob = Job::factory()->create([
            'deadline' => now()->subDay(),
            'status' => 'buka',
        ]);

        $this->getJson("/api/jobs/{$expiredJob->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'tutup');

        Sanctum::actingAs($applicant);

        $this->postJson("/api/jobs/{$expiredJob->id}/apply", [
            'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])->assertStatus(422);
    }
}
