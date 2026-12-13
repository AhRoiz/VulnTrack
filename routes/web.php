<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\VulnerabilityController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/vulnerabilities', [VulnerabilityController::class, 'index'])->name('vulnerabilities.index');

    Route::middleware('role:admin,analyst')->group(function (): void {
        Route::get('/vulnerabilities/create', [VulnerabilityController::class, 'create'])->name('vulnerabilities.create');
        Route::post('/vulnerabilities', [VulnerabilityController::class, 'store'])->name('vulnerabilities.store');
    });

    Route::get('/vulnerabilities/{vulnerability}', [VulnerabilityController::class, 'show'])
        ->whereNumber('vulnerability')
        ->name('vulnerabilities.show');

    Route::post('/vulnerabilities/{vulnerability}/action', [VulnerabilityController::class, 'action'])
        ->whereNumber('vulnerability')
        ->name('vulnerabilities.action');

    Route::get('/vulnerabilities/{vulnerability}/poc', [VulnerabilityController::class, 'downloadPoc'])
        ->whereNumber('vulnerability')
        ->name('vulnerabilities.poc');

    Route::middleware('role:admin')->group(function (): void {
        Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
        Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
    });

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    Route::get('/forum', [ForumController::class, 'index'])->name('forum.index');
    Route::post('/forum/threads', [ForumController::class, 'storeThread'])->name('forum.threads.store');
    Route::post('/forum/threads/{thread}/replies', [ForumController::class, 'storeReply'])
        ->whereNumber('thread')
        ->name('forum.replies.store');
    Route::post('/forum/threads/{thread}/subscribe', [ForumController::class, 'toggleSubscribe'])
        ->whereNumber('thread')
        ->name('forum.subscribe.toggle');

    Route::get('/guide', [GuideController::class, 'index'])->name('guide');
});
