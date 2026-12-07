<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Master\CustomerController;
use App\Http\Controllers\Master\ProductController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\Master\UnitController;
use App\Http\Controllers\Settings\RoleController;
use App\Http\Controllers\Settings\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store')->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Dashboard memeriksa izinnya sendiri: tanpa izin, pengguna dialihkan ke menu pertama yang boleh dibuka.
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::prefix('master')->name('master.')->group(function () {
        Route::post('units/quick', [UnitController::class, 'quick'])->name('units.quick')->middleware('can:master.manage');

        foreach ([
            'products' => ProductController::class,
            'units' => UnitController::class,
            'suppliers' => SupplierController::class,
            'customers' => CustomerController::class,
        ] as $path => $controller) {
            Route::delete($path, [$controller, 'bulkDestroy'])->name("$path.bulk-destroy")->middleware('can:master.manage');
            Route::resource($path, $controller)->only('index')->parameters([$path => 'id'])->middleware('can:master.view');
            Route::resource($path, $controller)->except(['index', 'show'])->parameters([$path => 'id'])->middleware('can:master.manage');
        }
    });

    Route::prefix('pengaturan')->name('settings.')->group(function () {
        Route::post('roles/quick', [RoleController::class, 'quick'])->name('roles.quick')->middleware('can:roles.manage');
        Route::delete('roles', [RoleController::class, 'bulkDestroy'])->name('roles.bulk-destroy')->middleware('can:roles.manage');
        Route::resource('roles', RoleController::class)->except('show')->parameters(['roles' => 'id'])->middleware('can:roles.manage');
        Route::post('users/bulk-status', [UserController::class, 'bulkStatus'])->name('users.bulk-status')->middleware('can:users.manage');
        Route::resource('users', UserController::class)->except(['show', 'destroy'])->parameters(['users' => 'id'])->middleware('can:users.manage');
    });
});
