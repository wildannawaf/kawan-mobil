<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use App\Services\ChecklistService;
use App\Support\Format;
use Illuminate\View\View;

class PageController extends Controller
{
    public function tersimpan(CatalogService $catalog, ChecklistService $checklist): View
    {
        $cars = $catalog->getAllCars();
        $meta = [];
        $slugs = array_merge([ChecklistService::GENERAL_SLUG], array_column($cars, 'slug'));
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

        return view('tersimpan', [
            'cars' => $cars,
            'checklistMeta' => $meta,
        ]);
    }

    public function metodologi(): View
    {
        return view('metodologi', [
            'impacts' => ['ringan', 'biaya', 'serius'],
            'impactLabels' => Format::IMPACT_LABEL,
            'impactDescriptions' => Format::IMPACT_DESCRIPTION,
        ]);
    }
}
