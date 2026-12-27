<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\CuratorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InspectorReviewController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\TanyaController;
use Illuminate\Support\Facades\Route;

// Halaman publik
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/mobil', [CarController::class, 'index'])->name('mobil.index');
Route::get('/mobil/{slug}', [CarController::class, 'show'])->name('mobil.show');

Route::get('/bandingkan', [CompareController::class, 'index'])->name('bandingkan');

Route::get('/checklist', [ChecklistController::class, 'index'])->name('checklist.index');
Route::get('/checklist/{slug}', [ChecklistController::class, 'show'])->name('checklist.show');

Route::get('/tanya', [TanyaController::class, 'index'])->name('tanya');
Route::get('/api/tanya', [TanyaController::class, 'status'])->name('api.tanya.status');
Route::post('/api/tanya', [TanyaController::class, 'ask'])->name('api.tanya.ask');

Route::get('/tersimpan', [PageController::class, 'tersimpan'])->name('tersimpan');
Route::get('/metodologi', [PageController::class, 'metodologi'])->name('metodologi');

// Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login']);
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register']);
});

Route::post('/keluar', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Workspace terautentikasi (semua role)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/tinjauan', [DashboardController::class, 'storeReviewRequest'])
        ->middleware('role:admin,buyer')
        ->name('reviews.store');
});

// Role: Kurator Data (+ Admin)
Route::middleware(['auth', 'role:admin,curator'])->prefix('kurator')->name('curator.')->group(function () {
    Route::get('/katalog', [CuratorController::class, 'catalog'])->name('catalog');
    Route::get('/mobil/tambah', [CuratorController::class, 'createCar'])->name('cars.create');
    Route::post('/mobil', [CuratorController::class, 'storeCar'])->name('cars.store');
    Route::post('/glosarium', [CuratorController::class, 'storeGlossary'])->name('glossary.store');
});

// Role: Inspektor / Mekanik (+ Admin)
Route::middleware(['auth', 'role:admin,inspector'])->prefix('inspektor')->name('inspector.')->group(function () {
    Route::get('/tinjauan', [InspectorReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/tinjauan/{review}', [InspectorReviewController::class, 'update'])->name('reviews.update');
});

// Role: Admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/pengguna', [AdminUserController::class, 'index'])->name('users.index');
    Route::patch('/pengguna/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role');
});
