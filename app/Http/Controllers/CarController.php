<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarController extends Controller
{
    public function index(Request $request, CatalogService $catalog): View
    {
        $filters = $catalog->filtersFromRequest($request);
        $priceInvalid = $filters['priceMin'] !== null && $filters['priceMax'] !== null && $filters['priceMin'] > $filters['priceMax'];
        $effective = $priceInvalid ? array_merge($filters, ['priceMin' => null]) : $filters;
        $results = $catalog->filterCars($effective);
        $suggestions = $results === [] ? $catalog->suggestRelaxations($effective) : [];

        $activeCount = count(array_filter([
            $filters['brand'] !== '' ? 1 : null,
            $filters['body'] !== '' ? 1 : null,
            $filters['year'],
            $filters['priceMin'],
            $filters['priceMax'],
            $filters['transmission'] !== 'all' ? 1 : null,
        ], static fn ($v) => $v !== null));
        $anyActive = $activeCount > 0 || $filters['q'] !== '';

        $bounds = $catalog->getYearBounds();
        $yearOptions = range($bounds['max'], $bounds['min']);

        return view('mobil.index', [
            'filters' => $filters,
            'effective' => $effective,
            'priceInvalid' => $priceInvalid,
            'results' => $results,
            'suggestions' => $suggestions,
            'activeCount' => $activeCount,
            'anyActive' => $anyActive,
            'brands' => $catalog->getBrands(),
            'bodies' => $catalog->getBodies(),
            'yearOptions' => $yearOptions,
            'priceSteps' => [90, 110, 130, 150, 175, 200, 250, 300, 350],
            'totalCount' => count($catalog->getAllCars()),
        ]);
    }

    public function show(string $slug, CatalogService $catalog): View
    {
        $car = $catalog->getCar($slug);
        abort_if($car === null, 404);

        $summary = (string) ($car['summary'] ?? '');
        $hasCvt = false;
        foreach ($car['variants'] as $v) {
            if (str_contains(strtoupper($v['transmissionLabel']), 'CVT')) {
                $hasCvt = true;
            }
        }
        $hasRwd = str_contains($summary, 'RWD');
        $hasFwd = str_contains($summary, 'FWD');
        $hasLadder = str_contains(strtolower($summary), 'ladder frame');
        $hasMount = false;
        $hasRack = false;
        $hasShock = false;
        foreach ($car['problems'] ?? [] as $p) {
            $comp = strtolower($p['component']);
            if (str_contains($comp, 'mounting')) {
                $hasMount = true;
            }
            if (str_contains($comp, 'rack')) {
                $hasRack = true;
            }
            if (str_contains($comp, 'shock')) {
                $hasShock = true;
            }
        }

        $termKeys = array_filter([
            $hasCvt ? 'cvt' : null,
            $hasRwd ? 'rwd' : null,
            $hasFwd ? 'fwd' : null,
            $hasLadder ? 'ladder-frame' : null,
            $hasRack ? 'rack-steer' : null,
            $hasShock ? 'shock-absorber' : null,
            $hasMount ? 'engine-mounting' : null,
            'pkb',
        ]);
        $marginTerms = array_values(array_filter(array_map(
            static fn ($k) => $catalog->getGlossaryEntry($k),
            $termKeys
        )));

        return view('mobil.show', [
            'car' => $car,
            'name' => $catalog->carName($car),
            'marginTerms' => $marginTerms,
            'glossary' => $catalog->getGlossary(),
        ]);
    }
}
