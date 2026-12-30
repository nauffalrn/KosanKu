<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * File unggahan (foto keluhan, bukti transfer, foto kamar). Disimpan di disk privat dan
 * dibuka lewat URL bertanda tangan yang kedaluwarsa. Pengecualian: foto kamar kosong
 * tampil di halaman publik lewat ShowRoomPhotoController.
 */
final class PrivateFile
{
    public const DISK = 'local';

    public const MAX_KB = 10 * 1024;

    public static function temporaryUrl(string $path): string
    {
        return Storage::disk(self::DISK)->temporaryUrl($path, now()->addHour());
    }
}
