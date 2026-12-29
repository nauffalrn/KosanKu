<?php

namespace App\Http\Controllers;

use App\Enums\RoomStatus;
use App\Models\Room;
use App\Support\PrivateFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Foto kamar untuk halaman publik. Filenya tetap di disk privat dan hanya dibuka selama
 * kamarnya kosong: setelah terisi, kamar itu ruang pribadi penyewa.
 */
class ShowRoomPhotoController
{
    public function __invoke(Room $room, string $photo): StreamedResponse
    {
        abort_unless($room->status === RoomStatus::Available, 404);

        // Dicari di daftar milik kamar ini, jadi file privat lain tidak bisa diminta lewat sini.
        $path = collect($room->photos)->first(fn (string $path): bool => basename($path) === $photo);

        abort_unless($path !== null && Storage::disk(PrivateFile::DISK)->exists($path), 404);

        return Storage::disk(PrivateFile::DISK)->response($path, headers: ['Cache-Control' => 'private, max-age=86400']);
    }
}
