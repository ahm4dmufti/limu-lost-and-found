<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ClaimController;
use App\Http\Controllers\Api\Officer;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\VerifyEmailController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (prefix /api, Sanctum bearer tokens)
|--------------------------------------------------------------------------
*/

// Guests
Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('api.register');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login')->name('api.login');

// Email verification from the registration mail. No login needed: the signed URL is the proof.
Route::get('email/verify/{id}/{hash}', VerifyEmailController::class)
    ->middleware(['signed', 'throttle:6,1'])
    ->name('api.verification.verify');

// Any verified, logged-in user
Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('me', [AuthController::class, 'me'])->name('api.me');
    Route::get('categories', [CategoryController::class, 'index'])->name('api.categories.index');
    Route::get('reports/{report}', [ReportController::class, 'show'])->name('api.reports.show');

    // Members (policies reject officers)
    Route::get('reports', [ReportController::class, 'index'])->name('api.reports.index');
    Route::post('reports', [ReportController::class, 'store'])->name('api.reports.store');
    Route::put('reports/{report}', [ReportController::class, 'update'])->name('api.reports.update');
    Route::patch('reports/{report}/close', [ReportController::class, 'close'])->name('api.reports.close');
    Route::get('my-reports', [ReportController::class, 'mine'])->name('api.reports.mine');
    Route::post('reports/{report}/claims', [ClaimController::class, 'store'])->name('api.claims.store');
    Route::get('my-claims', [ClaimController::class, 'mine'])->name('api.claims.mine');

    // Officers only
    Route::middleware('officer')->prefix('officer')->name('api.officer.')->group(function () {
        Route::get('dashboard', Officer\DashboardController::class)->name('dashboard');
        Route::patch('reports/{report}/custody', [Officer\ReportController::class, 'custody'])->name('reports.custody');
        Route::patch('reports/{report}/cancel', [Officer\ReportController::class, 'cancel'])->name('reports.cancel');
        Route::get('claims', [Officer\ClaimController::class, 'index'])->name('claims.index');
        Route::get('claims/{claim}', [Officer\ClaimController::class, 'show'])->name('claims.show');
        Route::patch('claims/{claim}/approve', [Officer\ClaimController::class, 'approve'])->name('claims.approve');
        Route::patch('claims/{claim}/reject', [Officer\ClaimController::class, 'reject'])->name('claims.reject');
        Route::patch('claims/{claim}/return', [Officer\ClaimController::class, 'return'])->name('claims.return');
    });
});
