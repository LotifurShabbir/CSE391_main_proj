<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\StoreController;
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
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Assets — every role; AssetPolicy decides what each user may see and do.
    Route::resource('assets', AssetController::class);

    // HQ + Store Managers. Managers are limited to staff in their own store by UserPolicy.
    Route::middleware('role:hq_admin,store_manager')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
    });

    // Store Manager: their own store profile.
    Route::get('/my-store', [StoreController::class, 'mine'])->name('stores.mine')->middleware('role:store_manager');

    // HQ only: stores and the "Department In Charge" list.
    Route::middleware('role:hq_admin')->group(function () {
        Route::resource('stores', StoreController::class)->except(['show']);
        Route::patch('/stores/{store}/toggle-active', [StoreController::class, 'toggleActive'])->name('stores.toggle-active');

        Route::resource('departments', DepartmentController::class)->only(['index', 'store', 'update']);
        Route::patch('/departments/{department}/toggle-active', [DepartmentController::class, 'toggleActive'])->name('departments.toggle-active');
    });
});
