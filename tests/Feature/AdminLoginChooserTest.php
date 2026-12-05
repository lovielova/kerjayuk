<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminLoginChooserTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_shows_three_role_cards_and_register_shows_only_two_with_admin_note(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Aku Pelamar')
            ->assertSee('Aku Perusahaan')
            ->assertSee('Aku Admin');

        $this->get('/register')
            ->assertStatus(200)
            ->assertSee('Aku Pelamar')
            ->assertSee('Aku Perusahaan')
            ->assertSee('Akun admin dibuat oleh sistem')
            ->assertDontSee('Aku Admin');
    }

    public function test_get_admin_login_redirects_to_login_with_admin_role_selected(): void
    {
        $this->get('/admin/login')
            ->assertRedirect(route('login', ['role' => 'admin']));

        $this->get('/login?role=admin')
            ->assertStatus(200)
            ->assertSee('Masuk sebagai Admin');
    }

    public function test_admin_can_login_via_role_chooser_and_redirects_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-chooser@example.test',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password123',
            'role' => 'admin',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'web');
    }

    public function test_non_admin_login_via_admin_path_returns_generic_error_and_is_rate_limited(): void
    {
        $pelamar = User::factory()->create([
            'email' => 'pelamar-try-admin@example.test',
            'password' => 'password123',
            'role' => 'pelamar',
        ]);

        RateLimiter::clear('admin-login:'.$pelamar->email.'|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/login', [
                'email' => $pelamar->email,
                'password' => 'password123',
                'role' => 'admin',
            ]);

            $response->assertSessionHasErrors('email');
            $errors = session('errors')->get('email');
            $this->assertSame('Email atau password salah.', $errors[0]);
            $this->assertGuest('web');
        }

        $throttled = $this->post('/login', [
            'email' => $pelamar->email,
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $throttled->assertSessionHasErrors('email');
        $throttledErrors = session('errors')->get('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', $throttledErrors[0]);
        $this->assertGuest('web');
    }
}
