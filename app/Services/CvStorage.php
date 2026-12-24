<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CvStorage
{
    private const VERSION = '2022-11-02';

    public static function usesAzure(): bool
    {
        return config('services.cv.disk') === 'azure';
    }

    public static function put(UploadedFile $file): ?string
    {
        if (! self::usesAzure()) {
            return $file->store('cv', 'local') ?: null;
        }

        $path = 'cv/'.Str::random(40).'.pdf';

        $response = Http::withHeaders(['x-ms-blob-type' => 'BlockBlob'])
            ->withBody(file_get_contents($file->getRealPath()), 'application/pdf')
            ->put(self::sasUrl($path, 'cw', 5));

        return $response->successful() ? $path : null;
    }

    public static function exists(string $path): bool
    {
        return Http::head(self::sasUrl($path, 'r', 5))->successful();
    }

    public static function delete(string $path): void
    {
        Http::delete(self::sasUrl($path, 'd', 5));
    }

    public static function temporaryUrl(string $path): string
    {
        return self::sasUrl($path, 'r', (int) config('services.cv.ttl'));
    }

    private static function sasUrl(string $path, string $permission, int $minutes): string
    {
        $account = config('services.cv.account');
        $container = config('services.cv.container');
        $blob = basename($path);
        $expiry = gmdate('Y-m-d\TH:i:s\Z', time() + $minutes * 60);

        $stringToSign = implode("\n", [
            $permission,
            '',                  // start
            $expiry,
            "/blob/{$account}/{$container}/{$blob}",
            '',                  // identifier
            '',                  // IP
            'https',
            self::VERSION,
            'b',                 // resource = blob
            '',                  // snapshot time
            '',                  // encryption scope
            '', '', '', '', '',  // response headers
        ]);

        $signature = base64_encode(hash_hmac(
            'sha256', $stringToSign, base64_decode(config('services.cv.key')), true
        ));

        $query = http_build_query([
            'sv' => self::VERSION,
            'spr' => 'https',
            'se' => $expiry,
            'sr' => 'b',
            'sp' => $permission,
            'sig' => $signature,
        ], '', '&', PHP_QUERY_RFC3986);

        return "https://{$account}.blob.core.windows.net/{$container}/{$blob}?{$query}";
    }
}
