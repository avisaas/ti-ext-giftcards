<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Classes;

use RossiniPaolo\GiftCards\Models\GiftCard;

/**
 * Renders a high-resolution downloadable PNG Gift Card image using PHP GD
 * (available natively on PHP 8.x without external APIs).
 */
class GiftCardImageRenderer
{
    public static function renderPng(GiftCard $card): ?string
    {
        if (!function_exists('imagecreatetruecolor')) {
            return null;
        }

        $w = 1200;
        $h = 720;
        $im = imagecreatetruecolor($w, $h);
        if (!$im) {
            return null;
        }

        imagealphablending($im, true);
        imagesavealpha($im, true);

        $design = $card->resolvedDesign();
        [$r1, $g1, $b1] = self::hexToRgb((string) ($design['bg_primary'] ?? '#181412'));
        [$r2, $g2, $b2] = self::hexToRgb((string) ($design['bg_secondary'] ?? '#3B2C1A'));
        [$ar, $ag, $ab] = self::hexToRgb((string) ($design['accent_color'] ?? '#EAB308'));
        [$tr, $tg, $tb] = self::hexToRgb((string) ($design['text_color'] ?? '#FFFFFF'));

        // Smooth diagonal-style vertical/horizontal gradient background
        for ($y = 0; $y < $h; $y++) {
            $t = $y / ($h - 1);
            $r = (int) round($r1 + (($r2 - $r1) * $t));
            $g = (int) round($g1 + (($g2 - $g1) * $t));
            $b = (int) round($b1 + (($b2 - $b1) * $t));
            $col = imagecolorallocate($im, $r, $g, $b);
            imageline($im, 0, $y, $w, $y, $col);
        }

        // Optional custom uploaded photo blended on right side / background
        self::overlayCustomPhoto($im, $design, $w, $h);

        // Decorative subtle circle accents
        $accentSoft = imagecolorallocatealpha($im, $ar, $ag, $ab, 108);
        imagefilledellipse($im, $w - 140, 120, 420, 420, $accentSoft);
        imagefilledellipse($im, 140, $h - 70, 320, 320, $accentSoft);

        // Inner framing border
        $borderCol = imagecolorallocatealpha($im, $ar, $ag, $ab, 70);
        imagerectangle($im, 28, 28, $w - 29, $h - 29, $borderCol);
        imagerectangle($im, 30, 30, $w - 31, $h - 31, $borderCol);

        $accentCol = imagecolorallocate($im, $ar, $ag, $ab);
        $textCol = imagecolorallocate($im, $tr, $tg, $tb);
        $mutedCol = imagecolorallocatealpha($im, $tr, $tg, $tb, 35);
        $darkPanel = imagecolorallocatealpha($im, 15, 23, 42, 45);
        $white = imagecolorallocate($im, 255, 255, 255);

        $fontBold = self::findFont(true);
        $fontReg = self::findFont(false);

        $siteName = (string) (setting('site_name') ?: 'TastyIgniter');
        $badgeText = (string) ($design['badge_text'] ?? 'GIFT CARD');
        $headline = (string) ($design['headline'] ?? 'Gift Card');
        $amountStr = currency_format((float) $card->balance);
        $recipient = trim((string) $card->recipient_name);
        $sender = trim((string) $card->sender_name);
        $message = trim((string) $card->personal_message);

        // Top row: Brand + Badge
        self::drawText($im, $fontBold, 22, 68, 92, $textCol, $siteName);
        self::drawText($im, $fontBold, 14, 68, 124, $accentCol, strtoupper($badgeText));

        // Amount pill top-right
        self::filledRoundedRect($im, $w - 320, 58, $w - 64, 146, 20, $accentCol);
        $pillText = ($ar * 0.299 + $ag * 0.587 + $ab * 0.114) > 155
            ? imagecolorallocate($im, 17, 24, 39)
            : $white;
        self::drawText($im, $fontBold, 34, $w - 296, 118, $pillText, $amountStr);

        // Headline
        self::drawText($im, $fontBold, 36, 68, 250, $textCol, self::truncate($headline, 36));

        // Message wrapped
        if ($message !== '') {
            $lines = explode("\n", wordwrap(self::truncate($message, 140), 54, "\n", true));
            $ly = 316;
            foreach (array_slice($lines, 0, 3) as $line) {
                self::drawText($im, $fontReg, 18, 68, $ly, $mutedCol, $line);
                $ly += 30;
            }
        }

        // To / From metadata
        $metaY = 468;
        if ($recipient !== '') {
            self::drawText($im, $fontReg, 16, 68, $metaY, $mutedCol, 'TO: ' . self::truncate($recipient, 32));
            $metaY += 32;
        }
        if ($sender !== '') {
            self::drawText($im, $fontReg, 16, 68, $metaY, $mutedCol, 'FROM: ' . self::truncate($sender, 32));
        }

        // Bottom code bar
        self::filledRoundedRect($im, 64, $h - 144, $w - 64, $h - 58, 16, $darkPanel);
        self::drawText($im, $fontBold, 24, 92, $h - 88, $white, 'CODE: ' . $card->code);

        if ($card->expires_at) {
            self::drawText($im, $fontReg, 14, $w - 300, $h - 92, $mutedCol, 'EXP: ' . $card->expires_at->format('Y-m-d'));
        }

        // Embedded QR code bottom-right inside card if space allows
        self::drawQrMatrix($im, $card->viewUrl(), $w - 230, $h - 335, 160);

        ob_start();
        imagepng($im, null, 6);
        $png = (string) ob_get_clean();
        imagedestroy($im);

        return $png !== '' ? $png : null;
    }

    private static function overlayCustomPhoto(\GdImage $im, array $design, int $w, int $h): void
    {
        $imagePath = $design['custom_image_path'] ?? null;
        if (!is_string($imagePath) || $imagePath === '') {
            return;
        }

        $abs = storage_path('app/public/' . ltrim($imagePath, '/'));
        if (!is_file($abs)) {
            return;
        }

        $raw = @file_get_contents($abs);
        if (!$raw) {
            return;
        }

        $src = @imagecreatefromstring($raw);
        if (!$src) {
            return;
        }

        $sw = imagesx($src);
        $sh = imagesy($src);
        if ($sw > 0 && $sh > 0) {
            // Scale cover across canvas, then apply semi-transparent dark scrim for readability
            $scale = max($w / $sw, $h / $sh);
            $nw = (int) round($sw * $scale);
            $nh = (int) round($sh * $scale);
            $dx = (int) round(($w - $nw) / 2);
            $dy = (int) round(($h - $nh) / 2);
            imagecopyresampled($im, $src, $dx, $dy, 0, 0, $nw, $nh, $sw, $sh);

            $scrim = imagecolorallocatealpha($im, 10, 15, 28, 52);
            imagefilledrectangle($im, 0, 0, $w, $h, $scrim);
        }

        imagedestroy($src);
    }

    private static function drawQrMatrix(\GdImage $im, string $payload, int $x, int $y, int $size): void
    {
        $matrix = QrCodeSvg::buildMatrix($payload);
        if ($matrix === []) {
            return;
        }

        $n = count($matrix);
        $white = imagecolorallocate($im, 255, 255, 255);
        $dark = imagecolorallocate($im, 17, 24, 39);
        self::filledRoundedRect($im, $x - 10, $y - 10, $x + $size + 10, $y + $size + 10, 12, $white);

        $cell = max(2, intdiv($size, $n));
        $offset = intdiv($size - ($cell * $n), 2);
        for ($row = 0; $row < $n; $row++) {
            for ($col = 0; $col < $n; $col++) {
                if ($matrix[$row][$col] === 1) {
                    $rx = $x + $offset + ($col * $cell);
                    $ry = $y + $offset + ($row * $cell);
                    imagefilledrectangle($im, $rx, $ry, $rx + $cell - 1, $ry + $cell - 1, $dark);
                }
            }
        }
    }

    private static function drawText(\GdImage $im, ?string $font, float $size, int $x, int $y, int $color, string $text): void
    {
        if ($font && function_exists('imagettftext')) {
            @imagettftext($im, $size, 0, $x, $y, $color, $font, $text);
            return;
        }

        imagestring($im, 5, $x, max(4, $y - 16), $text, $color);
    }

    private static function findFont(bool $bold): ?string
    {
        $candidates = $bold
            ? [
                '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
                '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
                '/usr/share/fonts/truetype/freefont/FreeSansBold.ttf',
            ]
            : [
                '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
                '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf',
                '/usr/share/fonts/truetype/freefont/FreeSans.ttf',
            ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private static function filledRoundedRect(\GdImage $im, int $x1, int $y1, int $x2, int $y2, int $r, int $color): void
    {
        imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y2, $color);
        imagefilledrectangle($im, $x1, $y1 + $r, $x2, $y2 - $r, $color);
        imagefilledellipse($im, $x1 + $r, $y1 + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($im, $x2 - $r, $y1 + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($im, $x1 + $r, $y2 - $r, $r * 2, $r * 2, $color);
        imagefilledellipse($im, $x2 - $r, $y2 - $r, $r * 2, $r * 2, $color);
    }

    /**
     * @return array{0:int,1:int,2:int}
     */
    private static function hexToRgb(string $hex): array
    {
        $hex = ltrim(trim($hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
            return [24, 20, 18];
        }

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    private static function truncate(string $text, int $max): string
    {
        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 3) . '...' : $text;
    }
}
