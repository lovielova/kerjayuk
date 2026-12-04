<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_can_create_update_and_delete_job(): void
    {
        $registerResponse = $this->postJson('/api/register', [
            'nama' => 'PT Maju Bersama',
            'email' => 'hr@majubersama.test',
            'password' => 'password123',
            'role' => 'perusahaan',
            'lokasi' => 'Jakarta',
        ]);

        $registerResponse->assertStatus(201);
        $token = $registerResponse->json('token');

        $createResponse = $this->withToken($token)->postJson('/api/jobs', [
            'judul' => 'Backend Intern',
            'deskripsi' => 'Membangun REST API dengan Laravel 11.',
            'lokasi' => 'Jakarta',
            'tipe' => 'magang',
            'deadline' => now()->addDays(10)->toDateTimeString(),
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('data.judul', 'Backend Intern')
            ->assertJsonPath('data.status', 'buka');

        $jobId = $createResponse->json('data.id');

        $otherCompanyUser = User::factory()->perusahaan()->create();
        Company::factory()->create(['user_id' => $otherCompanyUser->id]);
        $otherToken = $otherCompanyUser->createToken('other-token')->plainTextToken;

        auth()->forgetGuards();
        $this->withToken($otherToken)->putJson("/api/jobs/{$jobId}", [
            'judul' => 'Unauthorized Edit',
        ])->assertStatus(403);

        auth()->forgetGuards();
        $this->withToken($token)->putJson("/api/jobs/{$jobId}", [
            'judul' => 'Backend Intern (Updated)',
            'status' => 'tutup',
        ])->assertStatus(200)
            ->assertJsonPath('data.judul', 'Backend Intern (Updated)')
            ->assertJsonPath('data.status', 'tutup');

        $this->withToken($token)->deleteJson("/api/jobs/{$jobId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('jobs', ['id' => $jobId]);
    }

    public function test_jobs_can_be_filtered_by_location_type_and_keyword(): void
    {
        $company = Company::factory()->create();

        Job::factory()->create([
            'company_id' => $company->id,
            'judul' => 'Backend Laravel Intern',
            'deskripsi' => 'Mengembangkan API dengan Laravel.',
            'lokasi' => 'Jakarta',
            'tipe' => 'magang',
        ]);

        Job::factory()->create([
            'company_id' => $company->id,
            'judul' => 'UI Designer Part-Time',
            'deskripsi' => 'Membuat desain antarmuka Figma.',
            'lokasi' => 'Bandung',
            'tipe' => 'paruh_waktu',
        ]);

        Job::factory()->create([
            'company_id' => $company->id,
            'judul' => 'DevOps Intern',
            'deskripsi' => 'Mengelola pipeline Docker dan Laravel deployment.',
            'lokasi' => 'Bandung',
            'tipe' => 'magang',
        ]);

        $byLocation = $this->getJson('/api/jobs?lokasi=Bandung');
        $byLocation->assertStatus(200)->assertJsonCount(2, 'data');

        $byType = $this->getJson('/api/jobs?tipe=paruh_waktu');
        $byType->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul', 'UI Designer Part-Time');

        $byKeyword = $this->getJson('/api/jobs?q=Laravel');
        $byKeyword->assertStatus(200)->assertJsonCount(2, 'data');

        $combined = $this->getJson('/api/jobs?lokasi=Bandung&tipe=magang&q=Docker');
        $combined->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul', 'DevOps Intern');
    }
}
