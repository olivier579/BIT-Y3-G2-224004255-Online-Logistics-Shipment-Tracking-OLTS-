<?php
declare(strict_types=1);

// The "Proof of delivery" receipt as a PDF file.
final class ProofPdf
{
    private const NAVY = [0.078, 0.169, 0.302];
    private const GRAY = [0.35, 0.40, 0.47];

    private SimplePdf $pdf;
    private float $y = 712.0;

    private function __construct()
    {
        $this->pdf = new SimplePdf();
    }

    // $delivered = the history row with status Delivered (or null). $photoPath = full path of the photo (or null).
    public static function build(array $shipment, array $proof, ?array $delivered, ?string $photoPath, bool $showRecorder): string
    {
        $doc = new self();
        $doc->draw($shipment, $proof, $delivered, $photoPath, $showRecorder);
        return $doc->pdf->output();
    }

    // Split text into lines of at most $width characters (safe for UTF-8).
    private static function wrap(string $text, int $width): array
    {
        $lines = [];
        foreach (preg_split('/\R/u', $text) ?: [] as $paragraph) {
            $line = '';
            foreach (preg_split('/\s+/u', trim($paragraph)) ?: [] as $word) {
                while (mb_strlen($word) > $width) {
                    if ($line !== '') {
                        $lines[] = $line;
                        $line = '';
                    }
                    $lines[] = mb_substr($word, 0, $width);
                    $word = mb_substr($word, $width);
                }
                if ($line === '') {
                    $line = $word;
                } elseif (mb_strlen($line) + 1 + mb_strlen($word) <= $width) {
                    $line .= ' ' . $word;
                } else {
                    $lines[] = $line;
                    $line = $word;
                }
            }
            $lines[] = $line;
        }
        return $lines === [] ? ['-'] : $lines;
    }

    private function section(string $title): void
    {
        $this->pdf->text(50, $this->y, 12, $title, true, self::NAVY);
        $this->pdf->rect(50, $this->y - 6, 495, 0.7, [0.80, 0.85, 0.90]);
        $this->y -= 26;
    }

    private function row(string $label, string $value): void
    {
        $this->pdf->text(50, $this->y, 10, $label, false, self::GRAY);
        foreach (self::wrap($value === '' ? '-' : $value, 58) as $line) {
            $this->pdf->text(190, $this->y, 11, $line === '' ? '-' : $line);
            $this->y -= 15;
        }
        $this->y -= 6;
    }

    // A JPEG can be written into the PDF as it is. PNG and WebP are converted with GD (if GD is installed).
    private static function loadPhoto(?string $path): ?array
    {
        if ($path === null || !is_file($path)) {
            return null;
        }
        $info = @getimagesize($path);
        if ($info === false) {
            return null;
        }
        $w = (int) $info[0];
        $h = (int) $info[1];
        $channels = (int) ($info['channels'] ?? 3);

        if ($info[2] === IMAGETYPE_JPEG && in_array($channels, [1, 3], true)) {
            $data = file_get_contents($path);
            return $data === false ? null : ['data' => $data, 'w' => $w, 'h' => $h, 'cs' => $channels === 1 ? 'DeviceGray' : 'DeviceRGB'];
        }

        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg') || $w * $h > 12000000) {
            return null;   // no GD, or too big to convert safely: the PDF simply has no photo
        }
        $raw = file_get_contents($path);
        $src = $raw === false ? false : @imagecreatefromstring($raw);
        if ($src === false) {
            return null;
        }
        $canvas = imagecreatetruecolor($w, $h);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));   // white behind transparent areas
        imagecopy($canvas, $src, 0, 0, 0, 0, $w, $h);
        ob_start();
        imagejpeg($canvas, null, 85);
        $data = (string) ob_get_clean();
        return $data === '' ? null : ['data' => $data, 'w' => $w, 'h' => $h, 'cs' => 'DeviceRGB'];
    }

    private function draw(array $shipment, array $proof, ?array $delivered, ?string $photoPath, bool $showRecorder): void
    {
        // Header band
        $this->pdf->rect(0, 752, 595, 90, self::NAVY);
        $this->pdf->text(50, 797, 22, 'OLTS', true, [1, 1, 1]);
        $this->pdf->text(50, 774, 13, 'Proof of delivery', false, [1, 1, 1]);

        $this->section('Shipment');
        $this->row('Tracking number', (string) $shipment['tracking_no']);
        $this->row('Client', (string) $shipment['company_name']);
        $this->row('Origin', (string) $shipment['origin']);
        $this->row('Destination', (string) $shipment['destination']);
        $this->row('Status', (string) $shipment['status']);
        if ($delivered !== null) {
            $this->row('Delivered', (string) $delivered['location'] . ', ' . format_datetime((string) $delivered['updated_at']));
        }

        $this->y -= 6;
        $this->section('Delivery proof');
        $this->row('Received by', (string) $proof['received_by']);
        $this->row('Recorded', format_datetime((string) $proof['recorded_at']));
        if ($showRecorder && !empty($proof['recorded_by_name'])) {
            $this->row('Recorded by', (string) $proof['recorded_by_name']);
        }
        if (!empty($proof['note'])) {
            $this->row('Note', (string) $proof['note']);
        }

        $photo = self::loadPhoto($proof['photo'] === null ? null : $photoPath);
        if ($photo !== null) {
            $this->y -= 6;
            $this->section('Photo taken at delivery');
            $maxH = min(300.0, $this->y - 100);
            if ($maxH >= 60) {
                $scale = min(495 / $photo['w'], $maxH / $photo['h'], 1.5);
                $dw = $photo['w'] * $scale;
                $dh = $photo['h'] * $scale;
                $this->pdf->image($photo['data'], $photo['w'], $photo['h'], $photo['cs'], 50, $this->y - $dh, $dw, $dh);
                $this->y -= $dh + 10;
            }
        }

        // Footer
        $this->pdf->rect(50, 62, 495, 0.7, [0.80, 0.85, 0.90]);
        $this->pdf->text(50, 46, 9, 'Generated by OLTS (Online Logistics & Shipment Tracking) on ' . date('d M Y, H:i') . '.', false, self::GRAY);
    }
}
