<?php

namespace App\Http\Controllers;

use App\Models\InspectionReview;
use App\Services\CatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InspectorReviewController extends Controller
{
    public function index(Request $request, CatalogService $catalog): View
    {
        $statusFilter = (string) $request->query('status', 'all');
        $query = InspectionReview::query()->with(['buyer', 'inspector'])->latest();
        if (in_array($statusFilter, ['pending', 'reviewed'], true)) {
            $query->where('status', $statusFilter);
        }

        $carNames = [];
        foreach ($catalog->getAllCars() as $c) {
            $carNames[$c['slug']] = $catalog->carName($c);
        }

        return view('inspector.reviews', [
            'reviews' => $query->get(),
            'statusFilter' => $statusFilter,
            'carNames' => $carNames,
        ]);
    }

    public function update(Request $request, InspectionReview $review): RedirectResponse
    {
        $validated = $request->validate([
            'inspector_notes' => ['required', 'string', 'max:1500'],
        ], [
            'inspector_notes.required' => 'Catatan teknis inspektor wajib diisi.',
        ]);

        $review->update([
            'inspector_id' => $request->user()->id,
            'inspector_notes' => $validated['inspector_notes'],
            'status' => 'reviewed',
            'reviewed_at' => now(),
        ]);

        return back()->with('status', "Tinjauan untuk \"{$review->unit_name}\" telah dikirim ke pembeli.");
    }
}
