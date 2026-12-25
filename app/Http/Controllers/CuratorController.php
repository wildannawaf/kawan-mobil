<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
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
}
