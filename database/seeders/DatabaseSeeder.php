<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Seeder;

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
            ]
        );

        User::firstOrCreate(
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

        foreach ($sampleJobs as $jobData) {
            Job::updateOrCreate(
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
    }
}
