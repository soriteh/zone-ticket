<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CommissionController;
use App\Http\Controllers\AllocationController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\RemittanceController;
use App\Http\Controllers\ReturnController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'create'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'store'])->name('login.store')->middleware('guest');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout')->middleware('auth');
Route::middleware('auth')->group(function (): void {
    Route::get('/mot-de-passe', [PasswordChangeController::class, 'edit'])->name('password.change.edit');
    Route::post('/mot-de-passe', [PasswordChangeController::class, 'update'])->name('password.change.update');
});

Route::get('/', fn () => view('home'))->name('home');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/tableau-de-bord', DashboardController::class)->name('dashboard.home');
    Route::get('/fournisseurs', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('/fournisseurs', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::put('/fournisseurs/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    Route::get('/comptes', [AccountController::class, 'index'])->name('accounts.index');
    Route::post('/comptes/receveurs', [AccountController::class, 'storeReceiver'])->name('accounts.receivers.store');
    Route::post('/comptes/vendeurs', [AccountController::class, 'storeSeller'])->name('accounts.sellers.store');
    Route::patch('/comptes/{user}/status', [AccountController::class, 'toggle'])->name('accounts.toggle');
    Route::get('/commissions', [CommissionController::class, 'index'])->name('commissions.index');
    Route::post('/commissions/rules', [CommissionController::class, 'storeRule'])->name('commissions.rules.store');
    Route::post('/commissions/calculate', [CommissionController::class, 'calculate'])->name('commissions.calculate');
    Route::patch('/commissions/{statement}/close', [CommissionController::class, 'close'])->name('commissions.close');
    Route::patch('/commissions/{statement}/paid', [CommissionController::class, 'markPaid'])->name('commissions.paid');
    Route::get('/versements', [RemittanceController::class, 'index'])->name('remittances.index');
    Route::post('/versements', [RemittanceController::class, 'store'])->name('remittances.store');
    Route::patch('/versements/{remittance}/validate', [RemittanceController::class, 'validateRemittance'])->name('remittances.validate');
    Route::get('/retours', [ReturnController::class, 'index'])->name('returns.index');
    Route::post('/retours', [ReturnController::class, 'store'])->name('returns.store');
    Route::patch('/retours/{return}/validate', [ReturnController::class, 'validateReturn'])->name('returns.validate');
    Route::get('/ventes', [SalesController::class, 'index'])->name('sales.index');
    Route::post('/ventes', [SalesController::class, 'store'])->name('sales.store');
    Route::patch('/ventes/{report}/validate', [SalesController::class, 'validateSale'])->name('sales.validate');
    Route::get('/attributions', [AllocationController::class, 'index'])->name('allocations.index');
    Route::post('/attributions', [AllocationController::class, 'store'])->name('allocations.store');
    Route::patch('/attributions/{allocation}/validate', [AllocationController::class, 'validateAllocation'])->name('allocations.validate');
    Route::get('/receptions', [ReceiptController::class, 'index'])->name('receipts.index');
    Route::post('/receptions', [ReceiptController::class, 'store'])->name('receipts.store');
    Route::patch('/receptions/{receipt}/validate', [ReceiptController::class, 'validateReceipt'])->name('receipts.validate');
    Route::get('/forfaits', [PlanController::class, 'index'])->name('plans.index');
    Route::post('/forfaits', [PlanController::class, 'store'])->name('plans.store');
    Route::put('/forfaits/{plan}', [PlanController::class, 'update'])->name('plans.update');
});
