<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Job;

class JobService
{
    /**
     * Validation rules shared between web and API job creation/update.
     *
     * @return array<string, mixed>
     */
    public function rules(bool $isUpdate = false): array
    {
        $prefix = $isUpdate ? ['sometimes', 'required'] : ['required'];

        return [
            'judul' => [...$prefix, 'string', 'max:255'],
            'deskripsi' => [...$prefix, 'string'],
            'lokasi' => [...$prefix, 'string', 'max:255'],
            'tipe' => [...$prefix, 'in:magang,paruh_waktu'],
            'deadline' => [...$prefix, 'date'],
            'status' => ['sometimes', 'required', 'in:buka,tutup'],
        ];
    }

    /**
     * Create a job posting for the given company.
     *
     * @param  array<string, mixed>  $validated
     */
    public function createForCompany(Company $company, array $validated): Job
    {
        return $company->jobs()->create([
            'judul' => $validated['judul'],
            'deskripsi' => $validated['deskripsi'],
            'lokasi' => $validated['lokasi'],
            'tipe' => $validated['tipe'],
            'deadline' => $validated['deadline'],
            'status' => $validated['status'] ?? 'buka',
        ]);
    }
}
