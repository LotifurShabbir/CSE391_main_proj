<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

/*
|--------------------------------------------------------------------------
| Guest routes (only for visitors who are NOT logged in)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:6,1'); // max 6 tries per minute

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:6,1');
});

/*
|--------------------------------------------------------------------------
| Authenticated routes
|--------------------------------------------------------------------------
| prevent-back-history: signed-in pages are never cached, so Back after
| logging out reloads from the server and ends up on /login.
*/
Route::middleware(['auth', 'prevent-back-history'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // CSV exports, audit trail and bulk imports — HQ (all stores) and managers (own store).
    // Declared before the assets resource so "assets/export" is not read as an {asset}.
    Route::middleware('role:hq_admin,store_manager')->group(function () {
        Route::get('/assets/export', [AssetController::class, 'export'])->name('assets.export');
        Route::get('/loans/export', [LoanController::class, 'export'])->name('loans.export');
        Route::get('/transfers/export', [TransferController::class, 'export'])->name('transfers.export');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/audit-logs/export', [AuditLogController::class, 'export'])->name('audit-logs.export');

        Route::get('/imports', [ImportController::class, 'index'])->name('imports.index');
        Route::get('/imports/templates/{type}', [ImportController::class, 'template'])
            ->whereIn('type', ['assets', 'users'])
            ->name('imports.template');
        Route::post('/imports/assets', [ImportController::class, 'assets'])->name('imports.assets');
        Route::post('/imports/users', [ImportController::class, 'users'])->name('imports.users');
    });

    // Assets — every role; AssetPolicy decides what each user may see and do.
    Route::resource('assets', AssetController::class);

    // Loans — every role sees the list (scoped in LoanController); only HQ and managers lend or take back.
    Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
    Route::middleware('role:hq_admin,store_manager')->group(function () {
        Route::post('/loans', [LoanController::class, 'store'])->name('loans.store');
        Route::post('/loans/{loan}/return', [LoanController::class, 'return'])->name('loans.return');
    });

    // Transfers between stores (2 steps: initiate → receiving store accepts / rejects).
    Route::middleware('role:hq_admin,store_manager')->group(function () {
        Route::get('/transfers', [TransferController::class, 'index'])->name('transfers.index');
        Route::post('/transfers', [TransferController::class, 'store'])->name('transfers.store');
        Route::post('/transfers/{transfer}/accept', [TransferController::class, 'accept'])->name('transfers.accept');
        Route::post('/transfers/{transfer}/reject', [TransferController::class, 'reject'])->name('transfers.reject');
    });

    // HQ + Store Managers. Managers are limited to staff in their own store by UserPolicy.
    Route::middleware('role:hq_admin,store_manager')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
    });

    // Store Manager: their own store profile.
    Route::get('/my-store', [StoreController::class, 'mine'])->name('stores.mine')->middleware('role:store_manager');

    // HQ only: stores and the "Department In Charge" list.
    Route::middleware('role:hq_admin')->group(function () {
        // Retire an asset for good (kept in the records with a reason).
        Route::post('/assets/{asset}/decommission', [AssetController::class, 'decommission'])->name('assets.decommission');

        Route::resource('stores', StoreController::class)->except(['show']);
        Route::patch('/stores/{store}/toggle-active', [StoreController::class, 'toggleActive'])->name('stores.toggle-active');

        Route::resource('departments', DepartmentController::class)->only(['index', 'store', 'update']);
        Route::patch('/departments/{department}/toggle-active', [DepartmentController::class, 'toggleActive'])->name('departments.toggle-active');
    });
});
