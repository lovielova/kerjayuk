<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RejectedStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_status_follows_reviewed_to_rejected_and_cannot_change_final_status(): void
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
            'status' => 'rejected',
        ])->assertStatus(422);

        $this->patchJson("/api/applications/{$application->id}/status", [
            'status' => 'reviewed',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', Application::STATUS_DITINJAU);

        $this->patchJson("/api/applications/{$application->id}/status", [
            'status' => 'rejected',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', Application::STATUS_DITOLAK);

        $this->patchJson("/api/applications/{$application->id}/status", [
            'status' => Application::STATUS_DITERIMA,
        ])->assertStatus(422);
    }

    public function test_web_company_sees_reject_button_only_after_review_and_can_reject_applicant(): void
    {
        $companyUser = User::factory()->perusahaan()->create();
        $company = Company::factory()->create(['user_id' => $companyUser->id]);
        $job = Job::factory()->create(['company_id' => $company->id]);
        $application = Application::factory()->create([
            'job_id' => $job->id,
            'status' => Application::STATUS_DIKIRIM,
        ]);

        $this->actingAs($companyUser, 'web')
            ->get(route('company.jobs.applications', $job->id))
            ->assertStatus(200)
            ->assertSee('Tinjau (DITINJAU)')
            ->assertDontSee('Tolak (DITOLAK)')
            ->assertDontSee('Terima (DITERIMA)');

        $this->actingAs($companyUser, 'web')
            ->patch(route('company.applications.status', $application->id), [
                'status' => Application::STATUS_DITOLAK,
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($companyUser, 'web')
            ->patch(route('company.applications.status', $application->id), [
                'status' => Application::STATUS_DITINJAU,
            ])
            ->assertSessionHas('status');

        $this->actingAs($companyUser, 'web')
            ->get(route('company.jobs.applications', $job->id))
            ->assertStatus(200)
            ->assertSee('Terima (DITERIMA)')
            ->assertSee('Tolak (DITOLAK)');

        $this->actingAs($companyUser, 'web')
            ->patch(route('company.applications.status', $application->id), [
                'status' => Application::STATUS_DITOLAK,
            ])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => Application::STATUS_DITOLAK,
        ]);

        $this->actingAs($companyUser, 'web')
            ->patch(route('company.applications.status', $application->id), [
                'status' => Application::STATUS_DITERIMA,
            ])
            ->assertSessionHasErrors('status');
    }
}
