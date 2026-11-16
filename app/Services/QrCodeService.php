<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Self-contained ISO/IEC 18004 compliant QR Code Generator for NxtPerson.
 * Generates standards-compliant SVG QR codes for URLs and text without external dependencies.
 *
 * Security Features:
 * - Strict input length bounds (1 to 106 bytes, single-block ISO-18004 L).
 * - Strict color validation preventing SVG attribute breakout / XSS.
 * - XML entity escaping and numeric attribute sanitization.
 * - Deterministic Reed-Solomon GF(256) error correction with BCH format protection.
 */
class QrCodeService
{
    // Galois Field GF(256) tables for Reed-Solomon error correction
    protected static ?array $gfExp = null;

    protected static ?array $gfLog = null;

    protected static function initGf(): void
    {
        if (self::$gfExp !== null) {
            return;
        }

        self::$gfExp = array_fill(0, 512, 0);
        self::$gfLog = array_fill(0, 256, 0);

        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            self::$gfExp[$i] = $x;
            self::$gfLog[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D; // Primitive polynomial x^8 + x^4 + x^3 + x^2 + 1
            }
        }
        for ($i = 255; $i < 512; $i++) {
            self::$gfExp[$i] = self::$gfExp[$i - 255];
        }
    }

    protected static function gfMul(int $x, int $y): int
    {
        if ($x === 0 || $y === 0) {
            return 0;
        }

        return self::$gfExp[self::$gfLog[$x] + self::$gfLog[$y]];
    }

    protected static function rsGeneratorPoly(int $degree): array
    {
        $poly = [1];
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($poly) + 1, 0);
            $factor = self::$gfExp[$i];
            for ($j = 0; $j < count($poly); $j++) {
                $next[$j] ^= self::gfMul($poly[$j], $factor);
                $next[$j + 1] ^= $poly[$j];
            }
            $poly = $next;
        }

        return $poly;
    }

    protected static function rsEncode(array $data, int $ecCount): array
    {
        self::initGf();
        $gen = self::rsGeneratorPoly($ecCount);
        $res = array_fill(0, count($data) + $ecCount, 0);
        for ($i = 0; $i < count($data); $i++) {
            $res[$i] = $data[$i];
        }

        for ($i = 0; $i < count($data); $i++) {
            $coef = $res[$i];
            if ($coef !== 0) {
                for ($j = 0; $j < count($gen); $j++) {
                    $res[$i + $j] ^= self::gfMul($gen[$j], $coef);
                }
            }
        }

        return array_slice($res, count($data));
    }

    /**
     * Validate and sanitize CSS color input.
     */
    protected function sanitizeColor(string $color, string $default): string
    {
        $trimmed = trim($color);
        if (preg_match('/^#[0-9a-fA-F]{3,8}$|^[a-zA-Z]{3,20}$/', $trimmed)) {
            return $trimmed;
        }

        return $default;
    }

    /**
     * Generate an SVG QR code for the given text.
     *
     * @throws InvalidArgumentException
     */
    public function generateSvg(string $text, int $displaySize = 240, string $darkColor = '#0c365b', string $lightColor = '#ffffff'): string
    {
        $len = strlen($text);

        if ($len === 0) {
            throw new InvalidArgumentException('QR Code text cannot be empty.');
        }

        if ($len > 106) {
            throw new InvalidArgumentException("QR Code text length ({$len} bytes) exceeds maximum supported single-block capacity of 106 bytes.");
        }

        self::initGf();

        $safeDark = $this->sanitizeColor($darkColor, '#0c365b');
        $safeLight = $this->sanitizeColor($lightColor, '#ffffff');
        $safeDisplaySize = max(64, min(1024, $displaySize));

        // Select appropriate Version based on byte length:
        // Version 3-L (29x29) holds up to 53 bytes
        // Version 4-L (33x33) holds up to 78 bytes
        // Version 5-L (37x37) holds up to 106 bytes
        if ($len <= 53) {
            $version = 3;
            $totalCodewords = 70;
            $dataCodewords = 55;
            $ecCodewords = 15;
            $alignCenters = [6, 22];
        } elseif ($len <= 78) {
            $version = 4;
            $totalCodewords = 100;
            $dataCodewords = 80;
            $ecCodewords = 20;
            $alignCenters = [6, 26];
        } else {
            $version = 5;
            $totalCodewords = 134;
            $dataCodewords = 108;
            $ecCodewords = 26;
            $alignCenters = [6, 30];
        }

        $size = 17 + 4 * $version; // 29 for V3, 33 for V4, 37 for V5

        // 1. Data Encoding in 8-bit Byte Mode
        // Mode indicator: 0100 (4 bits)
        // Character count: 8 bits for V1-9
        $bitBuffer = '0100';
        $bitBuffer .= sprintf('%08b', $len);
        for ($i = 0; $i < $len; $i++) {
            $bitBuffer .= sprintf('%08b', ord($text[$i]));
        }

        // Terminator (up to 4 zeroes)
        $maxBits = $dataCodewords * 8;
        $bitBuffer .= substr('0000', 0, max(0, min(4, $maxBits - strlen($bitBuffer))));

        // Align to 8 bits
        if (strlen($bitBuffer) % 8 !== 0) {
            $bitBuffer .= str_repeat('0', 8 - (strlen($bitBuffer) % 8));
        }

        // Pad bytes (0xEC, 0x11)
        $padBytes = ['11101100', '00010001'];
        $padIdx = 0;
        while (strlen($bitBuffer) < $maxBits) {
            $bitBuffer .= $padBytes[$padIdx % 2];
            $padIdx++;
        }

        // Convert bit string to bytes
        $data = [];
        for ($i = 0; $i < strlen($bitBuffer); $i += 8) {
            $data[] = bindec(substr($bitBuffer, $i, 8));
        }

        // 2. Reed-Solomon Error Correction
        $ec = self::rsEncode($data, $ecCodewords);
        $allCodewords = array_merge($data, $ec);

        // 3. Matrix Setup
        $matrix = array_fill(0, $size, array_fill(0, $size, null));
        $isFunction = array_fill(0, $size, array_fill(0, $size, false));

        // Finder patterns at (0,0), (0, size-7), (size-7, 0)
        $addFinder = function (int $row, int $col) use (&$matrix, &$isFunction, $size) {
            for ($r = -1; $r <= 7; $r++) {
                for ($c = -1; $c <= 7; $c++) {
                    $currR = $row + $r;
                    $currC = $col + $c;
                    if ($currR >= 0 && $currR < $size && $currC >= 0 && $currC < $size) {
                        $isFunction[$currR][$currC] = true;
                        if ($r >= 0 && $r <= 6 && $c >= 0 && $c <= 6) {
                            if ($r === 0 || $r === 6 || $c === 0 || $c === 6 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4)) {
                                $matrix[$currR][$currC] = 1;
                            } else {
                                $matrix[$currR][$currC] = 0;
                            }
                        } else {
                            $matrix[$currR][$currC] = 0; // Separator
                        }
                    }
                }
            }
        };

        $addFinder(0, 0);
        $addFinder(0, $size - 7);
        $addFinder($size - 7, 0);

        // Alignment patterns
        $addAlignment = function (int $row, int $col) use (&$matrix, &$isFunction) {
            for ($r = -2; $r <= 2; $r++) {
                for ($c = -2; $c <= 2; $c++) {
                    $currR = $row + $r;
                    $currC = $col + $c;
                    if (! $isFunction[$currR][$currC]) {
                        $isFunction[$currR][$currC] = true;
                        if (abs($r) === 2 || abs($c) === 2 || ($r === 0 && $c === 0)) {
                            $matrix[$currR][$currC] = 1;
                        } else {
                            $matrix[$currR][$currC] = 0;
                        }
                    }
                }
            }
        };

        foreach ($alignCenters as $ar) {
            foreach ($alignCenters as $ac) {
                // Skip corners where finders reside
                if (($ar === 6 && $ac === 6) || ($ar === 6 && $ac === $alignCenters[count($alignCenters) - 1]) || ($ar === $alignCenters[count($alignCenters) - 1] && $ac === 6)) {
                    continue;
                }
                $addAlignment($ar, $ac);
            }
        }

        // Timing patterns
        for ($i = 8; $i < $size - 8; $i++) {
            if (! $isFunction[6][$i]) {
                $isFunction[6][$i] = true;
                $matrix[6][$i] = ($i % 2 === 0) ? 1 : 0;
            }
            if (! $isFunction[$i][6]) {
                $isFunction[$i][6] = true;
                $matrix[$i][6] = ($i % 2 === 0) ? 1 : 0;
            }
        }

        // Dark module
        $matrix[4 * $version + 9][8] = 1;
        $isFunction[4 * $version + 9][8] = true;

        // Reserve format info areas
        for ($i = 0; $i < 9; $i++) {
            if ($i !== 6) {
                $isFunction[8][$i] = true;
                $isFunction[$i][8] = true;
            }
        }
        for ($i = $size - 8; $i < $size; $i++) {
            $isFunction[8][$i] = true;
            $isFunction[$i][8] = true;
        }

        // 4. Data Placement in 2-column zigzag
        $allBits = '';
        foreach ($allCodewords as $byte) {
            $allBits .= sprintf('%08b', $byte);
        }

        $bitIdx = 0;
        $bitLen = strlen($allBits);
        $upward = true;

        for ($col = $size - 1; $col > 0; $col -= 2) {
            if ($col === 6) {
                $col--; // Skip vertical timing column
            }
            $rows = $upward ? range($size - 1, 0) : range(0, $size - 1);
            foreach ($rows as $row) {
                for ($c = 0; $c < 2; $c++) {
                    $currCol = $col - $c;
                    if (! $isFunction[$row][$currCol]) {
                        $val = ($bitIdx < $bitLen) ? (int) $allBits[$bitIdx] : 0;
                        $bitIdx++;

                        // Apply standard Mask 0: (row + col) % 2 == 0
                        if (($row + $currCol) % 2 === 0) {
                            $val ^= 1;
                        }
                        $matrix[$row][$currCol] = $val;
                    }
                }
            }
            $upward = ! $upward;
        }

        // 5. Format Information: Level L (01), Mask 0 (000) -> 01000 with BCH(15,5) mask 101010000010010
        // Standard Format bits for (L, Mask 0) = 0x77C4 -> 111011111000100
        $formatBits = '111011111000100';

        // Place format bits around top-left
        $coords1 = [
            [8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8],
            [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8],
        ];
        for ($i = 0; $i < 15; $i++) {
            $matrix[$coords1[$i][0]][$coords1[$i][1]] = (int) $formatBits[$i];
        }

        // Place format bits split between bottom-left and top-right
        $coords2 = [
            [$size - 1, 8], [$size - 2, 8], [$size - 3, 8], [$size - 4, 8], [$size - 5, 8], [$size - 6, 8], [$size - 7, 8],
            [8, $size - 8], [8, $size - 7], [8, $size - 6], [8, $size - 5], [8, $size - 4], [8, $size - 3], [8, $size - 2], [8, $size - 1],
        ];
        for ($i = 0; $i < 15; $i++) {
            $matrix[$coords2[$i][0]][$coords2[$i][1]] = (int) $formatBits[$i];
        }

        // 6. Render SVG with 4-module quiet zone
        $quietZone = 4;
        $totalModules = $size + 2 * $quietZone;

        $svg = [];
        $svg[] = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" class="w-full h-full" shape-rendering="crispEdges">',
            $totalModules,
            $totalModules,
            $safeDisplaySize,
            $safeDisplaySize
        );
        $svg[] = sprintf('<rect width="100%%" height="100%%" fill="%s"/>', htmlspecialchars($safeLight, ENT_QUOTES | ENT_XML1, 'UTF-8'));

        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c] === 1) {
                    $svg[] = sprintf(
                        '<rect x="%d" y="%d" width="1" height="1" fill="%s"/>',
                        $c + $quietZone,
                        $r + $quietZone,
                        htmlspecialchars($safeDark, ENT_QUOTES | ENT_XML1, 'UTF-8')
                    );
                }
            }
        }

        $svg[] = '</svg>';

        return implode("\n", $svg);
    }
}
