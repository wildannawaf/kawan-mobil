<?php

use App\Http\Controllers\CarController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\TanyaController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/mobil', [CarController::class, 'index'])->name('mobil.index');
Route::get('/mobil/{slug}', [CarController::class, 'show'])->name('mobil.show');

// Route::get('/bandingkan', [CompareController::class, 'index'])->name('bandingkan');

// Route::get('/checklist', [ChecklistController::class, 'index'])->name('checklist.index');
// Route::get('/checklist/{slug}', [ChecklistController::class, 'show'])->name('checklist.show');

// Route::get('/tanya', [TanyaController::class, 'index'])->name('tanya');
// Route::get('/api/tanya', [TanyaController::class, 'status'])->name('api.tanya.status');
// Route::post('/api/tanya', [TanyaController::class, 'ask'])->name('api.tanya.ask');

Route::get('/tersimpan', [PageController::class, 'tersimpan'])->name('tersimpan');
Route::get('/metodologi', [PageController::class, 'metodologi'])->name('metodologi');
