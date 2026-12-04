<?php

namespace App\Services;

use App\Exceptions\ApplicationRuleException;
use App\Models\Company;
use App\Models\CompanyDocument;
use App\Models\CompanyVerificationEvent;
use App\Models\User;
use App\Notifications\KerjaYukNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(private readonly PdfUploadService $pdfUploadService)
    {
    }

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
     * Web registration rules (adds mandatory company verification & legal document for perusahaan).
     *
     * @return array<string, mixed>
     */
    public function webRegistrationRules(string $role): array
    {
        $rules = $this->registrationRules(requirePasswordConfirmation: true);

        if ($role === 'perusahaan') {
            $rules['company_nama'] = ['required', 'string', 'max:255'];
            $rules['nib'] = ['required', 'digits:13', 'unique:companies,nib'];
            $rules['industri'] = ['required', 'string', 'max:150'];
            $rules['lokasi'] = ['required', 'string', 'max:255'];
            $rules['alamat'] = ['required', 'string', 'max:1000'];
            $rules['website'] = ['required', 'url', 'regex:/^https?:\/\//i', 'max:255'];
            $rules['linkedin_url'] = ['nullable', 'url', 'regex:/^https?:\/\//i', 'max:255'];
            $rules['pic_jabatan'] = ['required', 'string', 'max:150'];
            $rules['pic_phone'] = ['required', 'string', 'max:40'];
            $rules['deskripsi'] = ['nullable', 'string', 'max:2000'];
            $rules['legal_document'] = ['required', 'file', 'mimes:pdf', 'max:2048'];
        }

        return $rules;
    }

    /**
     * Custom Indonesian validation messages for web registration.
     *
     * @return array<string, string>
     */
    public function webRegistrationMessages(): array
    {
        return [
            'company_nama.required' => 'Nama perusahaan wajib diisi.',
            'nib.required' => 'NIB perusahaan wajib diisi.',
            'nib.digits' => 'NIB harus terdiri dari tepat 13 digit angka.',
            'nib.unique' => 'NIB ini sudah terdaftar di KerjaYuk.',
            'industri.required' => 'Industri perusahaan wajib diisi.',
            'lokasi.required' => 'Kota / lokasi perusahaan wajib diisi.',
            'alamat.required' => 'Alamat lengkap perusahaan wajib diisi.',
            'website.required' => 'Website resmi perusahaan wajib diisi.',
            'website.url' => 'Format website perusahaan tidak valid.',
            'website.regex' => 'Website perusahaan harus menggunakan skema http:// atau https://.',
            'linkedin_url.url' => 'Format URL LinkedIn / media sosial tidak valid.',
            'linkedin_url.regex' => 'URL LinkedIn / media sosial harus menggunakan skema http:// atau https://.',
            'pic_jabatan.required' => 'Jabatan PIC wajib diisi.',
            'pic_phone.required' => 'Nomor telepon PIC wajib diisi.',
            'legal_document.required' => 'Dokumen legalitas perusahaan (PDF) wajib diunggah.',
            'legal_document.mimes' => 'Dokumen legalitas harus berupa file PDF.',
            'legal_document.max' => 'Ukuran dokumen legalitas maksimal 2 MB.',
        ];
    }

    /**
     * Register a user and automatically create a company profile for company accounts.
     *
     * @param  array<string, mixed>  $validated
     */
    public function registerUser(array $validated, ?UploadedFile $legalDocument = null): User
    {
        $storedDoc = null;
        if ($validated['role'] === 'perusahaan' && $legalDocument !== null) {
            try {
                $storedDoc = $this->pdfUploadService->validateAndStore(
                    $legalDocument,
                    'company_docs',
                    'legal_document',
                    'Dokumen legalitas'
                );
            } catch (ApplicationRuleException $e) {
                throw ValidationException::withMessages(
                    $e->errors ?: ['legal_document' => [$e->getMessage()]]
                );
            }
        }

        try {
            return DB::transaction(function () use ($validated, $storedDoc) {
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
                        'nib' => $validated['nib'] ?? null,
                        'deskripsi' => $validated['deskripsi'] ?? null,
                        'lokasi' => ! empty($validated['lokasi']) ? $validated['lokasi'] : '-',
                        'alamat' => $validated['alamat'] ?? null,
                        'industri' => $validated['industri'] ?? null,
                        'website' => $validated['website'] ?? null,
                        'linkedin_url' => $validated['linkedin_url'] ?? null,
                        'pic_nama' => $validated['nama'],
                        'pic_jabatan' => $validated['pic_jabatan'] ?? null,
                        'pic_phone' => $validated['pic_phone'] ?? null,
                        'kontak' => $validated['pic_phone'] ?? null,
                        'verification_status' => Company::VERIFICATION_PENDING,
                    ]);

                    if ($storedDoc !== null) {
                        CompanyDocument::create([
                            'company_id' => $company->id,
                            'original_name' => $storedDoc['original_name'],
                            'path' => $storedDoc['path'],
                            'size' => $storedDoc['size'],
                            'mime_type' => $storedDoc['mime_type'],
                            'uploaded_at' => now(),
                        ]);
                    }

                    CompanyVerificationEvent::create([
                        'company_id' => $company->id,
                        'action' => CompanyVerificationEvent::ACTION_SUBMITTED,
                        'notes' => 'Pendaftaran akun perusahaan dan dokumen legalitas awal dikirim.',
                    ]);

                    User::where('role', 'admin')->get()->each(function (User $admin) use ($company) {
                        $admin->notify(new KerjaYukNotification(
                            title: 'Permohonan Verifikasi Perusahaan Baru',
                            message: "Perusahaan {$company->nama} baru saja mendaftar dan menunggu verifikasi.",
                            url: "/admin/companies/{$company->id}",
                            category: 'verification',
                        ));
                    });
                }

                return $user;
            });
        } catch (\Throwable $e) {
            if ($storedDoc !== null && ! empty($storedDoc['path'])) {
                Storage::disk('local')->delete($storedDoc['path']);
            }

            throw $e;
        }
    }
}
