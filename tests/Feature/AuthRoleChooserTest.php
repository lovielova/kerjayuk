<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthRoleChooserTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_and_login_pages_display_role_chooser_cards(): void
    {
        $this->get('/register')
            ->assertStatus(200)
            ->assertSee('Aku Pelamar')
            ->assertSee('Aku Perusahaan');

        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Aku Pelamar')
            ->assertSee('Aku Perusahaan');
    }

    public function test_login_rejects_mismatched_role_selection_with_clear_message(): void
    {
        $pelamar = User::factory()->create([
            'email' => 'mhs@example.test',
            'password' => 'password123',
            'role' => 'pelamar',
        ]);

        $perusahaan = User::factory()->perusahaan()->create([
            'email' => 'corp@example.test',
            'password' => 'password123',
        ]);

        $this->post('/login', [
            'email' => $pelamar->email,
            'password' => 'password123',
            'role' => 'perusahaan',
        ])->assertSessionHasErrors('email');
        $this->assertGuest('web');

        $this->post('/login', [
            'email' => $perusahaan->email,
            'password' => 'password123',
            'role' => 'pelamar',
        ])->assertSessionHasErrors('email');
        $this->assertGuest('web');

        $this->post('/login', [
            'email' => $perusahaan->email,
            'password' => 'password123',
            'role' => 'perusahaan',
        ])->assertRedirect(route('jobs.index'));
        $this->assertAuthenticatedAs($perusahaan, 'web');
    }

    public function test_admin_cannot_register_via_web_and_uses_dedicated_admin_login(): void
    {
        $this->post('/register', [
            'nama' => 'Fake Admin',
            'email' => 'fakeadmin@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'fakeadmin@example.test']);

        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password123',
            'role' => 'pelamar',
        ])->assertSessionHasErrors('email');
        $this->assertGuest('web');

        $pelamar = User::factory()->create([
            'email' => 'nonadmin@example.test',
            'password' => 'password123',
            'role' => 'pelamar',
        ]);

        $this->post('/admin/login', [
            'email' => $pelamar->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest('web');

        $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertRedirect(route('jobs.index'));
        $this->assertAuthenticatedAs($admin, 'web');
    }
}
