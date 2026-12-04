<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApplicationStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_cannot_skip_review_step(): void
    {
        $companyUser = User::factory()->perusahaan()->create();
        $company = Company::factory()->create(['user_id' => $companyUser->id]);
        $job = Job::factory()->create(['company_id' => $company->id]);
        $application = Application::factory()->create([
            'job_id' => $job->id,
            'status' => Application::STATUS_DIKIRIM,
        ]);

        Sanctum::actingAs($companyUser);

        $this->patchJson("/api/applications/{$application->id}/status", [
            'status' => Application::STATUS_DITERIMA,
        ])->assertStatus(422);

        $this->patchJson("/api/applications/{$application->id}/status", [
            'status' => Application::STATUS_DITOLAK,
        ])->assertStatus(422);

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => Application::STATUS_DIKIRIM,
        ]);
    }

    public function test_status_follows_sent_reviewed_accepted_flow(): void
    {
        $companyUser = User::factory()->perusahaan()->create();
        $company = Company::factory()->create(['user_id' => $companyUser->id]);
        $job = Job::factory()->create(['company_id' => $company->id]);
        $application = Application::factory()->create([
            'job_id' => $job->id,
            'status' => Application::STATUS_DIKIRIM,
        ]);

        Sanctum::actingAs($companyUser);

        $this->patchJson("/api/applications/{$application->id}/status", [
            'status' => Application::STATUS_DITINJAU,
        ])->assertStatus(200)
            ->assertJsonPath('data.status', Application::STATUS_DITINJAU);

        $this->patchJson("/api/applications/{$application->id}/status", [
            'status' => Application::STATUS_DIKIRIM,
        ])->assertStatus(422);

        $this->patchJson("/api/applications/{$application->id}/status", [
            'status' => Application::STATUS_DITERIMA,
        ])->assertStatus(200)
            ->assertJsonPath('data.status', Application::STATUS_DITERIMA);

        $this->patchJson("/api/applications/{$application->id}/status", [
            'status' => Application::STATUS_DITOLAK,
        ])->assertStatus(422);
    }
}
