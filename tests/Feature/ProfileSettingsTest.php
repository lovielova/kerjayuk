<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_roles_can_update_account_with_unique_email_and_change_password(): void
    {
        $other = User::factory()->create(['email' => 'taken@example.test']);
        $pelamar = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'pelamar-settings@example.test',
            'password' => 'oldpass123',
            'role' => 'pelamar',
        ]);

        $this->actingAs($pelamar, 'web')
            ->get(route('profile.edit'))
            ->assertStatus(200)
            ->assertSee('Profil & Pengaturan');

        $this->actingAs($pelamar, 'web')
            ->put(route('profile.account.update'), [
                'name' => 'Nama Baru',
                'email' => $other->email,
            ])
            ->assertSessionHasErrors('email');

        $this->actingAs($pelamar, 'web')
            ->put(route('profile.account.update'), [
                'name' => 'Nama Baru',
                'email' => 'pelamar-baru@example.test',
            ])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'id' => $pelamar->id,
            'name' => 'Nama Baru',
            'email' => 'pelamar-baru@example.test',
        ]);

        $this->actingAs($pelamar, 'web')
            ->put(route('profile.password.update'), [
                'current_password' => 'wrongpass',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($pelamar, 'web')
            ->put(route('profile.password.update'), [
                'current_password' => 'oldpass123',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertSessionHas('status');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'web')
            ->get(route('profile.edit'))
            ->assertStatus(200);
    }

    public function test_pelamar_can_update_profile_fields_and_sees_completion_percentage(): void
    {
        $pelamar = User::factory()->create([
            'name' => 'Dina Mahasiswa',
            'role' => 'pelamar',
        ]);

        $this->actingAs($pelamar, 'web')
            ->put(route('profile.pelamar.update'), [
                'portfolio_url' => 'not-a-valid-url',
            ])
            ->assertSessionHasErrors('portfolio_url');

        $this->actingAs($pelamar, 'web')
            ->put(route('profile.pelamar.update'), [
                'phone' => '08123456789',
                'kota' => 'Bandung',
                'kampus' => 'ITB',
                'jurusan' => 'Informatika',
                'tahun_lulus' => 2027,
                'bio' => 'Tertarik backend & DevOps.',
                'portfolio_url' => 'https://dina.dev',
                'linkedin_url' => 'https://linkedin.com/in/dina',
            ])
            ->assertSessionHas('status');

        $pelamar->refresh();
        $this->assertSame(100, $pelamar->profileCompletionPercentage());

        $this->actingAs($pelamar, 'web')
            ->get(route('profile.edit'))
            ->assertStatus(200)
            ->assertSee('100% Lengkap');
    }

    public function test_company_can_update_extended_profile_and_public_company_page_works(): void
    {
        $companyUser = User::factory()->perusahaan()->create();
        $company = Company::factory()->create(['user_id' => $companyUser->id]);
        $job = Job::factory()->create(['company_id' => $company->id, 'judul' => 'Cloud Intern']);

        $this->actingAs($companyUser, 'web')
            ->put(route('profile.company.update'), [
                'nama' => 'PT Awan Nusantara',
                'lokasi' => 'Jakarta',
                'industri' => 'Cloud Computing',
                'website' => 'https://awannusantara.test',
                'ukuran' => '51-200 karyawan',
                'kontak' => 'hr@awannusantara.test',
                'deskripsi' => 'Membangun infrastruktur cloud Indonesia.',
            ])
            ->assertSessionHas('status');

        $this->get(route('companies.show', $company->id))
            ->assertStatus(200)
            ->assertSee('PT Awan Nusantara')
            ->assertSee('Cloud Computing')
            ->assertSee('51-200 karyawan')
            ->assertSee('Cloud Intern');

        $this->get(route('jobs.show', $job->id))
            ->assertStatus(200)
            ->assertSee(route('companies.show', $company->id));
    }

    public function test_account_deletion_requires_password_and_preserves_other_company_data(): void
    {
        $companyUser = User::factory()->perusahaan()->create();
        $company = Company::factory()->create(['user_id' => $companyUser->id, 'nama' => 'PT Tetap Aman']);
        $job = Job::factory()->create(['company_id' => $company->id]);

        $pelamar = User::factory()->create([
            'password' => 'secret123',
            'role' => 'pelamar',
        ]);
        $application = Application::factory()->create([
            'job_id' => $job->id,
            'user_id' => $pelamar->id,
        ]);

        $this->actingAs($pelamar, 'web')
            ->delete(route('profile.destroy'), ['password' => 'salah'])
            ->assertSessionHasErrors('password');
        $this->assertDatabaseHas('users', ['id' => $pelamar->id]);

        $this->actingAs($pelamar, 'web')
            ->delete(route('profile.destroy'), ['password' => 'secret123'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('jobs.index'));

        $this->assertGuest('web');
        $this->assertDatabaseMissing('users', ['id' => $pelamar->id]);
        $this->assertDatabaseMissing('applications', ['id' => $application->id]);
        $this->assertDatabaseHas('companies', ['id' => $company->id, 'nama' => 'PT Tetap Aman']);
        $this->assertDatabaseHas('jobs', ['id' => $job->id]);
    }
}
