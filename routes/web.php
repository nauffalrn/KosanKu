<?php

use App\Http\Controllers\ShowVacantRoomsController;
use Illuminate\Support\Facades\Route;

Route::get('/', ShowVacantRoomsController::class)->name('rooms');
