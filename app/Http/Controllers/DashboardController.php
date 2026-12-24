<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\InspectionReview;
use App\Models\User;
use App\Services\CatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, CatalogService $catalog): View
    {
        $user = $request->user();
        $cars = $catalog->getAllCars();

        $myReviews = InspectionReview::query()
            ->with('inspector')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $stats = [];
        if ($user->hasRole(UserRole::Admin)) {
            $stats = [
                'users' => User::count(),
                'pendingReviews' => InspectionReview::where('status', 'pending')->count(),
                'cars' => count($cars),
            ];
        } elseif ($user->hasRole(UserRole::Inspector)) {
            $stats = [
                'pendingReviews' => InspectionReview::where('status', 'pending')->count(),
                'reviewedByMe' => InspectionReview::where('inspector_id', $user->id)->where('status', 'reviewed')->count(),
            ];
        } elseif ($user->hasRole(UserRole::Curator)) {
            $stats = [
                'cars' => count($cars),
                'glossary' => count($catalog->getGlossary()),
            ];
        }

        return view('dashboard', [
            'user' => $user,
            'cars' => $cars,
            'myReviews' => $myReviews,
            'stats' => $stats,
        ]);
    }

    public function storeReviewRequest(Request $request, CatalogService $catalog): RedirectResponse
    {
        Gate::authorize('request-inspection');

        $slugs = array_column($catalog->getAllCars(), 'slug');
        $validated = $request->validate([
            'car_slug' => ['required', 'string', 'in:'.implode(',', $slugs)],
            'unit_name' => ['required', 'string', 'max:120'],
            'buyer_notes' => ['required', 'string', 'max:1000'],
        ], [
            'car_slug.required' => 'Pilih model mobil.',
            'car_slug.in' => 'Model mobil tidak valid.',
            'unit_name.required' => 'Nama/lokasi unit wajib diisi.',
            'buyer_notes.required' => 'Tuliskan temuan atau pertanyaan Anda untuk inspektor.',
        ]);

        InspectionReview::create([
            'user_id' => $request->user()->id,
            'car_slug' => $validated['car_slug'],
            'unit_name' => $validated['unit_name'],
            'buyer_notes' => $validated['buyer_notes'],
            'status' => 'pending',
        ]);

        return redirect()->route('dashboard')->with('status', 'Permintaan tinjauan checklist berhasil dikirim ke Inspektor.');
    }
}
