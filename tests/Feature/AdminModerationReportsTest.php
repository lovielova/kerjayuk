<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminModerationReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_pelamar_can_report_job_once_and_non_pelamar_is_forbidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $companyUser = User::factory()->perusahaan()->create();
        $company = Company::factory()->create(['user_id' => $companyUser->id]);
        $job = Job::factory()->create(['company_id' => $company->id, 'judul' => 'Lowongan Mencurigakan']);

        $this->post(route('jobs.report', $job->id), ['reason' => 'penipuan'])
            ->assertRedirect(route('login'));

        $this->actingAs($companyUser, 'web')
            ->post(route('jobs.report', $job->id), ['reason' => 'penipuan'])
            ->assertStatus(403);

        $this->actingAs($pelamar, 'web')
            ->get(route('jobs.show', $job->id))
            ->assertStatus(200)
            ->assertSee('Laporkan Lowongan');

        $this->actingAs($pelamar, 'web')
            ->post(route('jobs.report', $job->id), [
                'reason' => 'penipuan',
                'description' => 'Meminta biaya administrasi di awal.',
            ])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('job_reports', [
            'job_id' => $job->id,
            'user_id' => $pelamar->id,
            'reason' => 'penipuan',
            'status' => JobReport::STATUS_BARU,
        ]);

        $this->assertSame(1, $admin->fresh()->unreadNotifications()->count());

        // Second report by same user on same job blocked
        $this->actingAs($pelamar, 'web')
            ->post(route('jobs.report', $job->id), ['reason' => 'spam'])
            ->assertSessionHas('error');

        $this->assertSame(1, JobReport::where('job_id', $job->id)->count());
    }

    public function test_admin_can_review_and_resolve_reports_and_hide_or_restore_jobs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $companyUser = User::factory()->perusahaan()->create();
        $company = Company::factory()->create(['user_id' => $companyUser->id]);
        $job = Job::factory()->create([
            'company_id' => $company->id,
            'judul' => 'Lowongan Terlapor',
            'deadline' => now()->addDays(10),
        ]);

        $report = JobReport::create([
            'job_id' => $job->id,
            'user_id' => $pelamar->id,
            'reason' => 'spam',
            'description' => 'Duplikasi berulang.',
            'status' => JobReport::STATUS_BARU,
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.reports.index'))
            ->assertStatus(200)
            ->assertSee('Lowongan Terlapor')
            ->assertSee('Duplikasi berulang.');

        // Mark as ditinjau
        $this->actingAs($admin, 'web')
            ->post(route('admin.reports.resolve', $report->id), [
                'action' => 'review',
                'admin_notes' => 'Sedang dicek admin.',
            ])
            ->assertSessionHas('status');

        $this->assertSame(JobReport::STATUS_DITINJAU, $report->fresh()->status);

        // Hide job & resolve report
        $this->actingAs($admin, 'web')
            ->post(route('admin.reports.resolve', $report->id), [
                'action' => 'hide_job',
                'admin_notes' => 'Terbukti spam, lowongan disembunyikan.',
            ])
            ->assertSessionHas('status');

        $this->assertTrue($job->fresh()->is_hidden);
        $this->assertSame(JobReport::STATUS_SELESAI, $report->fresh()->status);
        $this->assertSame($admin->id, $report->fresh()->resolved_by);
        $this->assertSame(1, $companyUser->fresh()->unreadNotifications()->count());

        $this->post('/logout');
        $this->get('/')->assertDontSee('Lowongan Terlapor');
        $this->get(route('jobs.show', $job->id))->assertStatus(404);
        $this->actingAs($pelamar, 'web')->get(route('jobs.show', $job->id))->assertStatus(404);

        // Admin restores (unhides) job via moderation endpoint
        $this->actingAs($admin, 'web')
            ->patch(route('admin.jobs.moderate', $job->id), [
                'action' => 'unhide',
                'moderation_reason' => 'Perusahaan telah memperbaiki deskripsi.',
            ])
            ->assertSessionHas('status');

        $this->assertFalse($job->fresh()->is_hidden);
        $this->get('/')->assertSee('Lowongan Terlapor');
        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $admin->id,
            'action' => 'moderate_job_unhide',
            'target_id' => $job->id,
        ]);
    }

    public function test_seeder_creates_demo_job_reports_idempotently(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(2, JobReport::count());
    }
}
