<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\ReceiptPdfGuard;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReceiptPdfGuardTest extends TestCase
{
    private const VALID_PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\ntrailer\n<<>>\n%%EOF";

    public function test_it_accepts_a_clean_valid_pdf_document(): void
    {
        ReceiptPdfGuard::validate(self::VALID_PDF);

        $this->assertTrue(true);
    }

    public function test_it_rejects_files_missing_pdf_magic_header(): void
    {
        try {
            ReceiptPdfGuard::validate("Not a PDF document\n%%EOF");
            $this->fail('Expected ValidationException for invalid PDF header.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('receipt', $e->errors());
            $this->assertArrayHasKey('receipt_security', $e->errors());
        }
    }

    public function test_it_rejects_truncated_pdf_missing_eof_marker(): void
    {
        try {
            ReceiptPdfGuard::validate("%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n");
            $this->fail('Expected ValidationException for missing %%EOF marker.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('receipt', $e->errors());
            $this->assertArrayHasKey('receipt_security', $e->errors());
        }
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function maliciousPdfProvider(): array
    {
        return [
            'literal javascript' => ["%PDF-1.4\n1 0 obj << /S /JavaScript /JS (app.alert(1)) >> endobj\n%%EOF"],
            'hex escaped javascript' => ["%PDF-1.4\n1 0 obj << /S /J#61vaScript /JS (app.alert(1)) >> endobj\n%%EOF"],
            'hex escaped openaction' => ["%PDF-1.4\n1 0 obj << /Open#41ction << /S /URI >> >> endobj\n%%EOF"],
            'newline delimited js' => ["%PDF-1.4\n1 0 obj << /JS\n(app.alert(1)) >> endobj\n%%EOF"],
            'tab delimited js' => ["%PDF-1.4\n1 0 obj << /JS\t(app.alert(1)) >> endobj\n%%EOF"],
            'newline delimited aa' => ["%PDF-1.4\n1 0 obj << /AA\n<< /O << >> >> >> endobj\n%%EOF"],
            'compressed object stream' => ["%PDF-1.4\n1 0 obj << /Type /ObjStm /Length 10 >> stream\nabc\nendstream\nendobj\n%%EOF"],
            'submitform action' => ["%PDF-1.4\n1 0 obj << /S /SubmitForm /F (https://evil.example) >> endobj\n%%EOF"],
            'gotor action' => ["%PDF-1.4\n1 0 obj << /S /GoToR /F (evil.pdf) >> endobj\n%%EOF"],
            'importdata action' => ["%PDF-1.4\n1 0 obj << /S /ImportData >> endobj\n%%EOF"],
            'launch action' => ["%PDF-1.4\n1 0 obj << /S /Launch /F (cmd.exe) >> endobj\n%%EOF"],
            'embedded file' => ["%PDF-1.4\n1 0 obj << /Type /EmbeddedFile >> endobj\n%%EOF"],
            'richmedia annotation' => ["%PDF-1.4\n1 0 obj << /Subtype /RichMedia >> endobj\n%%EOF"],
            'xfa form' => ["%PDF-1.4\n1 0 obj << /XFA 2 0 R >> endobj\n%%EOF"],
            'php polyglot tag' => ["%PDF-1.4\n<"."?php system('id'); ?".">\n%%EOF"],
            'html script tag' => ["%PDF-1.4\n<script>alert(1)</script>\n%%EOF"],
        ];
    }

    #[DataProvider('maliciousPdfProvider')]
    public function test_it_rejects_active_obfuscated_and_polyglot_pdf_payloads(string $pdfBytes): void
    {
        try {
            ReceiptPdfGuard::validate($pdfBytes);
            $this->fail('Expected ValidationException for malicious PDF payload.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('receipt', $e->errors());
            $this->assertArrayHasKey('receipt_security', $e->errors());
        }
    }
}
