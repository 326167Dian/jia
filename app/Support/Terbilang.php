<?php

namespace App\Support;

/**
 * Mengubah angka menjadi kalimat terbilang Bahasa Indonesia.
 * Contoh: 1500000 => "Satu Juta Lima Ratus Ribu Rupiah".
 */
class Terbilang
{
    private const WORDS = [
        '', 'satu', 'dua', 'tiga', 'empat', 'lima',
        'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas',
    ];

    public static function make(int $number): string
    {
        if ($number < 0) {
            return 'minus '.self::make(abs($number));
        }

        if ($number === 0) {
            return 'nol';
        }

        return trim(preg_replace('/\s+/', ' ', self::convert($number)));
    }

    public static function rupiah(int $number): string
    {
        return ucwords(self::make($number)).' Rupiah';
    }

    private static function convert(int $n): string
    {
        if ($n < 12) {
            return self::WORDS[$n];
        }
        if ($n < 20) {
            return self::convert($n - 10).' belas';
        }
        if ($n < 100) {
            return self::convert(intdiv($n, 10)).' puluh '.self::convert($n % 10);
        }
        if ($n < 200) {
            return 'seratus '.self::convert($n - 100);
        }
        if ($n < 1000) {
            return self::convert(intdiv($n, 100)).' ratus '.self::convert($n % 100);
        }
        if ($n < 2000) {
            return 'seribu '.self::convert($n - 1000);
        }
        if ($n < 1000000) {
            return self::convert(intdiv($n, 1000)).' ribu '.self::convert($n % 1000);
        }
        if ($n < 1000000000) {
            return self::convert(intdiv($n, 1000000)).' juta '.self::convert($n % 1000000);
        }
        if ($n < 1000000000000) {
            return self::convert(intdiv($n, 1000000000)).' miliar '.self::convert($n % 1000000000);
        }

        return self::convert(intdiv($n, 1000000000000)).' triliun '.self::convert($n % 1000000000000);
    }
}
