<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_as_pelamar_via_web(): void
    {
        $response = $this->post('/register', [
            'nama' => 'Siti Pelamar',
            'email' => 'siti@mahasiswa.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'pelamar',
        ]);

        $response->assertRedirect(route('jobs.index'));
        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'email' => 'siti@mahasiswa.test',
            'role' => 'pelamar',
        ]);
    }

    public function test_user_can_register_as_perusahaan_and_creates_company_via_web(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');

        $response = $this->post('/register', [
            'nama' => 'HR Studio Ceria',
            'email' => 'hr@studioceria.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'perusahaan',
            'company_nama' => 'Studio Ceria',
            'nib' => '1234567890111',
            'industri' => 'Desain Kreatif',
            'lokasi' => 'Bandung',
            'alamat' => 'Jl. Braga No. 15, Bandung',
            'website' => 'https://studioceria.test',
            'linkedin_url' => 'https://linkedin.com/company/studioceria',
            'pic_jabatan' => 'HR Manager',
            'pic_phone' => '081234567890',
            'legal_document' => \Illuminate\Http\UploadedFile::fake()->create('nib-studio.pdf', 150, 'application/pdf'),
        ]);

        $response->assertRedirect(route('jobs.index'));
        $this->assertAuthenticated();

        $user = User::where('email', 'hr@studioceria.test')->firstOrFail();
        $this->assertSame('perusahaan', $user->role);

        $this->assertDatabaseHas('companies', [
            'user_id' => $user->id,
            'nama' => 'Studio Ceria',
            'lokasi' => 'Bandung',
            'nib' => '1234567890111',
        ]);
    }

    public function test_user_can_login_and_logout_via_web_session(): void
    {
        $user = User::factory()->create([
            'email' => 'login@mahasiswa.test',
            'password' => 'password123',
            'role' => 'pelamar',
        ]);

        $this->post('/login', [
            'email' => 'login@mahasiswa.test',
            'password' => 'password123',
        ])->assertRedirect(route('jobs.index'));

        $this->assertAuthenticatedAs($user, 'web');

        $this->post('/logout')->assertRedirect(route('jobs.index'));
        $this->assertGuest('web');
    }

    public function test_navbar_displays_auth_links_appropriately(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('Masuk')->assertSee('Daftar');

        $pelamar = User::factory()->create(['name' => 'Rina Pelamar', 'role' => 'pelamar']);
        $this->actingAs($pelamar, 'web')
            ->get('/')
            ->assertStatus(200)
            ->assertSee('Rina Pelamar')
            ->assertSee('Keluar')
            ->assertDontSee('Masuk');
    }
}
