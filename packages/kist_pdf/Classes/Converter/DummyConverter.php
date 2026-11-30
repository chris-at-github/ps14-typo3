<?php

declare(strict_types=1);

namespace Kist\Pdf\Converter;

/**
 * Local replacement of CloudConvert: returns a valid one-page PDF with the URL, costs nothing. Used whenever
 * KIST_PDF_CONVERTER is not "cloudconvert" (DDEV, tests). KIST_PDF_DUMMY_MODE simulates a slow ("slow", 5 s) or a
 * broken ("fail") generation.
 */
final readonly class DummyConverter implements ConverterInterface
{
    // Large enough for the minimum size of a valid PDF (setting kistPdf.minimumSize)
    private const int PADDING = 12288;

    #[\Override]
    public function convert(string $url, int $timeout): string
    {
        $mode = getenv('KIST_PDF_DUMMY_MODE');

        if ($mode === 'slow') {
            sleep(5);
        }

        if ($mode === 'fail') {
            return '<html>CloudConvert error page</html>';
        }

        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], 'Dummy PDF: ' . $url);
        $stream = 'BT /F1 12 Tf 40 800 Td (' . $text . ') Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n" . '%' . str_repeat('x', self::PADDING) . "\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref' . "\n" . '0 ' . (count($objects) + 1) . "\n" . "0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf . 'trailer << /Size ' . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
    }
}
