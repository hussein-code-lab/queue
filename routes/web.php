<?php

declare(strict_types=1);

use App\Http\Controllers\CounterWorkspaceController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\TicketTrackerController;
use App\Http\Controllers\TvDisplayController;
use Illuminate\Support\Facades\Route;

Route::get('/', static function () {
    return view('welcome');
})->name('home');

Route::get('/login', static function () {
    return response('Login Required', 200);
})->name('login');

Route::prefix('kiosk/{branch:slug}')->name('kiosk.')->group(static function (): void {
    Route::get('/', [KioskController::class, 'show'])->name('show');
    Route::post('/tickets', [KioskController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('store');
});

Route::get('/t/{ticket:uuid}', [TicketTrackerController::class, 'show'])
    ->name('tickets.track');

Route::prefix('tv/{branch:slug}')->name('tv.')->group(static function (): void {
    Route::get('/', [TvDisplayController::class, 'show'])->name('show');
    Route::get('/state', [TvDisplayController::class, 'state'])->name('state');
});

Route::middleware('auth')->prefix('counters/{counter}')->name('counters.')->group(static function (): void {
    Route::get('/', [CounterWorkspaceController::class, 'show'])->name('show');
    Route::post('/call-next', [CounterWorkspaceController::class, 'callNext'])->name('call_next');
    Route::patch('/tickets/{ticket:uuid}/status', [CounterWorkspaceController::class, 'updateStatus'])
        ->withoutScopedBindings()
        ->name('tickets.update_status');
});
