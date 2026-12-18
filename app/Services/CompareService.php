<?php

namespace App\Services;

use App\Support\Format;

class CompareService
{
    public const PRIORITIES = [
        ['id' => 'irit', 'label' => 'Irit BBM', 'rows' => ['bbm']],
        ['id' => 'kabin-luas', 'label' => 'Kabin luas / 7 kursi', 'rows' => ['kursi', 'bodi']],
        ['id' => 'perawatan-murah', 'label' => 'Biaya rutin rendah', 'rows' => ['pajak', 'servis', 'rutin']],
        ['id' => 'perjalanan-jauh', 'label' => 'Sering perjalanan jauh', 'rows' => ['kursi', 'bbm', 'cocok']],
        ['id' => 'kota', 'label' => 'Pemakaian di kota', 'rows' => ['bodi', 'bbm', 'cocok']],
    ];

    public const GROUPS = [
        'Harga dan biaya',
        'Ukuran dan mesin',
        'Risiko dan kecocokan',
    ];

    public function __construct(private readonly CatalogService $catalog)
    {
    }

    /**
     * @param  array<int, array{value: array{min: int|float, max: int|float}|null, status: string}>  $values
     * @return array{value: array{min: int|float, max: int|float}|null, status: string}
     */
    private function combine(array $values): array
    {
        $known = array_values(array_filter($values, static fn ($v) => $v['value'] !== null));
        if ($known === []) {
            return ['value' => null, 'status' => 'unavailable'];
        }
        $statuses = array_column($known, 'status');
        $status = in_array('demo', $statuses, true)
            ? 'demo'
            : (in_array('estimated', $statuses, true) ? 'estimated' : 'verified');

        return [
            'value' => [
                'min' => min(array_map(static fn ($v) => $v['value']['min'], $known)),
                'max' => max(array_map(static fn ($v) => $v['value']['max'], $known)),
            ],
            'status' => $status,
        ];
    }

    /** @param array<string, mixed> $car */
    public function fuelEconomyOf(array $car): array
    {
        return $this->combine(array_map(
            static fn ($v) => ['value' => $v['fuelEconomy']['value'] ?? null, 'status' => $v['fuelEconomy']['status']],
            $car['variants']
        ));
    }

    /** @param array<string, mixed> $car */
    public function engineOf(array $car): array
    {
        return $this->combine(array_map(
            static fn ($v) => [
                'value' => ($v['engineCc']['value'] ?? null) === null ? null : ['min' => $v['engineCc']['value'], 'max' => $v['engineCc']['value']],
                'status' => $v['engineCc']['status'],
            ],
            $car['variants']
        ));
    }

    /** @param array<string, mixed> $car */
    public function routineCostOf(array $car): array
    {
        $t = $car['ownership']['annualTax'];
        $s = $car['ownership']['serviceCostPerYear'];
        if (($t['value'] ?? null) === null || ($s['value'] ?? null) === null) {
            return ['value' => null, 'status' => 'unavailable'];
        }
        $statuses = [$t['status'], $s['status']];
        $status = in_array('demo', $statuses, true)
            ? 'demo'
            : (in_array('estimated', $statuses, true) ? 'estimated' : 'verified');

        return [
            'value' => [
                'min' => $t['value']['min'] + $s['value']['min'],
                'max' => $t['value']['max'] + $s['value']['max'],
            ],
            'status' => $status,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $list
     * @return array<int, array<string, mixed>>
     */
    public function buildRows(array $list): array
    {
        $cell = static function (?array $value, string $status, callable $fmt): array {
            return $value !== null
                ? ['text' => $fmt($value), 'status' => $status]
                : ['text' => 'Belum ada data', 'status' => 'unavailable'];
        };

        return [
            [
                'id' => 'harga',
                'label' => 'Harga pasar',
                'group' => 'Harga dan biaya',
                'hint' => 'Kisaran semua varian',
                'cells' => array_map(function ($c) use ($cell) {
                    $r = $this->catalog->carPriceRange($c);
                    $status = $this->catalog->carPriceStatus($c);

                    return $cell($r, $r ? $status : 'unavailable', static fn ($v) => Format::rupiahRange($v));
                }, $list),
            ],
            [
                'id' => 'pajak',
                'label' => 'Pajak tahunan',
                'group' => 'Harga dan biaya',
                'cells' => array_map(
                    static fn ($c) => $cell($c['ownership']['annualTax']['value'] ?? null, $c['ownership']['annualTax']['status'], static fn ($v) => Format::rupiahRange($v)),
                    $list
                ),
            ],
            [
                'id' => 'servis',
                'label' => 'Servis rutin per tahun',
                'group' => 'Harga dan biaya',
                'cells' => array_map(
                    static fn ($c) => $cell($c['ownership']['serviceCostPerYear']['value'] ?? null, $c['ownership']['serviceCostPerYear']['status'], static fn ($v) => Format::rupiahRange($v)),
                    $list
                ),
            ],
            [
                'id' => 'rutin',
                'label' => 'Pajak + servis per tahun',
                'group' => 'Harga dan biaya',
                'hint' => 'Belum termasuk BBM dan perbaikan',
                'cells' => array_map(function ($c) use ($cell) {
                    $r = $this->routineCostOf($c);

                    return $cell($r['value'], $r['status'], static fn ($v) => Format::rupiahRange($v));
                }, $list),
            ],
            [
                'id' => 'bodi',
                'label' => 'Jenis bodi',
                'group' => 'Ukuran dan mesin',
                'cells' => array_map(
                    static fn ($c) => ['text' => Format::BODY_LABEL[$c['body']] ?? strtoupper($c['body'])],
                    $list
                ),
            ],
            [
                'id' => 'kursi',
                'label' => 'Jumlah kursi',
                'group' => 'Ukuran dan mesin',
                'cells' => array_map(
                    static fn ($c) => ($c['seats']['value'] ?? null) === null
                        ? ['text' => 'Belum ada data', 'status' => 'unavailable']
                        : ['text' => (string) $c['seats']['value'], 'status' => $c['seats']['status']],
                    $list
                ),
            ],
            [
                'id' => 'transmisi',
                'label' => 'Transmisi tersedia',
                'group' => 'Ukuran dan mesin',
                'cells' => array_map(
                    fn ($c) => ['text' => implode(', ', array_map(static fn ($t) => Format::TRANSMISSION_LABEL[$t] ?? $t, $this->catalog->carTransmissions($c)))],
                    $list
                ),
            ],
            [
                'id' => 'mesin',
                'label' => 'Kapasitas mesin',
                'group' => 'Ukuran dan mesin',
                'cells' => array_map(function ($c) use ($cell) {
                    $r = $this->engineOf($c);

                    return $cell($r['value'], $r['status'], static fn ($v) => Format::range($v, 'cc'));
                }, $list),
            ],
            [
                'id' => 'bbm',
                'label' => 'Konsumsi BBM',
                'group' => 'Ukuran dan mesin',
                'hint' => 'Pemakaian nyata, semakin besar semakin irit',
                'cells' => array_map(function ($c) use ($cell) {
                    $r = $this->fuelEconomyOf($c);

                    return $cell($r['value'], $r['status'], static fn ($v) => Format::range($v, 'km/l'));
                }, $list),
            ],
            [
                'id' => 'risiko',
                'label' => 'Risiko utama',
                'group' => 'Risiko dan kecocokan',
                'cells' => array_map(static fn ($c) => ['text' => '', 'list' => $c['verdict']['mainRisks']], $list),
            ],
            [
                'id' => 'cocok',
                'label' => 'Cocok untuk',
                'group' => 'Risiko dan kecocokan',
                'cells' => array_map(static fn ($c) => ['text' => '', 'list' => $c['verdict']['suitableFor']], $list),
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $list
     * @return array<int, string>
     */
    public function conclusionFor(string $priority, array $list): array
    {
        $names = fn (array $cs) => implode(' dan ', array_map(fn ($c) => $this->catalog->carName($c), $cs));
        $missing = fn (array $cs) => $cs !== [] ? ['Data '.$names($cs).' belum tersedia untuk ukuran ini, jadi tidak ikut dibandingkan.'] : [];
        $mid = static fn (array $r) => ($r['min'] + $r['max']) / 2;

        if ($priority === 'irit') {
            $withData = [];
            $without = [];
            foreach ($list as $c) {
                $r = $this->fuelEconomyOf($c)['value'];
                if ($r !== null) {
                    $withData[] = ['c' => $c, 'r' => $r];
                } else {
                    $without[] = $c;
                }
            }
            if ($withData === []) {
                return ['Belum ada data konsumsi BBM untuk mobil yang dipilih.'];
            }
            usort($withData, static fn ($a, $b) => $mid($b['r']) <=> $mid($a['r']));
            $best = $withData[0];
            $lines = ['Menurut data konsumsi BBM pemakaian nyata, '.$this->catalog->carName($best['c']).' paling irit ('.Format::range($best['r'], 'km/l').').'];
            foreach (array_slice($withData, 1) as $x) {
                $lines[] = $this->catalog->carName($x['c']).': '.Format::range($x['r'], 'km/l').'.';
            }
            $lines[] = 'Angka ini gabungan semua varian. Varian manual umumnya sedikit lebih irit dari otomatis.';

            return array_merge($lines, $missing($without));
        }

        if ($priority === 'kabin-luas') {
            $seven = array_values(array_filter($list, static fn ($c) => ($c['seats']['value'] ?? 0) >= 7));
            $others = array_values(array_filter($list, static fn ($c) => ($c['seats']['value'] ?? 0) < 7));
            if ($seven === []) {
                return ['Tidak ada mobil tujuh kursi di pilihan Anda. Semua pilihan berkapasitas lima orang.'];
            }
            $lines = ['Jika Anda sering membawa 6–7 orang: '.$names($seven).' memiliki tujuh kursi.'];
            if ($others !== []) {
                $lines[] = $names($others).' hanya lima kursi.';
            }
            $lines[] = 'Baris ketiga MPV kecil umumnya lebih nyaman untuk anak-anak atau perjalanan pendek.';

            return $lines;
        }

        if ($priority === 'perawatan-murah') {
            $withData = [];
            $without = [];
            foreach ($list as $c) {
                $r = $this->routineCostOf($c)['value'];
                if ($r !== null) {
                    $withData[] = ['c' => $c, 'r' => $r];
                } else {
                    $without[] = $c;
                }
            }
            if ($withData === []) {
                return ['Belum ada data pajak dan servis yang lengkap untuk mobil yang dipilih.'];
            }
            usort($withData, static fn ($a, $b) => $mid($a['r']) <=> $mid($b['r']));
            $lines = ['Dari pajak dan servis rutin per tahun, '.$this->catalog->carName($withData[0]['c']).' paling rendah ('.Format::rupiahRange($withData[0]['r']).').'];
            foreach (array_slice($withData, 1) as $x) {
                $lines[] = $this->catalog->carName($x['c']).': '.Format::rupiahRange($x['r']).'.';
            }
            $lines[] = 'Belum termasuk BBM dan perbaikan di luar servis rutin. Lihat bagian Penyakit Umum di halaman masing-masing mobil.';

            return array_merge($lines, $missing($without));
        }

        $fit = array_values(array_filter($list, static fn ($c) => in_array($priority, $c['goodFor'] ?? [], true)));
        $notFit = array_values(array_filter($list, static fn ($c) => ! in_array($priority, $c['goodFor'] ?? [], true)));
        $what = $priority === 'kota' ? 'pemakaian di kota' : 'perjalanan jauh';
        $lines = [
            $fit !== []
                ? 'Berdasarkan analisis di halaman Insight, '.$names($fit)." dinilai cocok untuk {$what}."
                : "Tidak ada pilihan Anda yang dinilai menonjol untuk {$what}.",
        ];
        foreach ($notFit as $c) {
            $reason = $c['verdict']['notSuitableFor'][0] ?? null;
            $lines[] = $this->catalog->carName($c).': '.($reason
                ? 'kurang cocok untuk '.lcfirst($reason).'.'
                : 'tidak ada catatan khusus.');
        }

        return $lines;
    }
}
