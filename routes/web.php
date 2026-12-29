<?php

use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\ShowRoomPhotoController;
use App\Http\Controllers\ShowVacantRoomsController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', ShowVacantRoomsController::class)->name('rooms');

// Tanpa session: satu halaman memuat banyak foto, dan tiap session berarti query ke database.
Route::get('/rooms/{room}/photos/{photo}', ShowRoomPhotoController::class)
    ->withoutMiddleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])
    ->name('rooms.photo');

// Tujuan QR di area kos. Alamat ini tercetak di poster, jadi jangan diubah.
Route::get('/complaints', [ComplaintController::class, 'create'])->name('complaints.create');
Route::post('/complaints', [ComplaintController::class, 'store'])->middleware('throttle:complaints')->name('complaints.store');
