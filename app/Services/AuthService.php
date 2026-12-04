<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use App\Notifications\KerjaYukNotification;
use Illuminate\Support\Facades\DB;

class AuthService
{
    /**
     * Validation rules shared between web and API registration.
     *
     * @return array<string, mixed>
     */
    public function registrationRules(bool $requirePasswordConfirmation = false): array
    {
        $passwordRules = ['required', 'string', 'min:6'];
        if ($requirePasswordConfirmation) {
            $passwordRules[] = 'confirmed';
        }

        return [
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => $passwordRules,
            'role' => ['required', 'in:pelamar,perusahaan'],
            'company_nama' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'lokasi' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Register a user and automatically create a company profile for company accounts.
     *
     * @param  array<string, mixed>  $validated
     */
    public function registerUser(array $validated): User
    {
        return DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['nama'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => $validated['role'],
                'is_active' => true,
            ]);

            if ($validated['role'] === 'perusahaan') {
                $company = Company::create([
                    'user_id' => $user->id,
                    'nama' => ! empty($validated['company_nama']) ? $validated['company_nama'] : $validated['nama'],
                    'deskripsi' => $validated['deskripsi'] ?? null,
                    'lokasi' => ! empty($validated['lokasi']) ? $validated['lokasi'] : '-',
                    'verification_status' => Company::VERIFICATION_PENDING,
                ]);

                User::where('role', 'admin')->get()->each(function (User $admin) use ($company) {
                    $admin->notify(new KerjaYukNotification(
                        title: 'Permohonan Verifikasi Perusahaan Baru',
                        message: "Perusahaan {$company->nama} baru saja mendaftar dan menunggu verifikasi.",
                        url: '/admin/dashboard',
                        category: 'verification',
                    ));
                });
            }

            return $user;
        });
    }
}
