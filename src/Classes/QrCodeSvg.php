<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Classes;

/**
 * Pure-PHP ISO/IEC 18004 QR Code SVG generator (Byte mode, ECC Level M, Versions 1..6).
 * Requires zero external libraries or third-party HTTP services.
 */
class QrCodeSvg
{
    private const array VERSIONS = [
        1 => ['size' => 21, 'total' => 26, 'ecc' => 10, 'data' => 16, 'align' => []],
        2 => ['size' => 25, 'total' => 44, 'ecc' => 16, 'data' => 28, 'align' => [6, 18]],
        3 => ['size' => 29, 'total' => 70, 'ecc' => 26, 'data' => 44, 'align' => [6, 22]],
        4 => ['size' => 33, 'total' => 100, 'ecc' => 36, 'data' => 64, 'align' => [6, 26]],
        5 => ['size' => 37, 'total' => 134, 'ecc' => 48, 'data' => 86, 'align' => [6, 30]],
        6 => ['size' => 41, 'total' => 172, 'ecc' => 64, 'data' => 108, 'align' => [6, 34]],
    ];

    private const array FORMAT_STRINGS_M = [
        0 => 0b101010000010010,
        1 => 0b101000100100101,
        2 => 0b101111001111100,
        3 => 0b101101101001011,
        4 => 0b100010111111001,
        5 => 0b100000011001110,
        6 => 0b100111110010111,
        7 => 0b100101010100000,
    ];

    public static function render(string $payload, int $pixelSize = 168, string $fg = '#111827', string $bg = '#FFFFFF'): string
    {
        $matrix = self::buildMatrix($payload);
        if ($matrix === []) {
            return '';
        }

        $count = count($matrix);
        $quiet = 2;
        $viewBox = $count + ($quiet * 2);

        $paths = [];
        for ($y = 0; $y < $count; $y++) {
            for ($x = 0; $x < $count; $x++) {
                if ($matrix[$y][$x] === 1) {
                    $px = $x + $quiet;
                    $py = $y + $quiet;
                    $paths[] = "M{$px},{$py}h1v1h-1z";
                }
            }
        }

        $d = implode('', $paths);
        $fgSafe = htmlspecialchars($fg, ENT_QUOTES, 'UTF-8');
        $bgSafe = htmlspecialchars($bg, ENT_QUOTES, 'UTF-8');

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d" shape-rendering="crispEdges" role="img" aria-label="QR Code">'
            . '<rect width="%d" height="%d" fill="%s"/>'
            . '<path d="%s" fill="%s"/>'
            . '</svg>',
            $pixelSize,
            $pixelSize,
            $viewBox,
            $viewBox,
            $viewBox,
            $viewBox,
            $bgSafe,
            $d,
            $fgSafe,
        );
    }

    /**
     * @return list<list<int>>
     */
    public static function buildMatrix(string $payload): array
    {
        $bytes = array_values(unpack('C*', $payload) ?: []);
        $len = count($bytes);

        $version = null;
        foreach (self::VERSIONS as $v => $spec) {
            if ($len + 2 <= $spec['data']) {
                $version = $v;
                break;
            }
        }

        if ($version === null) {
            // Truncate safely if an unusually long URL is passed
            $bytes = array_slice($bytes, 0, 104);
            $len = count($bytes);
            $version = 6;
        }

        $spec = self::VERSIONS[$version];
        $size = $spec['size'];
        $dataCodewords = self::encodeData($bytes, $spec['data']);
        $allCodewords = self::interleaveWithEcc($dataCodewords, $version, $spec['ecc']);

        $bits = '';
        foreach ($allCodewords as $cw) {
            $bits .= str_pad(decbin($cw), 8, '0', STR_PAD_LEFT);
        }

        $grid = array_fill(0, $size, array_fill(0, $size, -1));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        self::placeFinder($grid, $reserved, 0, 0);
        self::placeFinder($grid, $reserved, $size - 7, 0);
        self::placeFinder($grid, $reserved, 0, $size - 7);
        self::placeSeparators($grid, $reserved, $size);
        self::placeAlignmentPatterns($grid, $reserved, $spec['align']);
        self::placeTimingPatterns($grid, $reserved, $size);

        // Dark module
        $grid[(4 * $version) + 9][8] = 1;
        $reserved[(4 * $version) + 9][8] = true;

        // Reserve format information strips
        self::reserveFormatAreas($reserved, $size);

        // Place data bits in zig-zag order
        self::placeDataBits($grid, $reserved, $size, $bits);

        // Evaluate masks 0..7 and pick lowest penalty
        $bestMask = 0;
        $bestScore = PHP_INT_MAX;
        $bestGrid = $grid;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $grid;
            self::applyMask($candidate, $reserved, $size, $mask);
            self::writeFormatBits($candidate, $size, $mask);
            $score = self::scoreMatrix($candidate, $size);
            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMask = $mask;
                $bestGrid = $candidate;
            }
        }

        return $bestGrid;
    }

    /**
     * @param list<int> $bytes
     * @return list<int>
     */
    private static function encodeData(array $bytes, int $capacity): array
    {
        $bits = '0100'; // Byte mode
        $bits .= str_pad(decbin(count($bytes)), 8, '0', STR_PAD_LEFT);

        foreach ($bytes as $b) {
            $bits .= str_pad(decbin($b), 8, '0', STR_PAD_LEFT);
        }

        $maxBits = $capacity * 8;
        $terminator = min(4, $maxBits - strlen($bits));
        $bits .= str_repeat('0', max(0, $terminator));

        while (strlen($bits) % 8 !== 0) {
            $bits .= '0';
        }

        $codewords = [];
        for ($i = 0, $n = strlen($bits); $i < $n; $i += 8) {
            $codewords[] = bindec(substr($bits, $i, 8));
        }

        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($codewords) < $capacity) {
            $codewords[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        return $codewords;
    }

    /**
     * @param list<int> $data
     * @return list<int>
     */
    private static function interleaveWithEcc(array $data, int $version, int $totalEcc): array
    {
        // Versions 1..4 M use 1 block; Version 5-6 M use 2 equal blocks!
        $blocks = $version >= 5 ? 2 : 1;
        $eccPerBlock = intdiv($totalEcc, $blocks);
        $dataPerBlock = intdiv(count($data), $blocks);

        $dataBlocks = [];
        $eccBlocks = [];
        for ($b = 0; $b < $blocks; $b++) {
            $slice = array_slice($data, $b * $dataPerBlock, $dataPerBlock);
            $dataBlocks[] = $slice;
            $eccBlocks[] = self::rsEncode($slice, $eccPerBlock);
        }

        $result = [];
        for ($i = 0; $i < $dataPerBlock; $i++) {
            for ($b = 0; $b < $blocks; $b++) {
                $result[] = $dataBlocks[$b][$i];
            }
        }

        for ($i = 0; $i < $eccPerBlock; $i++) {
            for ($b = 0; $b < $blocks; $b++) {
                $result[] = $eccBlocks[$b][$i];
            }
        }

        return $result;
    }

    /**
     * @param list<int> $data
     * @return list<int>
     */
    private static function rsEncode(array $data, int $eccCount): array
    {
        [$exp, $log] = self::gfTables();
        $gen = self::rsGenerator($eccCount, $exp, $log);

        $msg = array_merge($data, array_fill(0, $eccCount, 0));
        $dataLen = count($data);

        for ($i = 0; $i < $dataLen; $i++) {
            $coef = $msg[$i];
            if ($coef !== 0) {
                for ($j = 0; $j < count($gen); $j++) {
                    $msg[$i + $j] ^= self::gfMul($gen[$j], $coef, $exp, $log);
                }
            }
        }

        return array_slice($msg, $dataLen);
    }

    private static function gfTables(): array
    {
        static $tables = null;
        if ($tables !== null) {
            return $tables;
        }

        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            $exp[$i] = $exp[$i - 255];
        }

        return $tables = [$exp, $log];
    }

    private static function gfMul(int $a, int $b, array $exp, array $log): int
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }

        return $exp[$log[$a] + $log[$b]];
    }

    /**
     * @return list<int>
     */
    private static function rsGenerator(int $degree, array $exp, array $log): array
    {
        $poly = [1];
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($poly) + 1, 0);
            $factor = $exp[$i];
            foreach ($poly as $j => $coef) {
                $next[$j] ^= $coef;
                $next[$j + 1] ^= self::gfMul($coef, $factor, $exp, $log);
            }
            $poly = $next;
        }

        return $poly;
    }

    private static function placeFinder(array &$grid, array &$reserved, int $startX, int $startY): void
    {
        for ($dy = 0; $dy < 7; $dy++) {
            for ($dx = 0; $dx < 7; $dx++) {
                $isDark = ($dy === 0 || $dy === 6 || $dx === 0 || $dx === 6 || ($dy >= 2 && $dy <= 4 && $dx >= 2 && $dx <= 4));
                $grid[$startY + $dy][$startX + $dx] = $isDark ? 1 : 0;
                $reserved[$startY + $dy][$startX + $dx] = true;
            }
        }
    }

    private static function placeSeparators(array &$grid, array &$reserved, int $size): void
    {
        for ($i = 0; $i < 8; $i++) {
            $coords = [
                [7, $i], [$i, 7],
                [$size - 8, $i], [$size - 1 - $i, 7],
                [$i, $size - 8], [7, $size - 1 - $i],
            ];
            foreach ($coords as [$x, $y]) {
                $grid[$y][$x] = 0;
                $reserved[$y][$x] = true;
            }
        }
    }

    private static function placeAlignmentPatterns(array &$grid, array &$reserved, array $centers): void
    {
        if ($centers === []) {
            return;
        }

        foreach ($centers as $cy) {
            foreach ($centers as $cx) {
                if ($reserved[$cy][$cx]) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $dark = max(abs($dx), abs($dy)) !== 1;
                        $grid[$cy + $dy][$cx + $dx] = $dark ? 1 : 0;
                        $reserved[$cy + $dy][$cx + $dx] = true;
                    }
                }
            }
        }
    }

    private static function placeTimingPatterns(array &$grid, array &$reserved, int $size): void
    {
        for ($i = 8; $i < $size - 8; $i++) {
            $bit = ($i % 2 === 0) ? 1 : 0;
            if (!$reserved[6][$i]) {
                $grid[6][$i] = $bit;
                $reserved[6][$i] = true;
            }
            if (!$reserved[$i][6]) {
                $grid[$i][6] = $bit;
                $reserved[$i][6] = true;
            }
        }
    }

    private static function reserveFormatAreas(array &$reserved, int $size): void
    {
        for ($i = 0; $i <= 8; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
        for ($i = $size - 8; $i < $size; $i++) {
            $reserved[8][$i] = true;
        }
        for ($i = $size - 7; $i < $size; $i++) {
            $reserved[$i][8] = true;
        }
    }

    private static function placeDataBits(array &$grid, array $reserved, int $size, string $bits): void
    {
        $bitIdx = 0;
        $bitLen = strlen($bits);
        $upward = true;
        $col = $size - 1;

        while ($col > 0) {
            if ($col === 6) {
                $col--;
            }

            for ($step = 0; $step < $size; $step++) {
                $row = $upward ? ($size - 1 - $step) : $step;
                for ($dc = 0; $dc < 2; $dc++) {
                    $c = $col - $dc;
                    if (!$reserved[$row][$c]) {
                        $grid[$row][$c] = ($bitIdx < $bitLen && $bits[$bitIdx] === '1') ? 1 : 0;
                        $bitIdx++;
                    }
                }
            }

            $upward = !$upward;
            $col -= 2;
        }
    }

    private static function applyMask(array &$grid, array $reserved, int $size, int $mask): void
    {
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($reserved[$r][$c]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($r + $c) % 2 === 0,
                    1 => $r % 2 === 0,
                    2 => $c % 3 === 0,
                    3 => ($r + $c) % 3 === 0,
                    4 => (intdiv($r, 2) + intdiv($c, 3)) % 2 === 0,
                    5 => (($r * $c) % 2) + (($r * $c) % 3) === 0,
                    6 => ((($r * $c) % 2) + (($r * $c) % 3)) % 2 === 0,
                    7 => ((($r + $c) % 2) + (($r * $c) % 3)) % 2 === 0,
                    default => false,
                };
                if ($invert) {
                    $grid[$r][$c] ^= 1;
                }
            }
        }
    }

    private static function writeFormatBits(array &$grid, int $size, int $mask): void
    {
        $fmt = self::FORMAT_STRINGS_M[$mask];

        for ($i = 0; $i < 15; $i++) {
            $bit = ($fmt >> $i) & 1;

            // Vertical along column 8
            if ($i < 6) {
                $grid[$i][8] = $bit;
            } elseif ($i < 8) {
                $grid[$i + 1][8] = $bit;
            } else {
                $grid[$size - 15 + $i][8] = $bit;
            }

            // Horizontal along row 8
            if ($i < 8) {
                $grid[8][$size - 1 - $i] = $bit;
            } elseif ($i < 9) {
                $grid[8][15 - $i] = $bit;
            } else {
                $grid[8][14 - $i] = $bit;
            }
        }
    }

    private static function scoreMatrix(array $grid, int $size): int
    {
        $penalty = 0;

        // Rule 1: 5+ consecutive modules in row or column
        for ($i = 0; $i < $size; $i++) {
            $rowRun = 1;
            $colRun = 1;
            for ($j = 1; $j < $size; $j++) {
                if ($grid[$i][$j] === $grid[$i][$j - 1]) {
                    $rowRun++;
                } else {
                    if ($rowRun >= 5) {
                        $penalty += 3 + ($rowRun - 5);
                    }
                    $rowRun = 1;
                }
                if ($grid[$j][$i] === $grid[$j - 1][$i]) {
                    $colRun++;
                } else {
                    if ($colRun >= 5) {
                        $penalty += 3 + ($colRun - 5);
                    }
                    $colRun = 1;
                }
            }
            if ($rowRun >= 5) {
                $penalty += 3 + ($rowRun - 5);
            }
            if ($colRun >= 5) {
                $penalty += 3 + ($colRun - 5);
            }
        }

        // Rule 2: 2x2 blocks of same color
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $v = $grid[$r][$c];
                if ($v === $grid[$r][$c + 1] && $v === $grid[$r + 1][$c] && $v === $grid[$r + 1][$c + 1]) {
                    $penalty += 3;
                }
            }
        }

        return $penalty;
    }
}
