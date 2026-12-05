<?php

namespace Database\Seeders;

use App\Models\AdminActivityLog;
use App\Models\Application;
use App\Models\Company;
use App\Models\CompanyDocument;
use App\Models\CompanyVerificationEvent;
use App\Models\Job;
use App\Models\JobReport;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database idempotently without touching local storage files.
     */
    public function run(): void
    {
        $this->call(AdminSeeder::class);

        $adminUser = User::where('email', 'admin@example.com')->first();

        $companyUser = User::firstOrCreate(
            ['email' => 'perusahaan@example.com'],
            [
                'name' => 'HR Tech Nusantara',
                'password' => 'password',
                'role' => 'perusahaan',
                'is_active' => true,
            ]
        );

        $company = Company::updateOrCreate(
            ['user_id' => $companyUser->id],
            [
                'nama' => 'PT Tech Nusantara',
                'nib' => '1234567890123',
                'deskripsi' => 'Perusahaan teknologi yang membuka kesempatan magang dan kerja paruh waktu untuk mahasiswa.',
                'lokasi' => 'Jakarta',
                'alamat' => 'Jl. Jenderal Sudirman Kav. 52-53, Jakarta Selatan',
                'industri' => 'Teknologi Informasi',
                'website' => 'https://technusantara.example.com',
                'linkedin_url' => 'https://linkedin.com/company/tech-nusantara',
                'ukuran' => '51-200 karyawan',
                'kontak' => '021-5550100',
                'pic_nama' => 'HR Tech Nusantara',
                'pic_jabatan' => 'Talent Acquisition Lead',
                'pic_phone' => '081234567801',
                'verification_status' => Company::VERIFICATION_VERIFIED,
                'rejection_reason' => null,
                'verified_at' => now(),
            ]
        );

        CompanyDocument::firstOrCreate(
            [
                'company_id' => $company->id,
                'original_name' => 'nib-tech-nusantara.pdf',
            ],
            [
                'path' => 'company_docs/seed-tech-nusantara.pdf',
                'size' => 142000,
                'mime_type' => 'application/pdf',
                'uploaded_at' => now()->subDays(5),
            ]
        );

        CompanyVerificationEvent::firstOrCreate(
            [
                'company_id' => $company->id,
                'action' => CompanyVerificationEvent::ACTION_APPROVED,
            ],
            [
                'admin_id' => $adminUser?->id,
                'notes' => 'Legalitas NIB dan domain perusahaan telah diverifikasi.',
            ]
        );

        $pelamarUser = User::firstOrCreate(
            ['email' => 'pelamar@example.com'],
            [
                'name' => 'Budi Mahasiswa',
                'password' => 'password',
                'role' => 'pelamar',
                'is_active' => true,
                'kampus' => 'Institut Teknologi Bandung',
                'jurusan' => 'Teknik Informatika',
                'kota' => 'Bandung',
                'tahun_lulus' => 2027,
                'phone' => '081298765432',
            ]
        );

        $secondPelamar = User::firstOrCreate(
            ['email' => 'sari.mahasiswa@example.com'],
            [
                'name' => 'Sari Putri',
                'password' => 'password',
                'role' => 'pelamar',
                'is_active' => true,
                'kampus' => 'Universitas Indonesia',
                'jurusan' => 'Sistem Informasi',
                'kota' => 'Depok',
                'tahun_lulus' => 2027,
                'phone' => '081355501122',
            ]
        );

        $sampleJobs = [
            [
                'judul' => 'Backend Developer Intern (Laravel)',
                'deskripsi' => 'Membantu pengembangan REST API menggunakan Laravel 11 dan MySQL.',
                'lokasi' => 'Jakarta',
                'tipe' => 'magang',
                'deadline' => now()->addDays(14),
            ],
            [
                'judul' => 'UI/UX Designer Part-Time',
                'deskripsi' => 'Merancang antarmuka web dan mobile bersama tim produk secara paruh waktu.',
                'lokasi' => 'Bandung',
                'tipe' => 'paruh_waktu',
                'deadline' => now()->addDays(21),
            ],
            [
                'judul' => 'Frontend Web Intern',
                'deskripsi' => 'Mengembangkan halaman web responsif dengan HTML, CSS, dan JavaScript.',
                'lokasi' => 'Yogyakarta',
                'tipe' => 'magang',
                'deadline' => now()->addDays(10),
            ],
            [
                'judul' => 'Social Media Content Part-Time',
                'deskripsi' => 'Membuat konten edukasi dan mengelola jadwal publikasi media sosial kampus.',
                'lokasi' => 'Surabaya',
                'tipe' => 'paruh_waktu',
                'deadline' => now()->addDays(30),
            ],
            [
                'judul' => 'QA Engineer Intern',
                'deskripsi' => 'Menulis skenario pengujian dan menguji endpoint API sebelum rilis.',
                'lokasi' => 'Jakarta',
                'tipe' => 'magang',
                'deadline' => now()->addDays(18),
            ],
        ];

        $seededJobs = [];
        foreach ($sampleJobs as $jobData) {
            $seededJobs[] = Job::updateOrCreate(
                [
                    'company_id' => $company->id,
                    'judul' => $jobData['judul'],
                ],
                [
                    'deskripsi' => $jobData['deskripsi'],
                    'lokasi' => $jobData['lokasi'],
                    'tipe' => $jobData['tipe'],
                    'deadline' => $jobData['deadline'],
                    'status' => 'buka',
                ]
            );
        }

        if (isset($seededJobs[0])) {
            Application::firstOrCreate(
                [
                    'job_id' => $seededJobs[0]->id,
                    'user_id' => $pelamarUser->id,
                ],
                [
                    'path_cv' => 'cv/sample-budi.pdf',
                    'pesan' => 'Halo tim HR, saya mahasiswa semester 6 yang siap belajar backend Laravel.',
                    'status' => Application::STATUS_DIKIRIM,
                ]
            );
        }

        if (isset($seededJobs[1])) {
            Application::firstOrCreate(
                [
                    'job_id' => $seededJobs[1]->id,
                    'user_id' => $secondPelamar->id,
                ],
                [
                    'path_cv' => 'cv/sample-sari.pdf',
                    'pesan' => 'Saya terbiasa merancang wireframe di Figma untuk proyek kampus.',
                    'status' => Application::STATUS_DITINJAU,
                ]
            );
        }

        $demoCompanies = [
            [
                'email' => 'hr@karyamudadigital.example.com',
                'name' => 'Rina Kartika',
                'nama' => 'PT Karya Muda Digital',
                'nib' => '2345678901234',
                'industri' => 'Edukasi & EdTech',
                'lokasi' => 'Bandung',
                'alamat' => 'Jl. Dago No. 88, Bandung',
                'website' => 'https://karyamudadigital.example.com',
                'linkedin_url' => 'https://linkedin.com/company/karya-muda-digital',
                'pic_jabatan' => 'HR Coordinator',
                'pic_phone' => '081200010001',
                'deskripsi' => 'Platform pembelajaran digital untuk mahasiswa dan fresh graduate.',
                'status' => Company::VERIFICATION_PENDING,
                'reason' => null,
                'doc_name' => 'legalitas-karya-muda.pdf',
                'event_action' => CompanyVerificationEvent::ACTION_SUBMITTED,
                'event_notes' => 'Menunggu pemeriksaan admin (lebih dari 3 hari).',
                'days_ago' => 4,
            ],
            [
                'email' => 'kilatsukses.hr@gmail.com',
                'name' => 'Doni Pratama',
                'nama' => 'CV Kilat Sukses',
                'nib' => '3456789012345',
                'industri' => 'Perdagangan Retail',
                'lokasi' => 'Surabaya',
                'alamat' => 'Jl. Basuki Rahmat No. 12, Surabaya',
                'website' => 'https://kilatsukses-store.example.com',
                'linkedin_url' => null,
                'pic_jabatan' => 'Owner',
                'pic_phone' => '081200020002',
                'deskripsi' => null,
                'status' => Company::VERIFICATION_PENDING,
                'reason' => null,
                'doc_name' => 'akta-kilat-sukses.pdf',
                'event_action' => CompanyVerificationEvent::ACTION_SUBMITTED,
                'event_notes' => 'Menggunakan email gratis; perlu tinjauan kecocokan domain.',
                'days_ago' => 1,
            ],
            [
                'email' => 'verifikasi@sentosaabadi.example.com',
                'name' => 'Hendra Wijaya',
                'nama' => 'PT Sentosa Abadi',
                'nib' => '4567890123456',
                'industri' => 'Logistik',
                'lokasi' => 'Semarang',
                'alamat' => 'Jl. Pemuda No. 45, Semarang',
                'website' => 'https://sentosaabadi.example.com',
                'linkedin_url' => 'https://linkedin.com/company/sentosa-abadi',
                'pic_jabatan' => 'People Partner',
                'pic_phone' => '081200030003',
                'deskripsi' => 'Perusahaan logistik regional.',
                'status' => Company::VERIFICATION_REJECTED,
                'reason' => 'Nomor NIB pada dokumen tidak cocok dengan nama badan usaha yang didaftarkan.',
                'doc_name' => 'nib-sentosa.pdf',
                'event_action' => CompanyVerificationEvent::ACTION_REJECTED,
                'event_notes' => 'Ditolak karena perbedaan data NIB.',
                'days_ago' => 3,
            ],
            [
                'email' => 'admin@bintangkreatif.example.com',
                'name' => 'Maya Lestari',
                'nama' => 'PT Bintang Kreatif',
                'nib' => '5678901234567',
                'industri' => 'Agensi Kreatif',
                'lokasi' => 'Yogyakarta',
                'alamat' => 'Jl. Kaliurang Km 5, Yogyakarta',
                'website' => 'https://bintangkreatif.example.com',
                'linkedin_url' => 'https://linkedin.com/company/bintang-kreatif',
                'pic_jabatan' => 'Studio Manager',
                'pic_phone' => '081200040004',
                'deskripsi' => 'Agensi desain dan konten digital.',
                'status' => Company::VERIFICATION_REVISION,
                'reason' => 'Mohon unggah ulang dokumen NIB PDF yang tidak terpotong.',
                'doc_name' => 'legalitas-bintang-kreatif.pdf',
                'event_action' => CompanyVerificationEvent::ACTION_REVISION_REQUESTED,
                'event_notes' => 'Diminta perbaikan dokumen legalitas.',
                'days_ago' => 2,
            ],
        ];

        foreach ($demoCompanies as $item) {
            $owner = User::firstOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'password' => 'password',
                    'role' => 'perusahaan',
                    'is_active' => true,
                ]
            );

            $seededCompany = Company::firstOrCreate(
                ['user_id' => $owner->id],
                [
                    'nama' => $item['nama'],
                    'nib' => $item['nib'],
                    'industri' => $item['industri'],
                    'lokasi' => $item['lokasi'],
                    'alamat' => $item['alamat'],
                    'website' => $item['website'],
                    'linkedin_url' => $item['linkedin_url'],
                    'pic_nama' => $item['name'],
                    'pic_jabatan' => $item['pic_jabatan'],
                    'pic_phone' => $item['pic_phone'],
                    'kontak' => $item['pic_phone'],
                    'deskripsi' => $item['deskripsi'],
                    'verification_status' => $item['status'],
                    'rejection_reason' => $item['reason'],
                ]
            );

            // Preserve expected initial created_at age for pending queue visualization if freshly created
            if ($seededCompany->wasRecentlyCreated && $item['days_ago'] > 0) {
                $seededCompany->timestamps = false;
                $seededCompany->forceFill(['created_at' => now()->subDays($item['days_ago'])])->saveQuietly();
                $seededCompany->timestamps = true;
            }

            CompanyDocument::firstOrCreate(
                [
                    'company_id' => $seededCompany->id,
                    'original_name' => $item['doc_name'],
                ],
                [
                    'path' => 'company_docs/seed-'.$seededCompany->id.'.pdf',
                    'size' => 118500,
                    'mime_type' => 'application/pdf',
                    'uploaded_at' => now()->subDays($item['days_ago']),
                ]
            );

            CompanyVerificationEvent::firstOrCreate(
                [
                    'company_id' => $seededCompany->id,
                    'action' => $item['event_action'],
                ],
                [
                    'admin_id' => in_array($item['event_action'], [CompanyVerificationEvent::ACTION_REJECTED, CompanyVerificationEvent::ACTION_REVISION_REQUESTED], true)
                        ? $adminUser?->id
                        : null,
                    'notes' => $item['event_notes'],
                ]
            );
        }

        if (isset($seededJobs[4])) {
            JobReport::firstOrCreate(
                [
                    'job_id' => $seededJobs[4]->id,
                    'user_id' => $pelamarUser->id,
                ],
                [
                    'reason' => 'informasi_palsu',
                    'description' => 'Contoh laporan demo: deskripsi jadwal kerja perlu diperjelas.',
                    'status' => JobReport::STATUS_BARU,
                ]
            );
        }

        if (isset($seededJobs[3])) {
            JobReport::firstOrCreate(
                [
                    'job_id' => $seededJobs[3]->id,
                    'user_id' => $secondPelamar->id,
                ],
                [
                    'reason' => 'lainnya',
                    'description' => 'Contoh laporan demo: memeriksa ulang detail lokasi penempatan.',
                    'status' => JobReport::STATUS_DITINJAU,
                    'admin_notes' => 'Sedang dikonfirmasi ke PIC perusahaan.',
                ]
            );
        }

        if ($adminUser) {
            AdminActivityLog::firstOrCreate(
                [
                    'admin_id' => $adminUser->id,
                    'action' => 'verify_company_approved',
                    'target_type' => 'company',
                    'target_id' => $company->id,
                ],
                [
                    'details' => "Menyetujui verifikasi perusahaan {$company->nama}.",
                ]
            );
        }
    }
}
