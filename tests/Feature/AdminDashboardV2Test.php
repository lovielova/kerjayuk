<?php

namespace Tests\Feature;

use App\Models\AdminActivityLog;
use App\Models\Application;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardV2Test extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sidebar_summary_and_charts_render_and_non_admins_are_forbidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $company = Company::factory()->create();
        $job = Job::factory()->create(['company_id' => $company->id]);
        Application::factory()->create(['job_id' => $job->id, 'user_id' => $pelamar->id]);

        $this->actingAs($pelamar, 'web')->get(route('admin.verifications'))->assertStatus(403);
        $this->actingAs($pelamar, 'web')->get(route('admin.companies.index'))->assertStatus(403);
        $this->actingAs($pelamar, 'web')->get(route('admin.users.index'))->assertStatus(403);
        $this->actingAs($pelamar, 'web')->get(route('admin.logs.index'))->assertStatus(403);
        $this->actingAs($pelamar, 'web')->get(route('admin.settings.edit'))->assertStatus(403);

        $this->actingAs($admin, 'web')
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('Dashboard Admin KerjaYuk')
            ->assertSee('Pendaftaran Pengguna (14 Hari)')
            ->assertSee('Lamaran Masuk (14 Hari)')
            ->assertSee('Log Aktivitas');
    }

    public function test_verifications_queue_orders_oldest_first_marks_over_two_days_and_supports_tabs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $older = Company::factory()->pending()->create(['nama' => 'PT Lama Menunggu']);
        $older->timestamps = false;
        $older->forceFill(['created_at' => now()->subDays(4)])->saveQuietly();
        $older->timestamps = true;

        $newer = Company::factory()->pending()->create(['nama' => 'PT Baru Daftar']);
        Company::factory()->create(['nama' => 'PT Sudah Verified']);

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.verifications', ['status' => 'pending']))
            ->assertStatus(200)
            ->assertSee('PT Lama Menunggu')
            ->assertSee('PT Baru Daftar')
            ->assertSee('> 2 hari')
            ->assertDontSee('PT Sudah Verified');

        $content = $response->getContent();
        $this->assertLessThan(strpos($content, 'PT Baru Daftar'), strpos($content, 'PT Lama Menunggu'));

        $this->actingAs($admin, 'web')
            ->get(route('admin.verifications', ['status' => 'verified']))
            ->assertStatus(200)
            ->assertSee('PT Sudah Verified')
            ->assertDontSee('PT Lama Menunggu');
    }

    public function test_companies_users_filters_csv_exports_user_detail_and_logs_filter_work(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Utama']);
        $pelamar = User::factory()->create(['role' => 'pelamar', 'name' => 'Rafi Pelamar', 'email' => 'rafi@test.id']);
        $company = Company::factory()->create(['nama' => '=FormulaCorp']);

        $csvCompanies = $this->actingAs($admin, 'web')
            ->get(route('admin.companies.export'));
        $csvCompanies->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvCompanies->headers->get('Content-Type'));
        $csvText = $csvCompanies->streamedContent();
        $this->assertStringContainsString("'=FormulaCorp", $csvText);

        $csvUsers = $this->actingAs($admin, 'web')
            ->get(route('admin.users.export'));
        $csvUsers->assertStatus(200);
        $this->assertStringContainsString('rafi@test.id', $csvUsers->streamedContent());

        // User detail & deactivate with reason
        $this->actingAs($admin, 'web')
            ->get(route('admin.users.show', $pelamar->id))
            ->assertStatus(200)
            ->assertSee('Rafi Pelamar');

        $this->actingAs($admin, 'web')
            ->patch(route('admin.users.toggleActive', $pelamar->id), [
                'reason' => 'Spam lamaran terdeteksi',
            ])
            ->assertSessionHas('status');

        $this->assertFalse($pelamar->fresh()->is_active);
        $this->assertSame(1, $pelamar->fresh()->unreadNotifications()->count());

        // Logs filter
        $this->actingAs($admin, 'web')
            ->get(route('admin.logs.index', ['action' => 'deactivate_user']))
            ->assertStatus(200)
            ->assertSee('Spam lamaran terdeteksi')
            ->assertDontSee('Mengunduh ekspor CSV daftar perusahaan.');
    }

    public function test_admin_can_update_profile_and_change_password_with_current_password_check(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'Admin Lama',
            'email' => 'adminlama@example.test',
            'password' => 'oldsecret123',
        ]);

        $this->actingAs($admin, 'web')
            ->put(route('admin.settings.profile'), [
                'name' => 'Admin Baru',
                'email' => 'adminbaru@example.test',
            ])
            ->assertSessionHas('status');

        $this->assertSame('Admin Baru', $admin->fresh()->name);

        // Wrong current password rejected
        $this->actingAs($admin, 'web')
            ->put(route('admin.settings.password'), [
                'current_password' => 'wrongpass',
                'password' => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])
            ->assertSessionHasErrors('current_password');

        // Correct current password updates hash
        $this->actingAs($admin, 'web')
            ->put(route('admin.settings.password'), [
                'current_password' => 'oldsecret123',
                'password' => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('newsecret123', $admin->fresh()->password));
        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $admin->id,
            'action' => 'update_admin_password',
        ]);
    }
}
