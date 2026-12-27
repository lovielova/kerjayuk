<?php

namespace App\Services;

use App\Exceptions\ApplicationRuleException;
use Illuminate\Http\UploadedFile;

class PdfUploadService
{
    public const MAX_BYTES = 20480 * 1024;

    public const ALLOWED_PDF_MIMES = [
        'application/pdf',
        'application/x-pdf',
    ];

    /**
     * Validate and store an uploaded PDF file on the local disk using a hash filename.
     *
     * @return array{path: string, original_name: string, size: int, mime_type: string}
     */
    public function validateAndStore(
        ?UploadedFile $file,
        string $directory,
        string $fieldName = 'file',
        string $label = 'File'
    ): array {
        if (! $file || ! $file->isValid()) {
            throw new ApplicationRuleException(
                "{$label} wajib diunggah.",
                422,
                [$fieldName => ["{$label} wajib diunggah."]]
            );
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = strtolower((string) $file->getMimeType());
        $clientMime = strtolower((string) $file->getClientMimeType());

        $isPdfExtension = $extension === 'pdf';
        $isPdfMime = in_array($mimeType, self::ALLOWED_PDF_MIMES, true)
            && ($clientMime === '' || in_array($clientMime, self::ALLOWED_PDF_MIMES, true));

        if (! $isPdfExtension || ! $isPdfMime) {
            throw new ApplicationRuleException(
                "{$label} harus berformat PDF.",
                422,
                [$fieldName => ["{$label} harus berformat PDF."]]
            );
        }

        $size = (int) $file->getSize();
        if ($size > self::MAX_BYTES) {
            throw new ApplicationRuleException(
                "Ukuran {$label} tidak boleh lebih dari 2 MB.",
                422,
                [$fieldName => ["Ukuran {$label} maksimal 2048 KB (2 MB)."]]
            );
        }

        $path = $directory === 'cv'
    ? CvStorage::put($file)
    : $file->store($directory, 'local');
        if (! is_string($path) || $path === '') {
            throw new ApplicationRuleException("Gagal menyimpan {$label} ke penyimpanan.", 500);
        }

        return [
            'path' => $path,
            'original_name' => $this->sanitizeDisplayName($file->getClientOriginalName()),
            'size' => $size,
            'mime_type' => $mimeType !== '' ? $mimeType : 'application/pdf',
        ];
    }

    public function sanitizeDisplayName(string $filename): string
    {
        $base = basename(str_replace(['\\', "\0", "\r", "\n"], '/', $filename));
        $clean = preg_replace('/[^A-Za-z0-9._ -]/', '_', $base) ?: 'dokumen.pdf';

        return mb_substr($clean, 0, 180);
    }
}
