<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_access_admin_routes(): void
    {
        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $perusahaan = User::factory()->perusahaan()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $this->actingAs($pelamar, 'web')
            ->get(route('admin.dashboard'))
            ->assertStatus(403);

        $this->actingAs($perusahaan, 'web')
            ->get(route('admin.dashboard'))
            ->assertStatus(403);

        $this->actingAs($admin, 'web')
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('Dashboard Admin KerjaYuk');
    }

    public function test_admin_can_verify_or_reject_company_and_unverified_jobs_stay_hidden_until_verified(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/register', [
            'nama' => 'HR Pending Corp',
            'email' => 'pending@corp.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'perusahaan',
            'company_nama' => 'PT Pending Jaya',
            'nib' => '3234567890111',
            'industri' => 'Konsultan',
            'lokasi' => 'Jakarta',
            'alamat' => 'Jl. Thamrin No. 5',
            'website' => 'https://corp.test',
            'pic_jabatan' => 'HR Officer',
            'pic_phone' => '081234567892',
            'legal_document' => \Illuminate\Http\UploadedFile::fake()->create('nib-pending.pdf', 120, 'application/pdf'),
        ])->assertRedirect(route('jobs.index'));

        $companyUser = User::where('email', 'pending@corp.test')->firstOrFail();
        $company = $companyUser->company;
        $this->assertSame(Company::VERIFICATION_PENDING, $company->verification_status);

        $this->actingAs($companyUser, 'web')
            ->post(route('company.jobs.store'), [
                'judul' => 'Hidden Until Verified Job',
                'deskripsi' => 'Lowongan perusahaan belum verified.',
                'lokasi' => 'Jakarta',
                'tipe' => 'magang',
                'deadline' => now()->addDays(10)->format('Y-m-d\TH:i'),
                'status' => 'buka',
            ])
            ->assertRedirect(route('company.dashboard'));

        $job = Job::where('company_id', $company->id)->firstOrFail();

        $this->post('/logout');

        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('Hidden Until Verified Job');

        $this->get(route('jobs.show', $job->id))->assertStatus(404);
        $this->getJson('/api/jobs')->assertJsonCount(0, 'data');

        $this->actingAs($admin, 'web')
            ->post(route('admin.companies.verify', $company->id), [
                'decision' => 'rejected',
            ])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($admin, 'web')
            ->post(route('admin.companies.verify', $company->id), [
                'decision' => 'verified',
            ])
            ->assertSessionHas('status');

        $this->assertSame(Company::VERIFICATION_VERIFIED, $company->fresh()->verification_status);
        $this->assertSame(1, $companyUser->fresh()->unreadNotifications()->count());

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Hidden Until Verified Job')
            ->assertSee('Terverifikasi');

        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $admin->id,
            'action' => 'verify_company_approved',
            'target_id' => $company->id,
        ]);
    }

    public function test_admin_can_deactivate_user_and_moderate_jobs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $companyUser = User::factory()->perusahaan()->create(['password' => 'password123']);
        $company = Company::factory()->create(['user_id' => $companyUser->id]);
        $job = Job::factory()->create(['company_id' => $company->id, 'judul' => 'Suspicious Job']);

        $this->actingAs($admin, 'web')
            ->patch(route('admin.jobs.moderate', $job->id), [
                'action' => 'hide',
                'moderation_reason' => 'Terindikasi spam',
            ])
            ->assertSessionHas('status');

        $this->get('/')->assertDontSee('Suspicious Job');

        $this->actingAs($admin, 'web')
            ->patch(route('admin.jobs.moderate', $job->id), [
                'action' => 'force_close',
            ])
            ->assertSessionHas('status');

        $this->assertSame('tutup', $job->fresh()->status);

        $this->actingAs($admin, 'web')
            ->patch(route('admin.users.toggleActive', $companyUser->id))
            ->assertSessionHas('status');

        $this->assertFalse($companyUser->fresh()->is_active);

        $this->post('/logout');

        $this->post('/login', [
            'email' => $companyUser->email,
            'password' => 'password123',
            'role' => 'perusahaan',
        ])->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_admin_seeder_is_idempotent(): void
    {
        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@example.com')->count());
        $this->assertDatabaseHas('users', [
            'email' => 'admin@example.com',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }
}
