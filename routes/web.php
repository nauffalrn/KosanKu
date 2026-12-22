<?php

use Illuminate\Support\Facades\Route;

// Aplikasi ini hanya punya panel admin, jadi halaman utama langsung diarahkan ke sana.
Route::redirect('/', '/admin');
