<?php

use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\ShowRoomPhotoController;
use App\Http\Controllers\ShowVacantRoomsController;
use Illuminate\Support\Facades\Route;

Route::get('/', ShowVacantRoomsController::class)->name('rooms');
Route::get('/rooms/{room}/photos/{photo}', ShowRoomPhotoController::class)->name('rooms.photo');

// Tujuan QR di area kos. Alamat ini tercetak di poster, jadi jangan diubah.
Route::get('/complaints', [ComplaintController::class, 'create'])->name('complaints.create');
Route::post('/complaints', [ComplaintController::class, 'store'])->middleware('throttle:complaints')->name('complaints.store');
