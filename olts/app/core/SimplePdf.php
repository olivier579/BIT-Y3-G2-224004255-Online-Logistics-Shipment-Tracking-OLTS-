<?php
declare(strict_types=1);

// A very small PDF writer (one A4 page, text, rectangles and JPEG pictures). No library needed.
final class SimplePdf
{
    private array $ops    = [];   // drawing commands of the page
    private array $images = [];   // JPEG pictures used on the page

    // Make text safe for a PDF string: Windows-1252 letters, and escape \ ( )
    private static function esc(string $text): string
    {
        $text = preg_replace('/[\x00-\x1F\x7F]/', ' ', $text) ?? '';
        $text = function_exists('mb_convert_encoding') ? mb_convert_encoding($text, 'Windows-1252', 'UTF-8') : utf8_decode($text);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    // Filled rectangle. $rgb = [red, green, blue] from 0 to 1. Origin (0,0) is the bottom-left corner.
    public function rect(float $x, float $y, float $w, float $h, array $rgb): void
    {
        $this->ops[] = sprintf('%.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f', $rgb[0], $rgb[1], $rgb[2], $x, $y, $w, $h);
    }

    public function text(float $x, float $y, float $size, string $text, bool $bold = false, array $rgb = [0, 0, 0]): void
    {
        $this->ops[] = sprintf(
            'BT %.3F %.3F %.3F rg /%s %.2F Tf %.2F %.2F Td (%s) Tj ET',
            $rgb[0], $rgb[1], $rgb[2], $bold ? 'F2' : 'F1', $size, $x, $y, self::esc($text)
        );
    }

    // $colorSpace is 'DeviceRGB' or 'DeviceGray'. $jpeg holds the bytes of a JPEG file.
    public function image(string $jpeg, int $w, int $h, string $colorSpace, float $x, float $y, float $dw, float $dh): void
    {
        $name = 'Im' . (count($this->images) + 1);
        $this->images[$name] = ['data' => $jpeg, 'w' => $w, 'h' => $h, 'cs' => $colorSpace];
        $this->ops[] = sprintf('q %.2F 0 0 %.2F %.2F %.2F cm /%s Do Q', $dw, $dh, $x, $y, $name);
    }

    // Build the finished PDF file as a string.
    public function output(): string
    {
        $xobjects = '';
        $next     = 7;                       // objects 1 to 6 are fixed, pictures start at 7
        foreach ($this->images as $name => $img) {
            $xobjects .= '/' . $name . ' ' . $next . ' 0 R ';
            $next++;
        }
        $resources = '<< /Font << /F1 4 0 R /F2 5 0 R >>' . ($xobjects !== '' ? ' /XObject << ' . $xobjects . '>>' : '') . ' >>';
        $content   = implode("\n", $this->ops);

        $objects   = [];
        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources ' . $resources . ' /Contents 6 0 R >>';
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
        foreach ($this->images as $img) {
            $objects[] = '<< /Type /XObject /Subtype /Image /Width ' . $img['w'] . ' /Height ' . $img['h']
                       . ' /ColorSpace /' . $img['cs'] . ' /BitsPerComponent 8 /Filter /DCTDecode /Length '
                       . strlen($img['data']) . " >>\nstream\n" . $img['data'] . "\nendstream";
        }

        $out     = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $offsets[] = strlen($out);
            $out .= ($i + 1) . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $out .= sprintf("%010d 00000 n \n", $offset);
        }
        $out .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        return $out;
    }
}
