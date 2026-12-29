<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * File unggahan yang sensitif (foto keluhan, bukti transfer). Disimpan di disk privat
 * dan hanya bisa dibuka lewat URL bertanda tangan yang kedaluwarsa.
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
