<?php
declare(strict_types=1);

namespace App\Services;

/**
 * A small QR encoder for tracking links: byte mode, error correction M, versions 1–6
 * (up to 106 bytes), fixed mask 0. Returns an inline SVG, so no library and no request
 * to a third party ever sees the link.
 */
final class QrService
{
    /** version => [error correction bytes per block, number of blocks, data bytes] */
    private const VERSIONS = [1 => [10, 1, 16], 2 => [16, 1, 28], 3 => [26, 1, 44], 4 => [18, 2, 64], 5 => [24, 2, 86], 6 => [16, 4, 108]];

    /** @return string|null null when the text is too long to encode */
    public function svg(string $text): ?string
    {
        $matrix = $this->matrix($text);
        if ($matrix === null) {
            return null;
        }
        $path = '';
        foreach ($matrix as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $path .= 'M' . ($x + 4) . ' ' . ($y + 4) . 'h1v1h-1z';
                }
            }
        }
        $size = count($matrix) + 8;   // 4 quiet modules on each side
        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 $size $size\" width=\"220\" height=\"220\" role=\"img\" aria-label=\"QR\" shape-rendering=\"crispEdges\">"
            . "<rect width=\"$size\" height=\"$size\" fill=\"#fff\"/><path fill=\"#000\" d=\"$path\"/></svg>";
    }

    /** @return list<list<int>>|null rows of modules, 1 = dark */
    public function matrix(string $text): ?array
    {
        foreach (self::VERSIONS as $version => [$ecc, $blocks, $capacity]) {
            if (strlen($text) + 2 <= $capacity) {
                return $this->draw($version, $this->interleave($this->data($text, $capacity), $ecc, $blocks));
            }
        }
        return null;
    }

    /** Mode, length, bytes, terminator and padding. */
    private function data(string $text, int $capacity): array
    {
        $bits = '0100' . sprintf('%08b', strlen($text));
        foreach (str_split($text) as $char) {
            $bits .= sprintf('%08b', ord($char));
        }
        $bytes = array_map('bindec', str_split($bits . '0000', 8));
        for ($pad = 0; count($bytes) < $capacity; $pad++) {
            $bytes[] = $pad % 2 ? 0x11 : 0xEC;
        }
        return $bytes;
    }

    private function interleave(array $data, int $ecc, int $blocks): array
    {
        $parts = array_chunk($data, intdiv(count($data), $blocks));
        $checks = array_map(fn (array $p) => $this->reedSolomon($p, $ecc), $parts);
        $out = [];
        foreach ([$parts, $checks] as $set) {
            for ($i = 0; $i < count($set[0]); $i++) {
                foreach ($set as $block) {
                    $out[] = $block[$i];
                }
            }
        }
        return $out;
    }

    private function reedSolomon(array $data, int $length): array
    {
        // GF(256) with the QR polynomial 0x11D.
        $exp = $log = [];
        for ($i = 0, $x = 1; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x = ($x << 1) ^ ($x & 0x80 ? 0x11D : 0);
        }
        $mul = fn (int $a, int $b): int => $a && $b ? $exp[($log[$a] + $log[$b]) % 255] : 0;
        $generator = [1];
        for ($i = 0; $i < $length; $i++) {
            $next = array_fill(0, count($generator) + 1, 0);
            foreach ($generator as $j => $c) {
                $next[$j] ^= $c;
                $next[$j + 1] ^= $mul($c, $exp[$i]);
            }
            $generator = $next;
        }
        $rest = array_fill(0, $length, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($rest);
            $rest[] = 0;
            for ($i = 0; $i < $length; $i++) {
                $rest[$i] ^= $mul($generator[$i + 1], $factor);
            }
        }
        return $rest;
    }

    private function draw(int $version, array $codewords): array
    {
        $size = 17 + 4 * $version;
        $m = array_fill(0, $size, array_fill(0, $size, null));
        $box = function (int $cx, int $cy, int $radius, array $light) use (&$m, $size): void {
            for ($dy = -$radius; $dy <= $radius; $dy++) {
                for ($dx = -$radius; $dx <= $radius; $dx++) {
                    if ($cx + $dx >= 0 && $cx + $dx < $size && $cy + $dy >= 0 && $cy + $dy < $size) {
                        $m[$cy + $dy][$cx + $dx] = in_array(max(abs($dx), abs($dy)), $light, true) ? 0 : 1;
                    }
                }
            }
        };
        $box(3, 3, 4, [2, 4]);                   // finders with their separators
        $box($size - 4, 3, 4, [2, 4]);
        $box(3, $size - 4, 4, [2, 4]);
        if ($version > 1) {
            $box($size - 7, $size - 7, 2, [1]);  // alignment
        }
        for ($i = 8; $i < $size - 8; $i++) {     // timing
            $m[6][$i] = $m[$i][6] = 1 - $i % 2;
        }
        // Format information: level M (00), mask 0.
        $rem = 0;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $format = $rem ^ 0x5412;
        $bit = fn (int $i): int => ($format >> $i) & 1;
        for ($i = 0; $i <= 5; $i++) {
            $m[$i][8] = $bit($i);
        }
        $m[7][8] = $bit(6);
        $m[8][8] = $bit(7);
        $m[8][7] = $bit(8);
        for ($i = 9; $i < 15; $i++) {
            $m[8][14 - $i] = $bit($i);
        }
        for ($i = 0; $i < 8; $i++) {
            $m[8][$size - 1 - $i] = $bit($i);
        }
        for ($i = 8; $i < 15; $i++) {
            $m[$size - 15 + $i][8] = $bit($i);
        }
        $m[$size - 8][8] = 1;
        // Data: two columns at a time, bottom-up then top-down, skipping the timing column.
        $n = 0;
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($v = 0; $v < $size; $v++) {
                $y = (($right + 1) & 2) === 0 ? $size - 1 - $v : $v;
                foreach ([$right, $right - 1] as $x) {
                    if ($m[$y][$x] !== null) {
                        continue;
                    }
                    $dark = $n < count($codewords) * 8 ? ($codewords[$n >> 3] >> (7 - ($n & 7))) & 1 : 0;
                    $n++;
                    $m[$y][$x] = $dark ^ (($x + $y) % 2 === 0 ? 1 : 0);
                }
            }
        }
        return $m;
    }
}
