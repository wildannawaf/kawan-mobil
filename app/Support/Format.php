<?php

namespace App\Support;

use Carbon\Carbon;

class Format
{
    public const JT = 1_000_000;

    public const BODY_LABEL = [
        'hatchback' => 'Hatchback',
        'mpv' => 'MPV',
        'suv' => 'SUV',
        'sedan' => 'Sedan',
    ];

    public const TRANSMISSION_LABEL = [
        'manual' => 'Manual',
        'automatic' => 'Otomatis',
    ];

    public const STATUS_LABEL = [
        'verified' => 'Terverifikasi',
        'estimated' => 'Estimasi',
        'demo' => 'Data demo',
        'unavailable' => 'Belum ada data',
    ];

    public const STATUS_EXPLAIN = [
        'verified' => 'Diambil dari sumber resmi yang bisa dicek.',
        'estimated' => 'Rentang perkiraan dari beberapa sumber. Angka sebenarnya bisa berbeda.',
        'demo' => 'Angka contoh untuk prototipe. Jangan dipakai untuk mengambil keputusan.',
        'unavailable' => 'Kami belum memiliki data ini.',
    ];

    public const IMPACT_LABEL = [
        'ringan' => 'Ringan',
        'biaya' => 'Perlu biaya',
        'serius' => 'Serius',
    ];

    public const IMPACT_DESCRIPTION = [
        'ringan' => 'Tidak memengaruhi keselamatan. Biasanya selesai dengan servis rutin.',
        'biaya' => 'Tidak langsung berbahaya, tetapi perbaikannya cukup mahal.',
        'serius' => 'Memengaruhi keselamatan atau sangat mahal. Periksakan ke mekanik sebelum membeli.',
    ];

    public static function rupiahShort(int|float $value): string
    {
        if ($value >= self::JT) {
            $jt = $value / self::JT;
            $text = fmod($jt, 1.0) === 0.0
                ? number_format($jt, 0, ',', '.')
                : rtrim(rtrim(number_format($jt, 1, ',', '.'), '0'), ',');

            return "Rp{$text} juta";
        }

        $rb = (int) round($value / 1000);

        return 'Rp'.number_format($rb, 0, ',', '.').' ribu';
    }

    /**
     * @param  array{min: int|float, max: int|float}  $range
     */
    public static function rupiahRange(array $range): string
    {
        if ($range['min'] >= self::JT && $range['max'] >= self::JT) {
            $fmt = static function (int|float $v): string {
                $jt = $v / self::JT;

                return fmod($jt, 1.0) === 0.0
                    ? number_format($jt, 0, ',', '.')
                    : rtrim(rtrim(number_format($jt, 1, ',', '.'), '0'), ',');
            };

            return 'Rp'.$fmt($range['min']).'–'.$fmt($range['max']).' juta';
        }

        return self::rupiahShort($range['min']).' – '.self::rupiahShort($range['max']);
    }

    public static function number(int|float $n): string
    {
        return number_format($n, 0, ',', '.');
    }

    /**
     * @param  array{min: int|float, max: int|float}  $range
     */
    public static function range(array $range, string $unit = ''): string
    {
        $u = $unit !== '' ? " {$unit}" : '';
        if ($range['min'] === $range['max']) {
            return self::number($range['min']).$u;
        }

        return self::number($range['min']).'–'.self::number($range['max']).$u;
    }

    public static function years(int $start, ?int $end): string
    {
        return $end ? "{$start}–{$end}" : "{$start}–sekarang";
    }

    public static function dateId(string $iso): string
    {
        try {
            $d = Carbon::parse($iso);
            $months = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];

            return $d->day.' '.($months[$d->month] ?? $d->format('F')).' '.$d->year;
        } catch (\Throwable) {
            return $iso;
        }
    }
}
