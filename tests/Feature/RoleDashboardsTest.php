<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleDashboardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_pelamar_dashboard_displays_status_summary_timeline_recommendations_completion_and_bookmarks(): void
    {
        $pelamar = User::factory()->create([
            'name' => 'Tara Pelamar',
            'role' => 'pelamar',
            'kampus' => 'UI',
        ]);

        $company = Company::factory()->create(['nama' => 'PT Bintang Muda']);
        $appliedJob = Job::factory()->create(['company_id' => $company->id, 'judul' => 'UI Intern']);
        $recommendedJob = Job::factory()->create(['company_id' => $company->id, 'judul' => 'Backend Part-Time']);

        Application::factory()->create([
            'job_id' => $appliedJob->id,
            'user_id' => $pelamar->id,
            'status' => Application::STATUS_DITINJAU,
        ]);

        $this->actingAs($pelamar, 'web')
            ->post(route('jobs.bookmark', $recommendedJob->id))
            ->assertRedirect();

        $this->actingAs($pelamar, 'web')
            ->get(route('pelamar.dashboard'))
            ->assertStatus(200)
            ->assertSee('Tara Pelamar')
            ->assertSee('UI Intern')
            ->assertSee('DITINJAU')
            ->assertSee('Backend Part-Time')
            ->assertSee('25% Lengkap');
    }

    public function test_pelamar_can_toggle_bookmark_from_job_card(): void
    {
        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $job = Job::factory()->create();

        $this->actingAs($pelamar, 'web')
            ->get('/')
            ->assertStatus(200)
            ->assertSee('Simpan');

        $this->actingAs($pelamar, 'web')
            ->post(route('jobs.bookmark', $job->id))
            ->assertRedirect();

        $this->assertDatabaseHas('job_bookmarks', [
            'user_id' => $pelamar->id,
            'job_id' => $job->id,
        ]);

        $this->actingAs($pelamar, 'web')
            ->get('/')
            ->assertSee('Tersimpan');

        $this->actingAs($pelamar, 'web')
            ->post(route('jobs.bookmark', $job->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('job_bookmarks', [
            'user_id' => $pelamar->id,
            'job_id' => $job->id,
        ]);
    }

    public function test_company_dashboard_shows_closing_soon_and_pipeline_filters(): void
    {
        $companyUser = User::factory()->perusahaan()->create();
        $company = Company::factory()->create(['user_id' => $companyUser->id]);
        $closingJob = Job::factory()->create([
            'company_id' => $company->id,
            'judul' => 'Urgent DevOps Intern',
            'deadline' => now()->addDay(),
            'status' => 'buka',
        ]);

        $pelamarA = User::factory()->create(['role' => 'pelamar', 'name' => 'Budi Satu']);
        $pelamarB = User::factory()->create(['role' => 'pelamar', 'name' => 'Sari Dua']);

        Application::factory()->create([
            'job_id' => $closingJob->id,
            'user_id' => $pelamarA->id,
            'status' => Application::STATUS_DIKIRIM,
        ]);
        Application::factory()->create([
            'job_id' => $closingJob->id,
            'user_id' => $pelamarB->id,
            'status' => Application::STATUS_DITINJAU,
        ]);

        $this->actingAs($companyUser, 'web')
            ->get(route('company.dashboard'))
            ->assertStatus(200)
            ->assertSee('Segera Tutup')
            ->assertSee('Pelamar Baru (Dikirim)');

        $this->actingAs($companyUser, 'web')
            ->get(route('company.jobs.applications', ['id' => $closingJob->id, 'q' => 'Budi']))
            ->assertStatus(200)
            ->assertSee('Budi Satu')
            ->assertDontSee('Sari Dua');
    }

    public function test_cross_role_access_is_forbidden(): void
    {
        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $perusahaan = User::factory()->perusahaan()->create();
        $job = Job::factory()->create();

        $this->actingAs($perusahaan, 'web')
            ->get(route('pelamar.dashboard'))
            ->assertStatus(403);

        $this->actingAs($perusahaan, 'web')
            ->post(route('jobs.bookmark', $job->id))
            ->assertStatus(403);

        $this->actingAs($pelamar, 'web')
            ->get(route('company.dashboard'))
            ->assertStatus(403);
    }
}
