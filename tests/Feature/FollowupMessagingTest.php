<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FollowupMessagingTest extends TestCase
{
    use RefreshDatabase;

    public function test_messaging_is_only_available_from_ditinjau_and_only_to_application_parties(): void
    {
        $companyUser = User::factory()->perusahaan()->create();
        $company = Company::factory()->create(['user_id' => $companyUser->id]);
        $job = Job::factory()->create(['company_id' => $company->id]);
        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $outsider = User::factory()->create(['role' => 'pelamar']);

        $application = Application::factory()->create([
            'job_id' => $job->id,
            'user_id' => $pelamar->id,
            'status' => Application::STATUS_DIKIRIM,
        ]);

        $this->actingAs($pelamar, 'web')
            ->post(route('applications.messages.store', $application->id), [
                'body' => 'Halo kak, apakah sudah dicek?',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('application_messages', 0);

        $application->update(['status' => Application::STATUS_DITINJAU]);

        $this->actingAs($outsider, 'web')
            ->get(route('applications.show', $application->id))
            ->assertStatus(403);

        $this->actingAs($outsider, 'web')
            ->post(route('applications.messages.store', $application->id), [
                'body' => 'Pesan penyusup',
            ])
            ->assertStatus(403);

        $this->actingAs($companyUser, 'web')
            ->post(route('applications.messages.store', $application->id), [
                'body' => 'X',
            ])
            ->assertSessionHasErrors('body');

        $this->actingAs($companyUser, 'web')
            ->post(route('applications.messages.store', $application->id), [
                'body' => 'Halo, CV kamu sudah kami tinjau!',
            ])
            ->assertSessionHas('status');

        $this->actingAs($pelamar, 'web')
            ->get(route('applications.show', $application->id))
            ->assertStatus(200)
            ->assertSee('Halo, CV kamu sudah kami tinjau!');
    }

    public function test_company_can_set_followup_when_diterima_and_pelamar_can_confirm_without_changing_status(): void
    {
        $companyUser = User::factory()->perusahaan()->create();
        $company = Company::factory()->create(['user_id' => $companyUser->id]);
        $job = Job::factory()->create(['company_id' => $company->id]);
        $pelamar = User::factory()->create(['role' => 'pelamar']);

        $application = Application::factory()->create([
            'job_id' => $job->id,
            'user_id' => $pelamar->id,
            'status' => Application::STATUS_DITINJAU,
        ]);

        $this->actingAs($companyUser, 'web')
            ->put(route('company.applications.followup', $application->id), [
                'followup_type' => 'wawancara',
                'followup_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'followup_location' => 'https://meet.google.com/abc',
                'followup_pic' => 'Kak Rina (081234)',
            ])
            ->assertSessionHas('error');

        $application->update(['status' => Application::STATUS_DITERIMA]);

        $this->actingAs($pelamar, 'web')
            ->put(route('company.applications.followup', $application->id), [
                'followup_type' => 'onboarding',
                'followup_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'followup_location' => 'Kantor Jakarta',
                'followup_pic' => 'HR',
            ])
            ->assertStatus(403);

        $this->actingAs($companyUser, 'web')
            ->put(route('company.applications.followup', $application->id), [
                'followup_type' => 'wawancara',
                'followup_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'followup_location' => 'https://meet.google.com/kerja-yuk',
                'followup_pic' => 'Kak Rina (081234)',
                'followup_notes' => 'Siapkan portofolio GitHub.',
            ])
            ->assertSessionHas('status');

        $this->actingAs($pelamar, 'web')
            ->get(route('applications.show', $application->id))
            ->assertStatus(200)
            ->assertSee('Selamat, kamu diterima')
            ->assertSee('https://meet.google.com/kerja-yuk')
            ->assertSee('Konfirmasi hadir')
            ->assertSee('Tidak bisa hadir');

        $this->actingAs($companyUser, 'web')
            ->post(route('applications.followup.respond', $application->id), [
                'response' => 'hadir',
            ])
            ->assertStatus(403);

        $this->actingAs($pelamar, 'web')
            ->post(route('applications.followup.respond', $application->id), [
                'response' => 'hadir',
            ])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => Application::STATUS_DITERIMA,
            'followup_response' => 'hadir',
        ]);
    }
}
