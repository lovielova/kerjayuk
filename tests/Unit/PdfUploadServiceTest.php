<?php
namespace Tests\Unit;
use App\Services\PdfUploadService;
use PHPUnit\Framework\TestCase;
class PdfUploadServiceTest extends TestCase
{
    public function test_batas_ukuran_cv_adalah_2_mb(): void
    {
        $this->assertSame(2048 * 1024, PdfUploadService::MAX_BYTES);
    }
}