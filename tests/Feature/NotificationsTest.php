<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use App\Notifications\KerjaYukNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_applicant_receives_database_notifications_for_status_message_and_followup(): void
    {
        $companyUser = User::factory()->perusahaan()->create();
        $company = Company::factory()->create(['user_id' => $companyUser->id]);
        $job = Job::factory()->create(['company_id' => $company->id, 'judul' => 'DevOps Intern']);
        $pelamar = User::factory()->create(['role' => 'pelamar']);

        $application = Application::factory()->create([
            'job_id' => $job->id,
            'user_id' => $pelamar->id,
            'status' => Application::STATUS_DIKIRIM,
        ]);

        $this->actingAs($companyUser, 'web')
            ->patch(route('company.applications.status', $application->id), [
                'status' => Application::STATUS_DITINJAU,
            ]);

        $this->actingAs($companyUser, 'web')
            ->post(route('applications.messages.store', $application->id), [
                'body' => 'Mohon hadir sesi diskusi singkat.',
            ]);

        $this->actingAs($companyUser, 'web')
            ->patch(route('company.applications.status', $application->id), [
                'status' => Application::STATUS_DITERIMA,
            ]);

        $this->actingAs($companyUser, 'web')
            ->put(route('company.applications.followup', $application->id), [
                'followup_type' => 'wawancara',
                'followup_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
                'followup_location' => 'https://meet.google.com/demo',
                'followup_pic' => 'HR KerjaYuk',
            ]);

        $this->assertSame(4, $pelamar->fresh()->unreadNotifications()->count());

        $this->actingAs($pelamar, 'web')
            ->get(route('notifications.index'))
            ->assertStatus(200)
            ->assertSee('Status Lamaran Diperbarui')
            ->assertSee('Pesan Baru di Lamaran')
            ->assertSee('Jadwal Tindak Lanjut Diterima');
    }

    public function test_company_receives_database_notifications_for_application_message_and_followup_response(): void
    {
        Storage::fake('local');

        $companyUser = User::factory()->perusahaan()->create();
        $company = Company::factory()->create(['user_id' => $companyUser->id]);
        $job = Job::factory()->create(['company_id' => $company->id, 'deadline' => now()->addDays(5)]);
        $pelamar = User::factory()->create(['role' => 'pelamar', 'name' => 'Raka Pelamar']);

        $this->actingAs($pelamar, 'web')
            ->post("/jobs/{$job->id}/apply", [
                'cv' => UploadedFile::fake()->create('raka.pdf', 150, 'application/pdf'),
            ]);

        $application = Application::where('job_id', $job->id)->where('user_id', $pelamar->id)->firstOrFail();

        $application->update(['status' => Application::STATUS_DITINJAU]);

        $this->actingAs($pelamar, 'web')
            ->post(route('applications.messages.store', $application->id), [
                'body' => 'Terima kasih sudah meninjau CV saya.',
            ]);

        $application->update([
            'status' => Application::STATUS_DITERIMA,
            'followup_type' => 'onboarding',
            'followup_at' => now()->addDays(2),
            'followup_location' => 'Kantor Jakarta',
            'followup_pic' => 'HR',
        ]);

        $this->actingAs($pelamar, 'web')
            ->post(route('applications.followup.respond', $application->id), [
                'response' => 'hadir',
            ]);

        $this->assertSame(3, $companyUser->fresh()->unreadNotifications()->count());

        $this->actingAs($companyUser, 'web')
            ->get(route('notifications.index'))
            ->assertStatus(200)
            ->assertSee('Lamaran Baru Masuk')
            ->assertSee('Pesan Baru di Lamaran')
            ->assertSee('Respons Tindak Lanjut Pelamar');
    }

    public function test_admin_receives_notification_on_new_company_registration_and_mark_read_works(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/register', [
            'nama' => 'HR Startup Baru',
            'email' => 'startupbaru@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'perusahaan',
            'company_nama' => 'PT Startup Baru',
            'nib' => '2234567890111',
            'industri' => 'Teknologi',
            'lokasi' => 'Jakarta',
            'alamat' => 'Jl. Sudirman No. 1',
            'website' => 'https://startupbaru.example.test',
            'pic_jabatan' => 'HR Lead',
            'pic_phone' => '081234567891',
            'legal_document' => UploadedFile::fake()->create('legal.pdf', 120, 'application/pdf'),
        ])->assertRedirect(route('jobs.index'));

        $this->assertSame(1, $admin->fresh()->unreadNotifications()->count());
        $notif = $admin->fresh()->unreadNotifications()->firstOrFail();

        $this->actingAs($admin, 'web')
            ->post(route('notifications.read', $notif->id))
            ->assertRedirect();

        $this->assertSame(0, $admin->fresh()->unreadNotifications()->count());

        $admin->notify(new KerjaYukNotification('Test 1', 'Pesan 1', '/'));
        $admin->notify(new KerjaYukNotification('Test 2', 'Pesan 2', '/'));
        $this->assertSame(2, $admin->fresh()->unreadNotifications()->count());

        $this->actingAs($admin, 'web')
            ->post(route('notifications.readAll'))
            ->assertRedirect();

        $this->assertSame(0, $admin->fresh()->unreadNotifications()->count());
    }
}
