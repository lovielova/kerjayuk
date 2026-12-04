<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database idempotently.
     */
    public function run(): void
    {
        $companyUser = User::firstOrCreate(
            ['email' => 'perusahaan@example.com'],
            [
                'name' => 'HR Tech Nusantara',
                'password' => 'password',
                'role' => 'perusahaan',
            ]
        );

        $company = Company::firstOrCreate(
            ['user_id' => $companyUser->id],
            [
                'nama' => 'PT Tech Nusantara',
                'deskripsi' => 'Perusahaan teknologi yang membuka kesempatan magang dan kerja paruh waktu untuk mahasiswa.',
                'lokasi' => 'Jakarta',
                'verification_status' => Company::VERIFICATION_VERIFIED,
                'verified_at' => now(),
            ]
        );

        if ($company->verification_status !== Company::VERIFICATION_VERIFIED) {
            $company->update([
                'verification_status' => Company::VERIFICATION_VERIFIED,
                'verified_at' => $company->verified_at ?? now(),
            ]);
        }

        $pelamarUser = User::firstOrCreate(
            ['email' => 'pelamar@example.com'],
            [
                'name' => 'Budi Mahasiswa',
                'password' => 'password',
                'role' => 'pelamar',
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
            $sampleCvPath = 'cv/sample-budi.pdf';
            if (! Storage::disk('local')->exists($sampleCvPath)) {
                Storage::disk('local')->put($sampleCvPath, "%PDF-1.4\n% Sample CV KerjaYuk\n");
            }
            @chmod(storage_path('app/private/cv'), 0777);
            @chmod(storage_path('app/private/'.$sampleCvPath), 0666);

            Application::firstOrCreate(
                [
                    'job_id' => $seededJobs[0]->id,
                    'user_id' => $pelamarUser->id,
                ],
                [
                    'path_cv' => $sampleCvPath,
                    'pesan' => 'Halo tim HR, saya mahasiswa semester 6 yang siap belajar backend Laravel.',
                    'status' => Application::STATUS_DIKIRIM,
                ]
            );
        }
    }
}
