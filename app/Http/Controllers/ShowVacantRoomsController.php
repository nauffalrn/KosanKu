<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Setting;
use Illuminate\Contracts\View\View;

/**
 * Halaman publik: kamar kosong untuk calon penyewa. Tidak perlu akun;
 * yang berminat menghubungi pemilik kos lewat WhatsApp.
 */
class ShowVacantRoomsController
{
    public function __invoke(): View
    {
        return view('site.rooms', [
            'rooms' => Room::query()->vacant()->orderBy('number')->get(),
            'setting' => Setting::current(),
        ]);
    }
}
