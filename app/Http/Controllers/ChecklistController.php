<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use App\Services\ChecklistService;
use App\Support\Format;
use Illuminate\View\View;

class ChecklistController extends Controller
{
    public function index(CatalogService $catalog, ChecklistService $checklist): View
    {
        $generalDef = $checklist->getChecklist(ChecklistService::GENERAL_SLUG);
        $cars = $catalog->getAllCars();

        return view('checklist.index', [
            'generalDef' => $generalDef,
            'generalSlug' => ChecklistService::GENERAL_SLUG,
            'cars' => $cars,
            'checklistMeta' => $this->buildMeta($catalog, $checklist),
        ]);
    }

    public function show(string $slug, CatalogService $catalog, ChecklistService $checklist): View
    {
        $def = $checklist->getChecklist($slug);
        abort_if($def === null, 404);

        return view('checklist.show', [
            'def' => $def,
            'generalSlug' => ChecklistService::GENERAL_SLUG,
            'initialSessionId' => request()->query('sesi'),
        ]);
    }

    /** @return array<string, array{title: string, total: int, itemIds: array<int, string>, criticalIds: array<int, string>}> */
    private function buildMeta(CatalogService $catalog, ChecklistService $checklist): array
    {
        $meta = [];
        $slugs = array_merge([ChecklistService::GENERAL_SLUG], array_column($catalog->getAllCars(), 'slug'));
        foreach ($slugs as $slug) {
            $def = $checklist->getChecklist($slug);
            if ($def !== null) {
                $meta[$slug] = [
                    'title' => $def['title'],
                    'total' => count($def['items']),
                    'itemIds' => array_column($def['items'], 'id'),
                ];
            }
        }

        return $meta;
    }
}
