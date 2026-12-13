<?php

use App\Http\Controllers\Api\AssetController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RemediationNoteController;
use App\Http\Controllers\Api\VulnerabilityController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'app' => 'VulnTrack API']));

Route::post('/login', [AuthController::class, 'login'])->name('api.login');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');

    Route::get('/assets', [AssetController::class, 'index'])->name('api.assets.index');
    Route::get('/assets/{asset}', [AssetController::class, 'show'])->whereNumber('asset')->name('api.assets.show');
    Route::middleware('role:admin')->group(function (): void {
        Route::post('/assets', [AssetController::class, 'store'])->name('api.assets.store');
        Route::match(['put', 'patch'], '/assets/{asset}', [AssetController::class, 'update'])->whereNumber('asset')->name('api.assets.update');
        Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])->whereNumber('asset')->name('api.assets.destroy');
    });

    Route::get('/vulnerabilities', [VulnerabilityController::class, 'index'])->name('api.vulnerabilities.index');
    Route::get('/vulnerabilities/{vulnerability}', [VulnerabilityController::class, 'show'])->whereNumber('vulnerability')->name('api.vulnerabilities.show');
    Route::middleware('role:admin,analyst')->group(function (): void {
        Route::post('/vulnerabilities', [VulnerabilityController::class, 'store'])->name('api.vulnerabilities.store');
        Route::match(['put', 'patch'], '/vulnerabilities/{vulnerability}', [VulnerabilityController::class, 'update'])->whereNumber('vulnerability')->name('api.vulnerabilities.update');
    });
    Route::delete('/vulnerabilities/{vulnerability}', [VulnerabilityController::class, 'destroy'])
        ->middleware('role:admin')
        ->whereNumber('vulnerability')
        ->name('api.vulnerabilities.destroy');

    Route::get('/vulnerabilities/{vulnerability}/remediations', [RemediationNoteController::class, 'index'])
        ->whereNumber('vulnerability')
        ->name('api.vulnerabilities.remediations.index');
    Route::post('/vulnerabilities/{vulnerability}/remediations', [RemediationNoteController::class, 'store'])
        ->whereNumber('vulnerability')
        ->name('api.vulnerabilities.remediations.store');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('api.audit-logs.index');
});
