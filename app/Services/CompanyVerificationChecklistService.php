<?php

namespace App\Services;

use App\Models\Company;

class CompanyVerificationChecklistService
{
    private const FREE_EMAIL_DOMAINS = [
        'gmail.com',
        'yahoo.com',
        'yahoo.co.id',
        'hotmail.com',
        'outlook.com',
        'icloud.com',
        'ymail.com',
        'live.com',
        'proton.me',
        'protonmail.com',
    ];

    /**
     * Evaluate automated server-side verification checks for a company.
     *
     * @return array{
     *     checks: list<array{key: string, label: string, status: string, status_label: string, detail: string}>,
     *     summary: array{lulus: int, peringatan: int, gagal: int}
     * }
     */
    public function evaluate(Company $company): array
    {
        $checks = [];

        // 1. Format NIB 13 digit
        $nib = trim((string) $company->nib);
        $validNibFormat = $nib !== '' && preg_match('/^\d{13}$/', $nib) === 1;
        $checks[] = $this->item(
            'nib_format',
            'Format NIB (13 Digit Angka)',
            $validNibFormat ? 'lulus' : 'gagal',
            $validNibFormat
                ? "NIB {$nib} terdiri dari 13 digit numerik yang valid."
                : ($nib === '' ? 'NIB belum diisi.' : "NIB '{$nib}' tidak terdiri dari 13 digit angka.")
        );

        // 2. Keunikan NIB
        if ($nib !== '') {
            $duplicateNibExists = Company::where('nib', $nib)
                ->where('id', '!=', $company->id)
                ->exists();
            $checks[] = $this->item(
                'nib_unique',
                'Keunikan NIB',
                $duplicateNibExists ? 'gagal' : 'lulus',
                $duplicateNibExists
                    ? 'NIB ini sudah digunakan oleh perusahaan lain.'
                    : 'NIB unik dan belum dipakai perusahaan lain.'
            );
        } else {
            $checks[] = $this->item(
                'nib_unique',
                'Keunikan NIB',
                'peringatan',
                'Tidak dapat memverifikasi keunikan karena NIB kosong.'
            );
        }

        // 3. Validitas Website http/https
        $safeWebsite = Company::safeUrl($company->website);
        $checks[] = $this->item(
            'website_valid',
            'Validitas URL Website',
            $safeWebsite !== null ? 'lulus' : 'peringatan',
            $safeWebsite !== null
                ? "Website menggunakan URL http/https yang valid ({$safeWebsite})."
                : 'Website resmi belum diisi atau tidak menggunakan skema http/https.'
        );

        // 4. Domain Email PIC vs Website / Free Email Check
        $email = strtolower((string) $company->user?->email);
        $emailDomain = str_contains($email, '@') ? substr(strrchr($email, '@'), 1) : '';
        $websiteHost = $safeWebsite !== null ? strtolower((string) parse_url($safeWebsite, PHP_URL_HOST)) : '';
        $websiteHost = preg_replace('/^www\./', '', $websiteHost ?? '') ?: '';

        if ($emailDomain === '') {
            $checks[] = $this->item(
                'email_domain',
                'Kesesuaian Domain Email PIC',
                'gagal',
                'Email PIC tidak ditemukan.'
            );
        } elseif (in_array($emailDomain, self::FREE_EMAIL_DOMAINS, true)) {
            $checks[] = $this->item(
                'email_domain',
                'Kesesuaian Domain Email PIC',
                'peringatan',
                "PIC menggunakan email gratis ({$emailDomain}); lakukan pengecekan dokumen ekstra."
            );
        } elseif ($websiteHost !== '' && ($emailDomain === $websiteHost || str_ends_with($websiteHost, '.'.$emailDomain) || str_ends_with($emailDomain, '.'.$websiteHost))) {
            $checks[] = $this->item(
                'email_domain',
                'Kesesuaian Domain Email PIC',
                'lulus',
                "Domain email PIC ({$emailDomain}) cocok dengan domain website ({$websiteHost})."
            );
        } elseif ($websiteHost !== '') {
            $checks[] = $this->item(
                'email_domain',
                'Kesesuaian Domain Email PIC',
                'peringatan',
                "Domain email PIC ({$emailDomain}) berbeda dengan domain website ({$websiteHost})."
            );
        } else {
            $checks[] = $this->item(
                'email_domain',
                'Kesesuaian Domain Email PIC',
                'peringatan',
                "Domain website belum tersedia untuk dicocokkan dengan {$emailDomain}."
            );
        }

        // 5. Duplikasi Nama atau Website Serupa
        $normalizedName = mb_strtolower(trim((string) $company->nama));
        $similarExists = Company::where('id', '!=', $company->id)
            ->get(['id', 'nama', 'website'])
            ->contains(function (Company $other) use ($normalizedName, $websiteHost) {
                $otherName = mb_strtolower(trim((string) $other->nama));
                if ($normalizedName !== '' && $otherName === $normalizedName) {
                    return true;
                }
                if ($websiteHost !== '' && $other->website) {
                    $otherHost = strtolower((string) parse_url($other->website, PHP_URL_HOST));
                    $otherHost = preg_replace('/^www\./', '', $otherHost) ?: '';
                    if ($otherHost !== '' && $otherHost === $websiteHost) {
                        return true;
                    }
                }

                return false;
            });

        $checks[] = $this->item(
            'duplicate_identity',
            'Pemeriksaan Duplikasi Nama & Website',
            $similarExists ? 'peringatan' : 'lulus',
            $similarExists
                ? 'Ditemukan perusahaan lain dengan nama atau domain website serupa.'
                : 'Tidak ada duplikasi nama maupun domain website perusahaan lain.'
        );

        // 6. Dokumen Legalitas PDF
        $docCount = $company->relationLoaded('documents')
            ? $company->documents->count()
            : $company->documents()->count();
        $checks[] = $this->item(
            'legal_document',
            'Kelengkapan Dokumen Legalitas PDF',
            $docCount > 0 ? 'lulus' : 'gagal',
            $docCount > 0
                ? "Terdapat {$docCount} berkas dokumen legalitas PDF tersimpan."
                : 'Belum ada dokumen legalitas PDF yang diunggah.'
        );

        // 7. Kelengkapan Profil
        $completeness = $company->profileCompletenessPercentage();
        $completenessStatus = $completeness >= 80 ? 'lulus' : ($completeness >= 50 ? 'peringatan' : 'gagal');
        $checks[] = $this->item(
            'profile_completeness',
            'Kelengkapan Data Profil Perusahaan',
            $completenessStatus,
            "Profil dan data verifikasi terisi {$completeness}%."
        );

        $summary = [
            'lulus' => collect($checks)->where('status', 'lulus')->count(),
            'peringatan' => collect($checks)->where('status', 'peringatan')->count(),
            'gagal' => collect($checks)->where('status', 'gagal')->count(),
        ];

        return [
            'checks' => $checks,
            'summary' => $summary,
        ];
    }

    /**
     * @return array{key: string, label: string, status: string, status_label: string, detail: string}
     */
    private function item(string $key, string $label, string $status, string $detail): array
    {
        $statusLabel = match ($status) {
            'lulus' => 'Lulus',
            'peringatan' => 'Peringatan',
            default => 'Gagal',
        };

        return [
            'key' => $key,
            'label' => $label,
            'status' => $status,
            'status_label' => $statusLabel,
            'detail' => $detail,
        ];
    }
}
