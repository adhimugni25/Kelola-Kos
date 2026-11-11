<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Admin\ManagerController;
use App\Http\Controllers\Manage\FacilityController;
use App\Http\Controllers\Manage\KostController;
use App\Http\Controllers\Manage\ManageHomeController;
use App\Http\Controllers\Manage\ResidentFieldController;
use App\Http\Controllers\Manage\RoomController;
use App\Http\Controllers\PublicSite\KostController as PublicKostController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicKostController::class, 'index'])->name('home');
Route::get('/kos/{kost:slug}', [PublicKostController::class, 'show'])->name('public.kosts.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/account/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/account/password', [PasswordController::class, 'update'])->name('password.update');
});

Route::middleware(['auth', 'role:super_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('managers', ManagerController::class)->except(['show', 'destroy']);
    });

Route::middleware(['auth', 'role:manager'])
    ->prefix('manage')
    ->name('manage.')
    ->group(function () {
        Route::get('/', [ManageHomeController::class, 'index'])->name('dashboard');
        Route::post('/kosts', [KostController::class, 'store'])->name('kosts.store');

        Route::middleware('kost.owner')
            ->prefix('kosts/{kost}')
            ->name('kosts.')
            ->group(function () {
                Route::get('/', [KostController::class, 'show'])->name('show');
                Route::get('/edit', [KostController::class, 'edit'])->name('edit');
                Route::put('/', [KostController::class, 'update'])->name('update');

                Route::resource('rooms', RoomController::class)->except(['show']);

                Route::get('/facilities', [FacilityController::class, 'index'])->name('facilities.index');
                Route::post('/facilities', [FacilityController::class, 'storeShared'])->name('facilities.shared.store');
                Route::put('/facilities/{facility}', [FacilityController::class, 'updateShared'])->name('facilities.shared.update');
                Route::delete('/facilities/{facility}', [FacilityController::class, 'destroyShared'])->name('facilities.shared.destroy');
                Route::post('/services', [FacilityController::class, 'storeService'])->name('services.store');
                Route::put('/services/{service}', [FacilityController::class, 'updateService'])->name('services.update');
                Route::delete('/services/{service}', [FacilityController::class, 'destroyService'])->name('services.destroy');

                Route::resource('fields', ResidentFieldController::class)->except(['show', 'create', 'edit']);
            });
    });

Route::middleware(['auth', 'role:resident'])
    ->prefix('resident')
    ->name('resident.')
    ->group(function () {
        Route::view('/', 'resident.dashboard')->name('dashboard');
    });
