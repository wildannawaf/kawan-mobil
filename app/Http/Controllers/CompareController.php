<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use App\Services\CompareService;
use App\Support\Format;
use Illuminate\View\View;

class CompareController extends Controller
{
    public function index(CatalogService $catalog): View
    {
        $allCars = $catalog->getAllCars();
        $liteCars = array_map(static fn ($c) => [
            'slug' => $c['slug'],
            'brand' => $c['brand'],
            'model' => $c['model'],
            'name' => $catalog->carName($c),
            'yearStart' => $c['yearStart'],
            'yearEnd' => $c['yearEnd'],
            'yearsLabel' => Format::years($c['yearStart'], $c['yearEnd']),
            'body' => $c['body'],
            'bodyLabel' => Format::BODY_LABEL[$c['body']] ?? strtoupper($c['body']),
            'seats' => $c['seats'],
            'variants' => $c['variants'],
            'ownership' => $c['ownership'],
            'verdict' => $c['verdict'],
            'goodFor' => $c['goodFor'],
        ], $allCars);

        return view('bandingkan', [
            'cars' => $liteCars,
            'priorities' => CompareService::PRIORITIES,
            'groups' => CompareService::GROUPS,
        ]);
    }
}
