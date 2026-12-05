<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyDocument;
use App\Models\CompanyVerificationEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyRegistrationDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_registration_validates_required_fields_nib_urls_and_pdf_document(): void
    {
        Storage::fake('local');

        // Missing fields & bad NIB / non-http website / non-PDF file
        $this->post('/register', [
            'nama' => 'HR Invalid',
            'email' => 'invalid@corp.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'perusahaan',
            'company_nama' => 'PT Invalid',
            'nib' => '12345',
            'industri' => 'IT',
            'lokasi' => 'Jakarta',
            'alamat' => 'Jl. Kebon Sirih 1',
            'website' => 'javascript:alert(1)',
            'linkedin_url' => 'ftp://linkedin.com/company/x',
            'pic_jabatan' => 'HR',
            'pic_phone' => '081234',
            'legal_document' => UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream'),
        ])->assertSessionHasErrors(['nib', 'website', 'linkedin_url', 'legal_document']);

        $this->assertGuest('web');

        // PDF larger than 2 MB rejected
        $this->post('/register', [
            'nama' => 'HR Large PDF',
            'email' => 'largepdf@corp.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'perusahaan',
            'company_nama' => 'PT Large PDF',
            'nib' => '9876543210123',
            'industri' => 'IT',
            'lokasi' => 'Jakarta',
            'alamat' => 'Jl. Kebon Sirih 2',
            'website' => 'https://largepdf.test',
            'pic_jabatan' => 'HR',
            'pic_phone' => '08123456',
            'legal_document' => UploadedFile::fake()->create('huge.pdf', 3072, 'application/pdf'),
        ])->assertSessionHasErrors('legal_document');
    }

    public function test_company_registration_stores_hashed_legal_pdf_creates_history_and_enforces_document_authorization(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $otherPelamar = User::factory()->create(['role' => 'pelamar']);
        $otherCompanyUser = User::factory()->perusahaan()->create();

        $this->post('/register', [
            'nama' => 'Dewi Lestari',
            'email' => 'dewi@nusantaradev.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'perusahaan',
            'company_nama' => 'PT Nusantara Dev',
            'nib' => '1122334455667',
            'industri' => 'Software House',
            'lokasi' => 'Bandung',
            'alamat' => 'Jl. Asia Afrika No. 10, Bandung',
            'website' => 'https://nusantaradev.test',
            'linkedin_url' => 'https://linkedin.com/company/nusantaradev',
            'pic_jabatan' => 'Head of People',
            'pic_phone' => '081299988877',
            'deskripsi' => 'Studio perangkat lunak.',
            'legal_document' => UploadedFile::fake()->create('Akta Pendirian PT.pdf', 200, 'application/pdf'),
        ])->assertRedirect(route('jobs.index'));

        $owner = User::where('email', 'dewi@nusantaradev.test')->firstOrFail();
        $company = Company::where('user_id', $owner->id)->firstOrFail();
        $document = CompanyDocument::where('company_id', $company->id)->firstOrFail();

        $this->assertSame('1122334455667', $company->nib);
        $this->assertStringStartsWith('company_docs/', $document->path);
        $this->assertNotSame('company_docs/Akta Pendirian PT.pdf', $document->path);
        Storage::disk('local')->assertExists($document->path);

        $this->assertDatabaseHas('company_verification_events', [
            'company_id' => $company->id,
            'action' => CompanyVerificationEvent::ACTION_SUBMITTED,
        ]);

        // Duplicate NIB is rejected
        $this->post('/logout');
        $this->post('/register', [
            'nama' => 'Duplikat PIC',
            'email' => 'dup@other.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'perusahaan',
            'company_nama' => 'PT Lain',
            'nib' => '1122334455667',
            'industri' => 'IT',
            'lokasi' => 'Jakarta',
            'alamat' => 'Jl. Lain 1',
            'website' => 'https://other.test',
            'pic_jabatan' => 'HR',
            'pic_phone' => '081200011122',
            'legal_document' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('nib');

        // Document access authorization
        $this->get(route('company.documents.download', $document->id))->assertRedirect(route('login'));

        $this->actingAs($otherPelamar, 'web')
            ->get(route('company.documents.download', $document->id))
            ->assertStatus(403);

        $this->actingAs($otherCompanyUser, 'web')
            ->get(route('company.documents.download', $document->id))
            ->assertStatus(403);

        $this->actingAs($owner, 'web')
            ->get(route('company.documents.download', $document->id))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($admin, 'web')
            ->get(route('company.documents.download', ['id' => $document->id, 'inline' => 1]))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_company_in_revision_or_rejected_state_can_resubmit_and_api_register_remains_compatible(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $companyUser = User::factory()->perusahaan()->create();
        $company = Company::factory()->create([
            'user_id' => $companyUser->id,
            'nib' => '7788990011223',
            'verification_status' => Company::VERIFICATION_REVISION,
            'rejection_reason' => 'Mohon unggah ulang NIB terbaru.',
            'verified_at' => null,
        ]);

        $this->actingAs($companyUser, 'web')
            ->get(route('company.dashboard'))
            ->assertStatus(200)
            ->assertSee('Perlu Perbaikan')
            ->assertSee('Ajukan Ulang Verifikasi');

        $this->actingAs($companyUser, 'web')
            ->post(route('company.resubmit'), [
                'nama' => $company->nama,
                'nib' => '7788990011223',
                'industri' => 'Fintech',
                'lokasi' => 'Jakarta',
                'alamat' => 'Jl. Gatot Subroto No. 99',
                'website' => 'https://fintech-example.test',
                'pic_nama' => 'Bambang HR',
                'pic_jabatan' => 'HR Director',
                'pic_phone' => '081233344455',
                'legal_document' => UploadedFile::fake()->create('nib-revisi.pdf', 180, 'application/pdf'),
                'resubmit_notes' => 'Sudah kami unggah dokumen NIB versi jelas.',
            ])
            ->assertRedirect(route('company.dashboard'));

        $freshCompany = $company->fresh();
        $this->assertSame(Company::VERIFICATION_PENDING, $freshCompany->verification_status);
        $this->assertNull($freshCompany->rejection_reason);
        $this->assertSame(1, $freshCompany->documents()->count());
        $this->assertDatabaseHas('company_verification_events', [
            'company_id' => $company->id,
            'action' => CompanyVerificationEvent::ACTION_RESUBMITTED,
        ]);
        $this->assertSame(1, $admin->fresh()->unreadNotifications()->count());

        // Existing API register still works without breaking contract
        $this->postJson('/api/register', [
            'nama' => 'API Company User',
            'email' => 'apicompany@example.test',
            'password' => 'password123',
            'role' => 'perusahaan',
            'company_nama' => 'API Corp',
            'lokasi' => 'Surabaya',
        ])->assertStatus(201);
    }
}
