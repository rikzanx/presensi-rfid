<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\LiveTapController;
use App\Http\Controllers\PersonCardController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\PersonImportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return redirect()->route('events.index');
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Master Person & Multi-Card Management
    Route::get('/persons/import', [PersonImportController::class, 'showForm'])->name('persons.import.form');
    Route::get('/persons/import/template', [PersonImportController::class, 'downloadTemplate'])->name('persons.import.template');
    Route::post('/persons/import', [PersonImportController::class, 'import'])->name('persons.import.store');
    Route::post('/persons/sync-hikvision', [PersonImportController::class, 'syncHikvision'])->name('persons.sync-hikvision');
    Route::resource('persons', PersonController::class);
    Route::post('/persons/{person}/cards', [PersonCardController::class, 'store'])->name('persons.cards.store');
    Route::patch('/persons/{person}/cards/{card}/toggle', [PersonCardController::class, 'toggle'])->name('persons.cards.toggle');
    Route::delete('/persons/{person}/cards/{card}', [PersonCardController::class, 'destroy'])->name('persons.cards.destroy');

    // Event & Attendance Recap
    Route::get('/hikvision/doors', [EventController::class, 'doors'])->name('hikvision.doors');
    Route::resource('events', EventController::class);
    Route::get('/events/{event}/export-excel', [EventController::class, 'exportExcel'])->name('events.export-excel');
    Route::post('/events/{event}/sync-access-records', [EventController::class, 'syncAccessRecords'])->name('events.sync-access-records');
    Route::post('/events/{event}/auto-collect', [EventController::class, 'saveAutoCollect'])->name('events.auto-collect.save');
    Route::post('/events/{event}/manual-attendance', [EventController::class, 'manualAttendance'])->name('events.manual-attendance');

    // Live Tap Kiosk Mode (USB Keyboard Wedge)
    Route::get('/events/{event}/live-tap', [LiveTapController::class, 'show'])->name('live-tap.show');
    Route::post('/events/{event}/tap', [LiveTapController::class, 'tap'])->name('live-tap.tap');
});
