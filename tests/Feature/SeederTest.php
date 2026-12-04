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

        $this->assertSame(2, User::count());
        $this->assertSame(1, Company::count());
        $this->assertSame(5, Job::count());

        $this->assertDatabaseHas('users', [
            'email' => 'perusahaan@example.com',
            'role' => 'perusahaan',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'pelamar@example.com',
            'role' => 'pelamar',
        ]);
    }
}
