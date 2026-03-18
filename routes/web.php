<?php

use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\ProductRequestController as AdminProductRequestController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\LicenseController;
use App\Http\Controllers\Portal\ProductRequestController as PortalProductRequestController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Admin routes (auth + admin role)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified', 'role:admin'])->group(function () {
    Route::get('/', function () {
        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'tenants' => \App\Models\Tenant::count(),
                'customers' => \App\Models\Customer::count(),
                'productRequests' => \App\Models\ProductRequest::count(),
            ],
        ]);
    })->name('dashboard');
    Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/product-requests', [AdminProductRequestController::class, 'index'])->name('product-requests.index');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Portal de clientes (guard: customer) - login unificado en /login
Route::prefix('portal')->name('portal.')->group(function () {
    Route::redirect('login', '/login')->name('login');

    Route::middleware('auth:customer')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('licenses', [LicenseController::class, 'index'])->name('licenses.index');
        Route::post('licenses/{subscription}/increment', [LicenseController::class, 'increment'])->name('licenses.increment');
        Route::post('product-requests', [PortalProductRequestController::class, 'store'])->name('product-requests.store');
    });
});

require __DIR__.'/auth.php';
