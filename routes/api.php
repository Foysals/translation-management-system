<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\TranslationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| All routes are prefixed with /api by the framework (see bootstrap/app.php).
*/

Route::prefix('auth')->group(function (): void {
    Route::post('register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('login',    [AuthController::class, 'login'])->name('auth.login');
});

Route::middleware('auth:sanctum')->group(function (): void {

    // Auth
    Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

    // Locales
    Route::get('locales',  [LocaleController::class, 'index'])->name('locales.index');
    Route::post('locales', [LocaleController::class, 'store'])->name('locales.store');

    // Tags
    Route::get('tags',  [TagController::class, 'index'])->name('tags.index');
    Route::post('tags', [TagController::class, 'store'])->name('tags.store');

    // Translations 
    Route::apiResource('translations', TranslationController::class);

    // JSON export
    Route::get('export', [ExportController::class, 'export'])->name('export');
});
