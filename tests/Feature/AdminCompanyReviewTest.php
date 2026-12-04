<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyDocument;
use App\Models\CompanyVerificationEvent;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCompanyReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_access_company_review_page_and_internal_notes_stay_hidden_from_company(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $companyUser = User::factory()->perusahaan()->create(['email' => 'hr@kreatifindo.example.com']);
        $company = Company::factory()->pending()->create([
            'user_id' => $companyUser->id,
            'nama' => 'PT Kreatif Indo',
            'nib' => '1234567890987',
            'website' => 'https://kreatifindo.example.com',
        ]);

        $this->get(route('admin.companies.show', $company->id))->assertRedirect(route('login'));

        $this->actingAs($pelamar, 'web')
            ->get(route('admin.companies.show', $company->id))
            ->assertStatus(403);

        $this->actingAs($companyUser, 'web')
            ->get(route('admin.companies.show', $company->id))
            ->assertStatus(403);

        $this->actingAs($companyUser, 'web')
            ->put(route('admin.companies.internalNotes', $company->id), [
                'admin_internal_notes' => 'Hack attempt',
            ])
            ->assertStatus(403);

        $secretNote = 'RAHASIA-AUDIT-OSS-2026: Perlu konfirmasi telepon direktur.';

        $this->actingAs($admin, 'web')
            ->put(route('admin.companies.internalNotes', $company->id), [
                'admin_internal_notes' => $secretNote,
            ])
            ->assertSessionHas('status');

        $this->actingAs($admin, 'web')
            ->get(route('admin.companies.show', $company->id))
            ->assertStatus(200)
            ->assertSee($secretNote)
            ->assertSee('Pemeriksaan Otomatis');

        // Company & public pages must NEVER expose admin_internal_notes
        $this->actingAs($companyUser, 'web')
            ->get(route('company.dashboard'))
            ->assertStatus(200)
            ->assertDontSee($secretNote);

        $this->actingAs($companyUser, 'web')
            ->get(route('company.profile.edit'))
            ->assertDontSee($secretNote);

        $this->actingAs($companyUser, 'web')
            ->get(route('profile.edit'))
            ->assertDontSee($secretNote);

        $this->get(route('companies.show', $company->id))
            ->assertStatus(200)
            ->assertDontSee($secretNote);
    }

    public function test_auto_checklist_flags_free_email_and_document_view_download_are_logged(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $companyUser = User::factory()->perusahaan()->create(['email' => 'rekrut@gmail.com']);
        $company = Company::factory()->pending()->create([
            'user_id' => $companyUser->id,
            'nama' => 'CV Bintang Gmail',
            'nib' => '6543210987654',
            'website' => 'https://bintanggml.example.com',
        ]);

        $path = UploadedFile::fake()->create('akta.pdf', 120, 'application/pdf')->store('company_docs', 'local');
        $doc = CompanyDocument::create([
            'company_id' => $company->id,
            'original_name' => 'akta-pendirian.pdf',
            'path' => $path,
            'size' => 122880,
            'mime_type' => 'application/pdf',
            'uploaded_at' => now(),
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.companies.show', $company->id))
            ->assertStatus(200)
            ->assertSee('gmail.com')
            ->assertSee('Peringatan')
            ->assertSee('akta-pendirian.pdf')
            ->assertSee('rel="noopener noreferrer"', false);

        $this->actingAs($admin, 'web')
            ->get(route('company.documents.download', ['id' => $doc->id, 'inline' => 1]))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($admin, 'web')
            ->get(route('company.documents.download', $doc->id))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $admin->id,
            'action' => 'view_company_document',
            'target_id' => $doc->id,
        ]);

        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $admin->id,
            'action' => 'download_company_document',
            'target_id' => $doc->id,
        ]);
    }

    public function test_admin_can_request_revision_approve_and_revoke_verification_hiding_jobs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $companyUser = User::factory()->perusahaan()->create(['email' => 'hr@revokecorp.example.com']);
        $company = Company::factory()->pending()->create([
            'user_id' => $companyUser->id,
            'nama' => 'PT Revoke Test',
            'nib' => '9988776655443',
            'website' => 'https://revokecorp.example.com',
        ]);
        $job = Job::factory()->create([
            'company_id' => $company->id,
            'judul' => 'Junior DevOps Review Job',
            'deadline' => now()->addDays(10),
        ]);

        // 1. Revision requires reason
        $this->actingAs($admin, 'web')
            ->post(route('admin.companies.verify', $company->id), [
                'decision' => 'revision',
            ])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($admin, 'web')
            ->post(route('admin.companies.verify', $company->id), [
                'decision' => 'revision',
                'rejection_reason' => 'Mohon unggah NIB halaman penuh.',
            ])
            ->assertSessionHas('status');

        $this->assertSame(Company::VERIFICATION_REVISION, $company->fresh()->verification_status);
        $this->assertDatabaseHas('company_verification_events', [
            'company_id' => $company->id,
            'action' => CompanyVerificationEvent::ACTION_REVISION_REQUESTED,
        ]);
        $this->assertSame(1, $companyUser->fresh()->unreadNotifications()->count());

        // 2. Approve makes jobs visible publicly
        $this->actingAs($admin, 'web')
            ->post(route('admin.companies.verify', $company->id), [
                'decision' => 'verified',
            ])
            ->assertSessionHas('status');

        $this->assertSame(Company::VERIFICATION_VERIFIED, $company->fresh()->verification_status);
        $this->get('/')->assertSee('Junior DevOps Review Job');

        // 3. Revoke verification hides jobs again and notifies company
        $this->actingAs($admin, 'web')
            ->post(route('admin.companies.verify', $company->id), [
                'decision' => 'revoked',
                'rejection_reason' => 'Terindikasi pelanggaran ketentuan magang.',
            ])
            ->assertSessionHas('status');

        $this->assertSame(Company::VERIFICATION_REJECTED, $company->fresh()->verification_status);
        $this->assertNull($company->fresh()->verified_at);
        $this->assertDatabaseHas('company_verification_events', [
            'company_id' => $company->id,
            'action' => CompanyVerificationEvent::ACTION_REVOKED,
        ]);
        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $admin->id,
            'action' => 'verify_company_revoked',
            'target_id' => $company->id,
        ]);

        $this->post('/logout');
        $this->get('/')->assertDontSee('Junior DevOps Review Job');
        $this->get(route('jobs.show', $job->id))->assertStatus(404);
    }
}
