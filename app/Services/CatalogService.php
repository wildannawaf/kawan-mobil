<?php

namespace App\Services;

use App\Support\Format;
use Illuminate\Http\Request;

class CatalogService
{
    /** @var array<int, array<string, mixed>>|null */
    private ?array $cars = null;

    /** @var array<string, array{term: string, definition: string}>|null */
    private ?array $glossary = null;

    /** @return array<int, array<string, mixed>> */
    public function getAllCars(): array
    {
        if ($this->cars === null) {
            $raw = file_get_contents(resource_path('data/cars.json'));
            $this->cars = json_decode($raw ?: '[]', true) ?? [];
        }

        return $this->cars;
    }

    /** @return array<string, mixed>|null */
    public function getCar(string $slug): ?array
    {
        foreach ($this->getAllCars() as $car) {
            if ($car['slug'] === $slug) {
                return $car;
            }
        }

        return null;
    }

    /** @return array<string, array{term: string, definition: string}> */
    public function getGlossary(): array
    {
        if ($this->glossary === null) {
            $raw = file_get_contents(resource_path('data/glossary.json'));
            $this->glossary = json_decode($raw ?: '{}', true) ?? [];
        }

        return $this->glossary;
    }

    /** @return array{term: string, definition: string}|null */
    public function getGlossaryEntry(string $key): ?array
    {
        return $this->getGlossary()[$key] ?? null;
    }

    /** @param array<string, mixed> $car */
    public function carName(array $car): string
    {
        return $car['brand'].' '.$car['model'];
    }

    /** @return array<int, string> */
    public function getBrands(): array
    {
        $brands = array_unique(array_column($this->getAllCars(), 'brand'));
        sort($brands);

        return array_values($brands);
    }

    /** @return array<int, string> */
    public function getBodies(): array
    {
        return array_values(array_unique(array_column($this->getAllCars(), 'body')));
    }

    /** @return array{min: int, max: int} */
    public function getYearBounds(): array
    {
        $now = (int) date('Y');
        $cars = $this->getAllCars();
        $min = min(array_map(static fn ($c) => $c['yearStart'], $cars));
        $max = max(array_map(static fn ($c) => $c['yearEnd'] ?? $now, $cars));

        return ['min' => $min, 'max' => $max];
    }

    /**
     * @param  array<int, array<string, mixed>>  $variants
     * @return array{min: int, max: int}|null
     */
    public function priceRangeOf(array $variants): ?array
    {
        $ranges = [];
        foreach ($variants as $v) {
            if (($v['marketPrice']['value'] ?? null) !== null) {
                $ranges[] = $v['marketPrice']['value'];
            }
        }
        if ($ranges === []) {
            return null;
        }

        return [
            'min' => min(array_column($ranges, 'min')),
            'max' => max(array_column($ranges, 'max')),
        ];
    }

    /**
     * @param  array<string, mixed>  $car
     * @return array{min: int, max: int}|null
     */
    public function carPriceRange(array $car, string $transmission = 'all'): ?array
    {
        $variants = $transmission === 'all'
            ? $car['variants']
            : array_filter($car['variants'], static fn ($v) => $v['transmission'] === $transmission);

        return $this->priceRangeOf($variants);
    }

    /**
     * @param  array<string, mixed>  $car
     * @return array<int, string>
     */
    public function carTransmissions(array $car): array
    {
        return array_values(array_unique(array_column($car['variants'], 'transmission')));
    }

    /** @param array<string, mixed> $car */
    public function carPriceStatus(array $car): string
    {
        $statuses = array_map(static fn ($v) => $v['marketPrice']['status'], $car['variants']);
        if (in_array('demo', $statuses, true)) {
            return 'demo';
        }
        if (in_array('estimated', $statuses, true)) {
            return 'estimated';
        }
        if (count(array_filter($statuses, static fn ($s) => $s === 'unavailable')) === count($statuses)) {
            return 'unavailable';
        }

        return 'verified';
    }

    /** @param array<string, mixed> $car */
    public function topConcern(array $car): ?string
    {
        $order = ['serius' => 0, 'biaya' => 1, 'ringan' => 2];
        $problems = $car['problems'] ?? [];
        usort($problems, static fn ($a, $b) => ($order[$a['impact']] ?? 9) <=> ($order[$b['impact']] ?? 9));
        if (isset($problems[0])) {
            return $car['verdict']['mustCheck'][0] ?? $problems[0]['component'];
        }

        return $car['verdict']['mainRisks'][0] ?? null;
    }

    /** @return array<string, mixed> */
    public function emptyFilters(): array
    {
        return [
            'q' => '',
            'brand' => '',
            'body' => '',
            'year' => null,
            'priceMin' => null,
            'priceMax' => null,
            'transmission' => 'all',
            'sort' => 'relevan',
        ];
    }

    /** @return array<string, mixed> */
    public function filtersFromRequest(Request $request): array
    {
        $num = static function (string $key) use ($request): ?int {
            $raw = $request->query($key);
            if ($raw === null || $raw === '' || ! is_numeric($raw)) {
                return null;
            }
            $n = (int) $raw;

            return $n > 0 ? $n : null;
        };

        $body = (string) $request->query('bodi', '');
        $transmission = (string) $request->query('transmisi', 'all');
        $sort = (string) $request->query('urut', 'relevan');
        $minJt = $num('min');
        $maxJt = $num('maks');

        return [
            'q' => mb_substr(trim((string) $request->query('q', '')), 0, 60),
            'brand' => (string) $request->query('merek', ''),
            'body' => in_array($body, ['hatchback', 'mpv', 'suv', 'sedan'], true) ? $body : '',
            'year' => $num('tahun'),
            'priceMin' => $minJt !== null ? $minJt * Format::JT : null,
            'priceMax' => $maxJt !== null ? $maxJt * Format::JT : null,
            'transmission' => in_array($transmission, ['manual', 'automatic'], true) ? $transmission : 'all',
            'sort' => in_array($sort, ['harga-terendah', 'harga-tertinggi', 'tahun-terbaru'], true) ? $sort : 'relevan',
        ];
    }

    /**
     * @param  array<string, mixed>  $f
     * @return array<string, string|int>
     */
    public function filtersToQuery(array $f): array
    {
        $q = [];
        if (($f['q'] ?? '') !== '') {
            $q['q'] = $f['q'];
        }
        if (($f['brand'] ?? '') !== '') {
            $q['merek'] = $f['brand'];
        }
        if (($f['body'] ?? '') !== '') {
            $q['bodi'] = $f['body'];
        }
        if (($f['year'] ?? null) !== null) {
            $q['tahun'] = $f['year'];
        }
        if (($f['priceMin'] ?? null) !== null) {
            $q['min'] = (int) round($f['priceMin'] / Format::JT);
        }
        if (($f['priceMax'] ?? null) !== null) {
            $q['maks'] = (int) round($f['priceMax'] / Format::JT);
        }
        if (($f['transmission'] ?? 'all') !== 'all') {
            $q['transmisi'] = $f['transmission'];
        }
        if (($f['sort'] ?? 'relevan') !== 'relevan') {
            $q['urut'] = $f['sort'];
        }

        return $q;
    }

    /**
     * @param  array<string, mixed>  $f
     * @return array<int, array<string, mixed>>
     */
    public function filterCars(array $f): array
    {
        $now = (int) date('Y');
        $result = array_values(array_filter($this->getAllCars(), function ($car) use ($f, $now) {
            if (! $this->matchesQuery($car, $f['q'] ?? '')) {
                return false;
            }
            if (($f['brand'] ?? '') !== '' && $car['brand'] !== $f['brand']) {
                return false;
            }
            if (($f['body'] ?? '') !== '' && $car['body'] !== $f['body']) {
                return false;
            }
            if (($f['year'] ?? null) !== null && ($f['year'] < $car['yearStart'] || $f['year'] > ($car['yearEnd'] ?? $now))) {
                return false;
            }

            foreach ($car['variants'] as $v) {
                if ($this->variantMatches($v, $f)) {
                    return true;
                }
            }

            return false;
        }));

        $trans = $f['transmission'] ?? 'all';
        $priceOf = fn ($c) => $this->carPriceRange($c, $trans)['min'] ?? PHP_INT_MAX;

        switch ($f['sort'] ?? 'relevan') {
            case 'harga-terendah':
                usort($result, static fn ($a, $b) => $priceOf($a) <=> $priceOf($b));
                break;
            case 'harga-tertinggi':
                usort($result, static fn ($a, $b) => $priceOf($b) <=> $priceOf($a));
                break;
            case 'tahun-terbaru':
                usort($result, static fn ($a, $b) => (($b['yearEnd'] ?? $now) <=> ($a['yearEnd'] ?? $now)) ?: ($b['yearStart'] <=> $a['yearStart']));
                break;
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $f
     * @return array<int, array{label: string, query: array<string, string|int>, count: int}>
     */
    public function suggestRelaxations(array $f): array
    {
        $out = [];
        $push = function (string $label, array $filters) use (&$out) {
            $count = count($this->filterCars($filters));
            if ($count > 0) {
                $out[] = [
                    'label' => $label,
                    'query' => $this->filtersToQuery($filters),
                    'count' => $count,
                ];
            }
        };

        if (($f['priceMax'] ?? null) !== null) {
            $raised = $f['priceMax'] + 25 * Format::JT;
            $raisedJt = (int) round($raised / Format::JT);
            $push("Naikkan budget ke Rp{$raisedJt} juta", array_merge($f, ['priceMax' => $raised]));
        }
        if (($f['transmission'] ?? 'all') !== 'all') {
            $push('Tampilkan semua transmisi', array_merge($f, ['transmission' => 'all']));
        }
        if (($f['year'] ?? null) !== null) {
            $push('Hapus filter tahun', array_merge($f, ['year' => null]));
        }
        if (($f['brand'] ?? '') !== '') {
            $push('Tampilkan semua merek', array_merge($f, ['brand' => '']));
        }
        if (($f['body'] ?? '') !== '') {
            $push('Tampilkan semua jenis bodi', array_merge($f, ['body' => '']));
        }
        if (($f['q'] ?? '') !== '') {
            $push("Hapus kata kunci “{$f['q']}”", array_merge($f, ['q' => '']));
        }

        return array_slice($out, 0, 3);
    }

    /** @param array<string, mixed> $car */
    private function matchesQuery(array $car, string $q): bool
    {
        $q = trim(mb_strtolower($q));
        if ($q === '') {
            return true;
        }
        $variantNames = implode(' ', array_column($car['variants'], 'name'));
        $hay = mb_strtolower($car['brand'].' '.$car['model'].' '.$car['body'].' '.$variantNames);
        foreach (preg_split('/\s+/', $q) ?: [] as $token) {
            if ($token !== '' && ! str_contains($hay, $token)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $v
     * @param  array<string, mixed>  $f
     */
    private function variantMatches(array $v, array $f): bool
    {
        if (($f['transmission'] ?? 'all') !== 'all' && $v['transmission'] !== $f['transmission']) {
            return false;
        }
        $min = $f['priceMin'] ?? null;
        $max = $f['priceMax'] ?? null;
        if ($min === null && $max === null) {
            return true;
        }
        $p = $v['marketPrice']['value'] ?? null;
        if ($p === null) {
            return false;
        }
        if ($max !== null && $p['min'] > $max) {
            return false;
        }
        if ($min !== null && $p['max'] < $min) {
            return false;
        }

        return true;
    }
}
