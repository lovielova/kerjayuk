<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebCompanyDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_can_manage_profile_and_crud_own_jobs(): void
    {
        $companyUser = User::factory()->perusahaan()->create();
        $company = Company::factory()->create(['user_id' => $companyUser->id]);

        $this->actingAs($companyUser, 'web')
            ->get(route('company.dashboard'))
            ->assertStatus(200)
            ->assertSee($company->nama);

        $this->actingAs($companyUser, 'web')
            ->put(route('company.profile.update'), [
                'nama' => 'PT Studio Baru',
                'lokasi' => 'Bandung',
                'deskripsi' => 'Tim produk ramah mahasiswa.',
            ])
            ->assertRedirect(route('company.dashboard'));

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'nama' => 'PT Studio Baru',
            'lokasi' => 'Bandung',
        ]);

        $this->actingAs($companyUser, 'web')
            ->post(route('company.jobs.store'), [
                'judul' => 'Product Design Intern',
                'deskripsi' => 'Membantu riset UX dan wireframe.',
                'lokasi' => 'Bandung',
                'tipe' => 'magang',
                'deadline' => now()->addDays(12)->format('Y-m-d\TH:i'),
                'status' => 'buka',
            ])
            ->assertRedirect(route('company.dashboard'));

        $job = Job::where('company_id', $company->id)->firstOrFail();

        $this->actingAs($companyUser, 'web')
            ->put(route('company.jobs.update', $job->id), [
                'judul' => 'Product Design Intern Updated',
                'deskripsi' => 'Membantu riset UX dan prototyping.',
                'lokasi' => 'Jakarta',
                'tipe' => 'paruh_waktu',
                'deadline' => now()->addDays(15)->format('Y-m-d\TH:i'),
                'status' => 'tutup',
            ])
            ->assertRedirect(route('company.dashboard'));

        $this->assertDatabaseHas('jobs', [
            'id' => $job->id,
            'judul' => 'Product Design Intern Updated',
            'status' => 'tutup',
        ]);

        $this->actingAs($companyUser, 'web')
            ->delete(route('company.jobs.destroy', $job->id))
            ->assertRedirect(route('company.dashboard'));

        $this->assertDatabaseMissing('jobs', ['id' => $job->id]);
    }

    public function test_company_can_view_applicants_download_cv_and_advance_status_without_skipping(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('cv/test-cv.pdf', '%PDF-1.4 test');

        $companyUser = User::factory()->perusahaan()->create();
        $company = Company::factory()->create(['user_id' => $companyUser->id]);
        $job = Job::factory()->create(['company_id' => $company->id]);
        $applicant = User::factory()->create(['role' => 'pelamar', 'name' => 'Andi Pelamar']);

        $application = Application::factory()->create([
            'job_id' => $job->id,
            'user_id' => $applicant->id,
            'path_cv' => 'cv/test-cv.pdf',
            'status' => Application::STATUS_DIKIRIM,
        ]);

        $this->actingAs($companyUser, 'web')
            ->get(route('company.jobs.applications', $job->id))
            ->assertStatus(200)
            ->assertSee('Andi Pelamar')
            ->assertSee('Tinjau (DITINJAU)')
            ->assertDontSee('Terima (DITERIMA)');

        $this->actingAs($companyUser, 'web')
            ->get(route('applications.cv', $application->id))
            ->assertStatus(200);

        $this->actingAs($companyUser, 'web')
            ->patch(route('company.applications.status', $application->id), [
                'status' => Application::STATUS_DITERIMA,
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => Application::STATUS_DIKIRIM,
        ]);

        $this->actingAs($companyUser, 'web')
            ->patch(route('company.applications.status', $application->id), [
                'status' => Application::STATUS_DITINJAU,
            ])
            ->assertSessionHas('status');

        $this->actingAs($companyUser, 'web')
            ->patch(route('company.applications.status', $application->id), [
                'status' => Application::STATUS_DITERIMA,
            ])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => Application::STATUS_DITERIMA,
        ]);
    }

    public function test_pelamar_and_other_company_cannot_access_company_dashboard_or_other_company_jobs(): void
    {
        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $companyA = Company::factory()->create();
        $companyBUser = User::factory()->perusahaan()->create();
        Company::factory()->create(['user_id' => $companyBUser->id]);
        $jobA = Job::factory()->create(['company_id' => $companyA->id]);

        $this->actingAs($pelamar, 'web')
            ->get(route('company.dashboard'))
            ->assertStatus(403);

        $this->actingAs($companyBUser, 'web')
            ->get(route('company.jobs.edit', $jobA->id))
            ->assertStatus(403);

        $this->actingAs($companyBUser, 'web')
            ->delete(route('company.jobs.destroy', $jobA->id))
            ->assertStatus(403);
    }
}
