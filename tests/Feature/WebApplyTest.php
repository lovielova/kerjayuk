<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebApplyTest extends TestCase
{
    use RefreshDatabase;

    public function test_pelamar_can_apply_via_web_with_valid_pdf_and_optional_message(): void
    {
        Storage::fake('local');

        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $job = Job::factory()->create(['deadline' => now()->addDays(5)]);

        $response = $this->actingAs($pelamar, 'web')->post("/jobs/{$job->id}/apply", [
            'cv' => UploadedFile::fake()->create('cv_mahasiswa.pdf', 250, 'application/pdf'),
            'pesan' => 'Saya siap magang 3 bulan penuh.',
        ]);

        $response->assertRedirect(route('applications.my'));

        $application = Application::where('job_id', $job->id)
            ->where('user_id', $pelamar->id)
            ->firstOrFail();

        $this->assertSame(Application::STATUS_DIKIRIM, $application->status);
        $this->assertSame('Saya siap magang 3 bulan penuh.', $application->pesan);
        Storage::disk('local')->assertExists($application->path_cv);
    }

    public function test_pelamar_cannot_apply_twice_via_web(): void
    {
        Storage::fake('local');

        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $job = Job::factory()->create(['deadline' => now()->addDays(5)]);

        $this->actingAs($pelamar, 'web')->post("/jobs/{$job->id}/apply", [
            'cv' => UploadedFile::fake()->create('cv1.pdf', 120, 'application/pdf'),
        ])->assertRedirect(route('applications.my'));

        $secondResponse = $this->actingAs($pelamar, 'web')->post("/jobs/{$job->id}/apply", [
            'cv' => UploadedFile::fake()->create('cv2.pdf', 120, 'application/pdf'),
        ]);

        $secondResponse->assertSessionHas('error');
        $this->assertSame(1, Application::where('job_id', $job->id)->where('user_id', $pelamar->id)->count());
    }

    public function test_pelamar_cannot_apply_to_job_past_deadline_via_web(): void
    {
        Storage::fake('local');

        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $expiredJob = Job::factory()->create([
            'deadline' => now()->subDay(),
            'status' => 'buka',
        ]);

        $this->get("/jobs/{$expiredJob->id}")
            ->assertStatus(200)
            ->assertSee('Tutup');

        $response = $this->actingAs($pelamar, 'web')->post("/jobs/{$expiredJob->id}/apply", [
            'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_web_apply_rejects_non_pdf_file(): void
    {
        Storage::fake('local');

        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $job = Job::factory()->create(['deadline' => now()->addDays(5)]);

        $response = $this->actingAs($pelamar, 'web')->post("/jobs/{$job->id}/apply", [
            'cv' => UploadedFile::fake()->create('cv.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ]);

        $response->assertSessionHasErrors('cv');
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_web_apply_rejects_cv_over_2mb(): void
    {
        Storage::fake('local');

        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $job = Job::factory()->create(['deadline' => now()->addDays(5)]);

        $response = $this->actingAs($pelamar, 'web')->post("/jobs/{$job->id}/apply", [
            'cv' => UploadedFile::fake()->create('big.pdf', 2049, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('cv');
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_pelamar_can_view_my_applications_and_company_cannot_access(): void
    {
        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $perusahaan = User::factory()->perusahaan()->create();
        $application = Application::factory()->create([
            'user_id' => $pelamar->id,
            'status' => Application::STATUS_DITINJAU,
        ]);

        $this->actingAs($pelamar, 'web')
            ->get(route('applications.my'))
            ->assertStatus(200)
            ->assertSee($application->job->judul)
            ->assertSee('DITINJAU');

        $this->actingAs($perusahaan, 'web')
            ->get(route('applications.my'))
            ->assertStatus(403);
    }
}
