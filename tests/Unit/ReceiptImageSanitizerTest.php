<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\ReceiptImageSanitizer;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReceiptImageSanitizerTest extends TestCase
{
    private const GD_SKIP_MESSAGE = 'GD extension is required for image sanitization tests.';

    private const PNG_MIME = 'image/png';

    public function test_it_reencodes_small_png_as_clean_png_and_strips_harmless_trailing_bytes(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped(self::GD_SKIP_MESSAGE);
        }

        $rawPng = $this->makePngBytes(32, 32).'TRAILING_METADATA_MARKER_XYZ';

        [$cleanMime, $cleanBytes] = ReceiptImageSanitizer::sanitize($rawPng, self::PNG_MIME);

        $this->assertSame(self::PNG_MIME, $cleanMime);
        $this->assertStringNotContainsString('TRAILING_METADATA_MARKER_XYZ', $cleanBytes);

        $info = getimagesizefromstring($cleanBytes);
        $this->assertIsArray($info);
        $this->assertSame(32, $info[0]);
        $this->assertSame(32, $info[1]);
    }

    public function test_it_reencodes_images_larger_than_128px_as_jpeg(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped(self::GD_SKIP_MESSAGE);
        }

        $rawPng = $this->makePngBytes(240, 180);

        [$cleanMime, $cleanBytes] = ReceiptImageSanitizer::sanitize($rawPng, self::PNG_MIME);

        $this->assertSame('image/jpeg', $cleanMime);

        $info = getimagesizefromstring($cleanBytes);
        $this->assertIsArray($info);
        $this->assertSame(240, $info[0]);
        $this->assertSame(180, $info[1]);
    }

    public function test_it_downscales_images_exceeding_max_scaled_dimension(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped(self::GD_SKIP_MESSAGE);
        }

        $rawPng = $this->makePngBytes(2400, 1200);

        [$cleanMime, $cleanBytes] = ReceiptImageSanitizer::sanitize($rawPng, self::PNG_MIME);

        $this->assertSame('image/jpeg', $cleanMime);

        $info = getimagesizefromstring($cleanBytes);
        $this->assertIsArray($info);
        $this->assertSame(ReceiptImageSanitizer::MAX_SCALED_DIMENSION, $info[0]);
        $this->assertSame(800, $info[1]);
    }

    public function test_it_rejects_images_exceeding_dimension_or_megapixel_limits(): void
    {
        // 4100x10 exceeds MAX_DIMENSION (4096) — minimal PNG IHDR avoids allocating a huge bitmap in RAM
        $tooWidePng = $this->makePngHeaderBytes(4100, 10);

        try {
            ReceiptImageSanitizer::sanitize($tooWidePng, self::PNG_MIME);
            $this->fail('Expected ValidationException for oversized image dimension.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('receipt', $e->errors());
        }

        // 3500x3500 = 12.25MP exceeds MAX_PIXELS (12,000,000) while each side <= 4096
        $tooManyPixelsPng = $this->makePngHeaderBytes(3500, 3500);

        try {
            ReceiptImageSanitizer::sanitize($tooManyPixelsPng, self::PNG_MIME);
            $this->fail('Expected ValidationException for oversized megapixel count.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('receipt', $e->errors());
        }
    }

    public function test_it_rejects_corrupted_image_bytes(): void
    {
        try {
            ReceiptImageSanitizer::sanitize('corrupted-not-a-real-image-stream', self::PNG_MIME);
            $this->fail('Expected ValidationException for corrupted image bytes.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('receipt', $e->errors());
        }
    }

    public function test_it_rejects_embedded_command_and_prompt_injection_markers(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped(self::GD_SKIP_MESSAGE);
        }

        $polyglot = $this->makePngBytes(16, 16).'<'.'?php shell_exec("id"); ?'.'>';

        try {
            ReceiptImageSanitizer::sanitize($polyglot, self::PNG_MIME);
            $this->fail('Expected ValidationException for embedded command markers.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('receipt', $e->errors());
            $this->assertArrayHasKey('receipt_security', $e->errors());
        }
    }

    private function makePngBytes(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($image, 240, 244, 248);
        imagefill($image, 0, 0, $bg !== false ? $bg : 0xF0F4F8);

        ob_start();
        imagepng($image, null, 9);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        return $bytes;
    }

    private function makePngHeaderBytes(int $width, int $height): string
    {
        $ihdrData = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);
        $crc = pack('N', crc32('IHDR'.$ihdrData));

        return "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.$ihdrData.$crc;
    }
}
