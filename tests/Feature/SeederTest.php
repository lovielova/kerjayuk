<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_is_idempotent(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(8, User::count());
        $this->assertSame(5, Company::count());
        $this->assertSame(5, Job::count());

        $this->assertDatabaseHas('users', [
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'perusahaan@example.com',
            'role' => 'perusahaan',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'pelamar@example.com',
            'role' => 'pelamar',
        ]);

        $this->assertDatabaseHas('companies', [
            'nama' => 'PT Karya Muda Digital',
            'verification_status' => Company::VERIFICATION_PENDING,
        ]);

        $this->assertDatabaseHas('companies', [
            'nama' => 'PT Bintang Kreatif',
            'verification_status' => Company::VERIFICATION_REVISION,
        ]);
    }
}
