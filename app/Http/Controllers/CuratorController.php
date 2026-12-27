<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CuratorController extends Controller
{
    public function catalog(CatalogService $catalog): View
    {
        $cars = $catalog->getAllCars();
        $audit = [];

        foreach ($cars as $car) {
            $counts = ['verified' => 0, 'estimated' => 0, 'demo' => 0, 'unavailable' => 0];
            $tally = static function (?array $sourced) use (&$counts): void {
                $st = $sourced['status'] ?? null;
                if ($st !== null && isset($counts[$st])) {
                    $counts[$st]++;
                }
            };

            $tally($car['seats'] ?? null);
            foreach ($car['variants'] ?? [] as $v) {
                $tally($v['engineCc'] ?? null);
                $tally($v['powerPs'] ?? null);
                $tally($v['fuelEconomy'] ?? null);
                $tally($v['marketPrice'] ?? null);
            }
            $tally($car['ownership']['annualTax'] ?? null);
            $tally($car['ownership']['serviceCostPerYear'] ?? null);
            foreach ($car['ownership']['parts'] ?? [] as $part) {
                $tally($part['cost'] ?? null);
            }
            foreach ($car['problems'] ?? [] as $prob) {
                $tally($prob['repairCost'] ?? null);
            }

            $audit[] = [
                'car' => $car,
                'name' => $catalog->carName($car),
                'counts' => $counts,
                'problemsCount' => count($car['problems'] ?? []),
                'checklistFocusCount' => count($car['checklistFocus'] ?? []),
                'sourcesCount' => count($car['sources'] ?? []),
            ];
        }

        return view('curator.catalog', [
            'audit' => $audit,
            'glossary' => $catalog->getGlossary(),
        ]);
    }

    public function storeGlossary(Request $request, CatalogService $catalog): RedirectResponse
    {
        $validated = $request->validate([
            'term' => ['required', 'string', 'max:60'],
            'definition' => ['required', 'string', 'max:500'],
        ], [
            'term.required' => 'Istilah wajib diisi.',
            'definition.required' => 'Definisi wajib diisi.',
        ]);

        $key = Str::slug($validated['term']);
        if ($key === '') {
            return back()->withErrors(['term' => 'Istilah tidak valid.']);
        }

        $glossary = $catalog->getGlossary();
        $glossary[$key] = [
            'term' => trim($validated['term']),
            'definition' => trim($validated['definition']),
        ];

        file_put_contents(
            resource_path('data/glossary.json'),
            json_encode($glossary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n"
        );

        return back()->with('status', "Istilah \"{$validated['term']}\" disimpan ke kamus.");
    }

    public function createCar(): View
    {
        return view('curator.create-car');
    }

    public function storeCar(Request $request, CatalogService $catalog): RedirectResponse
    {
        $v = $request->validate([
            'brand' => ['required', 'string', 'max:40'],
            'model' => ['required', 'string', 'max:60'],
            'generation' => ['nullable', 'string', 'max:60'],
            'year_start' => ['required', 'integer', 'min:1980', 'max:2035'],
            'year_end' => ['nullable', 'integer', 'min:1980', 'max:2035', 'gte:year_start'],
            'body' => ['required', 'in:hatchback,mpv,suv,sedan'],
            'seats' => ['required', 'integer', 'min:2', 'max:12'],
            'summary' => ['required', 'string', 'max:500'],
            'variant_name' => ['required', 'string', 'max:60'],
            'variant_transmission' => ['required', 'in:manual,automatic'],
            'variant_transmission_label' => ['required', 'string', 'max:40'],
            'variant_fuel' => ['required', 'in:bensin,diesel,hybrid'],
            'engine_cc' => ['required', 'integer', 'min:600', 'max:6000'],
            'power_ps' => ['required', 'integer', 'min:30', 'max:600'],
            'fuel_min' => ['nullable', 'numeric', 'min:3', 'max:40'],
            'fuel_max' => ['nullable', 'numeric', 'min:3', 'max:40', 'gte:fuel_min'],
            'price_min_jt' => ['required', 'numeric', 'min:20', 'max:3000'],
            'price_max_jt' => ['required', 'numeric', 'min:20', 'max:3000', 'gte:price_min_jt'],
            'tax_min_jt' => ['nullable', 'numeric', 'min:0.5', 'max:50'],
            'tax_max_jt' => ['nullable', 'numeric', 'min:0.5', 'max:50', 'gte:tax_min_jt'],
            'service_min_jt' => ['nullable', 'numeric', 'min:0.5', 'max:50'],
            'service_max_jt' => ['nullable', 'numeric', 'min:0.5', 'max:50', 'gte:service_min_jt'],
            'pros_lines' => ['required', 'string', 'max:1000'],
            'cons_lines' => ['required', 'string', 'max:1000'],
            'suitable_for' => ['required', 'string', 'max:500'],
            'not_suitable_for' => ['required', 'string', 'max:500'],
            'main_risks' => ['required', 'string', 'max:500'],
            'must_check' => ['required', 'string', 'max:500'],
            'good_for' => ['nullable', 'array'],
            'good_for.*' => ['in:irit,kabin-luas,perawatan-murah,perjalanan-jauh,kota'],
            'source_title' => ['required', 'string', 'max:160'],
            'source_publisher' => ['required', 'string', 'max:100'],
        ], [
            'brand.required' => 'Merek wajib diisi.',
            'model.required' => 'Model wajib diisi.',
            'year_end.gte' => 'Tahun selesai tidak boleh lebih kecil dari tahun mulai.',
            'price_max_jt.gte' => 'Harga maksimal harus lebih besar atau sama dengan harga minimal.',
        ]);

        $cars = $catalog->getAllCars();
        $baseSlug = Str::slug("{$v['brand']}-{$v['model']}-{$v['year_start']}");
        $slug = $baseSlug;
        $i = 2;
        $existingSlugs = array_column($cars, 'slug');
        while (in_array($slug, $existingSlugs, true)) {
            $slug = "{$baseSlug}-{$i}";
            $i++;
        }

        $srcId = Str::slug($v['source_publisher']) ?: 'kurator';
        $today = now()->toDateString();

        $parsePoints = static function (string $raw): array {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: [])));

            return array_map(static function (string $line): array {
                if (str_contains($line, ':')) {
                    [$t, $d] = explode(':', $line, 2);

                    return ['title' => trim($t), 'detail' => trim($d)];
                }

                return ['title' => $line, 'detail' => $line];
            }, $lines);
        };

        $parseList = static fn (string $raw): array => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: [])));

        $fuelEconomy = ($v['fuel_min'] ?? null) !== null && ($v['fuel_max'] ?? null) !== null
            ? ['value' => ['min' => (float) $v['fuel_min'], 'max' => (float) $v['fuel_max']], 'status' => 'estimated', 'sourceIds' => [$srcId]]
            : ['value' => null, 'status' => 'unavailable', 'note' => 'Belum ada data konsumsi BBM terkurasi.'];

        $annualTax = ($v['tax_min_jt'] ?? null) !== null && ($v['tax_max_jt'] ?? null) !== null
            ? ['value' => ['min' => (int) round((float) $v['tax_min_jt'] * Format::JT), 'max' => (int) round((float) $v['tax_max_jt'] * Format::JT)], 'status' => 'estimated', 'sourceIds' => [$srcId]]
            : ['value' => null, 'status' => 'unavailable', 'note' => 'Belum ada data pajak tahunan.'];

        $serviceCost = ($v['service_min_jt'] ?? null) !== null && ($v['service_max_jt'] ?? null) !== null
            ? ['value' => ['min' => (int) round((float) $v['service_min_jt'] * Format::JT), 'max' => (int) round((float) $v['service_max_jt'] * Format::JT)], 'status' => 'estimated', 'sourceIds' => [$srcId]]
            : ['value' => null, 'status' => 'unavailable', 'note' => 'Belum ada data servis berkala.'];

        $pros = $parsePoints($v['pros_lines']);
        $cons = $parsePoints($v['cons_lines']);

        $newCar = [
            'slug' => $slug,
            'brand' => trim($v['brand']),
            'model' => trim($v['model']),
            'generation' => ($v['generation'] ?? '') !== '' ? trim((string) $v['generation']) : null,
            'yearStart' => (int) $v['year_start'],
            'yearEnd' => ($v['year_end'] ?? null) !== null ? (int) $v['year_end'] : null,
            'body' => $v['body'],
            'seats' => ['value' => (int) $v['seats'], 'status' => 'verified', 'sourceIds' => [$srcId]],
            'summary' => trim($v['summary']),
            'variants' => [[
                'id' => Str::slug($v['variant_name']) ?: 'standar',
                'name' => trim($v['variant_name']),
                'transmission' => $v['variant_transmission'],
                'transmissionLabel' => trim($v['variant_transmission_label']),
                'engineCc' => ['value' => (int) $v['engine_cc'], 'status' => 'verified', 'sourceIds' => [$srcId]],
                'fuel' => $v['variant_fuel'],
                'powerPs' => ['value' => (int) $v['power_ps'], 'status' => 'verified', 'sourceIds' => [$srcId]],
                'fuelEconomy' => $fuelEconomy,
                'marketPrice' => [
                    'value' => [
                        'min' => (int) round((float) $v['price_min_jt'] * Format::JT),
                        'max' => (int) round((float) $v['price_max_jt'] * Format::JT),
                    ],
                    'status' => 'estimated',
                    'sourceIds' => [$srcId],
                ],
            ]],
            'pros' => $pros,
            'cons' => $cons,
            'problems' => [],
            'ownership' => [
                'annualTax' => $annualTax,
                'serviceCostPerYear' => $serviceCost,
                'parts' => [],
            ],
            'verdict' => [
                'suitableFor' => $parseList($v['suitable_for']),
                'notSuitableFor' => $parseList($v['not_suitable_for']),
                'strengths' => array_map(static fn ($p) => $p['title'], array_slice($pros, 0, 3)),
                'mainRisks' => $parseList($v['main_risks']),
                'mustCheck' => $parseList($v['must_check']),
            ],
            'goodFor' => array_values($v['good_for'] ?? []),
            'checklistFocus' => [],
            'sources' => [[
                'id' => $srcId,
                'title' => trim($v['source_title']),
                'publisher' => trim($v['source_publisher']),
                'accessed' => $today,
            ]],
        ];

        $cars[] = $newCar;
        file_put_contents(
            resource_path('data/cars.json'),
            json_encode($cars, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n"
        );

        return redirect()
            ->route('curator.catalog')
            ->with('status', "Model \"{$newCar['brand']} {$newCar['model']}\" berhasil ditambahkan ke katalog.");
    }
}
