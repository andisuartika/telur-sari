<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Finance\ExpenseController;
use App\Http\Controllers\Finance\ReportController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Master\CustomerController;
use App\Http\Controllers\Master\ProductController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\Master\UnitController;
use App\Http\Controllers\Purchases\OpeningBalanceController;
use App\Http\Controllers\Purchases\PurchaseController;
use App\Http\Controllers\Sales\PaymentController;
use App\Http\Controllers\Sales\ReceiptController;
use App\Http\Controllers\Sales\ReceivableController;
use App\Http\Controllers\Sales\SaleController;
use App\Http\Controllers\Settings\RoleController;
use App\Http\Controllers\Settings\UserController;
use App\Http\Controllers\Stock\AdjustmentController;
use App\Http\Controllers\Stock\StockController;
use App\Http\Controllers\Stock\TrayController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store')->middleware('throttle:5,1');
});

// Halaman depan untuk umum. Aplikasi (dashboard dan semua menu) ada di bawah /admin.
Route::get('/', LandingController::class)->name('home');

Route::post('/logout', [LoginController::class, 'destroy'])->name('logout')->middleware('auth');

Route::middleware('auth')->prefix('admin')->group(function () {
    // Dashboard memeriksa izinnya sendiri: tanpa izin, pengguna dialihkan ke menu pertama yang boleh dibuka.
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::prefix('master')->name('master.')->group(function () {
        Route::post('units/quick', [UnitController::class, 'quick'])->name('units.quick')->middleware('can:master.manage');

        Route::get('customers/{id}', [CustomerController::class, 'show'])->name('customers.show')->whereNumber('id')->middleware('can:master.view');
        Route::get('suppliers/{id}', [SupplierController::class, 'show'])->name('suppliers.show')->whereNumber('id')->middleware('can:master.view');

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

    Route::prefix('pembelian')->name('purchases.')->group(function () {
        Route::get('/', [PurchaseController::class, 'index'])->name('index')->middleware('can:purchases.view');
        Route::get('baru', [PurchaseController::class, 'create'])->name('create')->middleware('can:purchases.create');
        Route::post('/', [PurchaseController::class, 'store'])->name('store')->middleware('can:purchases.create');
        Route::get('{id}', [PurchaseController::class, 'show'])->name('show')->whereNumber('id')->middleware('can:purchases.view');
        Route::get('{id}/ubah', [PurchaseController::class, 'edit'])->name('edit')->whereNumber('id')->middleware('can:purchases.edit');
        Route::post('{id}/ubah', [PurchaseController::class, 'update'])->name('update')->whereNumber('id')->middleware('can:purchases.edit');
        Route::get('{id}/bayar', [PurchaseController::class, 'payForm'])->name('pay.form')->whereNumber('id')->middleware('can:purchases.pay');
        Route::post('{id}/bayar', [PurchaseController::class, 'pay'])->name('pay')->whereNumber('id')->middleware('can:purchases.pay');
        Route::post('{id}/bayar/{paymentId}/batal', [PurchaseController::class, 'voidPayment'])->name('pay.void')->whereNumber(['id', 'paymentId'])->middleware('can:purchases.pay');
        Route::post('{id}/batal', [PurchaseController::class, 'void'])->name('void')->whereNumber('id')->middleware('can:purchases.void');
    });

    Route::prefix('penjualan')->name('sales.')->group(function () {
        Route::get('/', [SaleController::class, 'index'])->name('index')->middleware('can:sales.view');
        Route::get('baru', [SaleController::class, 'create'])->name('create')->middleware('can:sales.create');
        Route::post('/', [SaleController::class, 'store'])->name('store')->middleware('can:sales.create');
        Route::get('{id}', [SaleController::class, 'show'])->name('show')->whereNumber('id')->middleware('can:sales.view');
        Route::get('{id}/ubah', [SaleController::class, 'edit'])->name('edit')->whereNumber('id')->middleware('can:sales.edit');
        Route::post('{id}/ubah', [SaleController::class, 'update'])->name('update')->whereNumber('id')->middleware('can:sales.edit');
        Route::get('{id}/invoice', [SaleController::class, 'invoice'])->name('invoice')->whereNumber('id')->middleware('can:sales.view');
        Route::get('{id}/struk', [ReceiptController::class, 'sale'])->name('receipt')->whereNumber('id')->middleware('can:sales.view');
        Route::post('{id}/batal', [SaleController::class, 'void'])->name('void')->whereNumber('id')->middleware('can:sales.void');
    });

    Route::prefix('pembayaran')->name('payments.')->group(function () {
        Route::get('/', [PaymentController::class, 'index'])->name('index')->middleware('can:payments.view');
        Route::get('baru', [PaymentController::class, 'create'])->name('create')->middleware('can:payments.create');
        Route::post('/', [PaymentController::class, 'store'])->name('store')->middleware('can:payments.create');
        Route::get('tagihan/{customerId}', [PaymentController::class, 'invoices'])->name('invoices')->whereNumber('customerId')->middleware('can:payments.create');
        Route::get('{id}/struk', [ReceiptController::class, 'payment'])->name('receipt')->whereNumber('id')->middleware('can:payments.view');
        Route::post('{id}/batal', [PaymentController::class, 'void'])->name('void')->whereNumber('id')->middleware('can:payments.void');
    });

    Route::prefix('tagihan')->name('receivables.')->group(function () {
        Route::get('/', [ReceivableController::class, 'index'])->name('index')->middleware('can:payments.view');
        Route::post('{customerId}/ingatkan', [ReceivableController::class, 'remind'])->name('remind')->whereNumber('customerId')->middleware('can:payments.remind');
    });

    Route::prefix('stok')->name('stock.')->group(function () {
        Route::get('/', [StockController::class, 'index'])->name('index')->middleware('can:stock.view');
        Route::get('kartu', [StockController::class, 'card'])->name('card')->middleware('can:stock.view');
        Route::get('penyesuaian', [AdjustmentController::class, 'index'])->name('adjustments.index')->middleware('can:stock.view');
        Route::get('penyesuaian/baru', [AdjustmentController::class, 'create'])->name('adjustments.create')->middleware('can:stock.adjust');
        Route::post('penyesuaian', [AdjustmentController::class, 'store'])->name('adjustments.store')->middleware('can:stock.adjust');
    });

    Route::prefix('krat')->name('trays.')->group(function () {
        Route::get('/', [TrayController::class, 'index'])->name('index')->middleware('can:stock.view');
        Route::get('baru', [TrayController::class, 'create'])->name('create')->middleware('can:stock.trays');
        Route::post('/', [TrayController::class, 'store'])->name('store')->middleware('can:stock.trays');
    });

    Route::prefix('pengeluaran')->name('expenses.')->group(function () {
        Route::get('/', [ExpenseController::class, 'index'])->name('index')->middleware('can:expenses.view');
        Route::get('baru', [ExpenseController::class, 'create'])->name('create')->middleware('can:expenses.manage');
        Route::post('/', [ExpenseController::class, 'store'])->name('store')->middleware('can:expenses.manage');
        Route::get('{id}/ubah', [ExpenseController::class, 'edit'])->name('edit')->whereNumber('id')->middleware('can:expenses.manage');
        Route::post('{id}/ubah', [ExpenseController::class, 'update'])->name('update')->whereNumber('id')->middleware('can:expenses.manage');
        Route::post('{id}/batal', [ExpenseController::class, 'void'])->name('void')->whereNumber('id')->middleware('can:expenses.manage');
    });

    Route::prefix('laporan')->name('reports.')->middleware('can:reports.view')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('cetak', [ReportController::class, 'print'])->name('print');
        Route::get('excel', [ReportController::class, 'export'])->name('export');
    });

    Route::prefix('saldo-awal')->name('opening.')->group(function () {
        Route::get('/', [OpeningBalanceController::class, 'index'])->name('index')->middleware('can:purchases.view');
        Route::get('baru', [OpeningBalanceController::class, 'create'])->name('create')->middleware('can:purchases.create');
        Route::post('/', [OpeningBalanceController::class, 'store'])->name('store')->middleware('can:purchases.create');
    });

    Route::prefix('pengaturan')->name('settings.')->group(function () {
        Route::post('roles/quick', [RoleController::class, 'quick'])->name('roles.quick')->middleware('can:roles.manage');
        Route::delete('roles', [RoleController::class, 'bulkDestroy'])->name('roles.bulk-destroy')->middleware('can:roles.manage');
        Route::resource('roles', RoleController::class)->except('show')->parameters(['roles' => 'id'])->middleware('can:roles.manage');
        Route::post('users/bulk-status', [UserController::class, 'bulkStatus'])->name('users.bulk-status')->middleware('can:users.manage');
        Route::resource('users', UserController::class)->except(['show', 'destroy'])->parameters(['users' => 'id'])->middleware('can:users.manage');
    });
});
