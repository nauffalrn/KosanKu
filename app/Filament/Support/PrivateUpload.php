<?php

namespace App\Filament\Support;

use App\Support\PrivateFile;
use Filament\Forms\Components\FileUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Number;

/**
 * Kolom unggah foto ke disk privat, dipakai keluhan, pembayaran, dan kamar (DRY).
 */
final class PrivateUpload
{
    private const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public static function make(string $name, string $directory): FileUpload
    {
        return FileUpload::make($name)
            ->disk(PrivateFile::DISK)
            ->directory($directory)
            ->visibility('private')
            ->preventFilePathTampering()
            ->acceptedFileTypes(self::IMAGE_TYPES)
            ->maxSize(self::maxFileKb())
            ->openable();
    }

    public static function maxFileSizeLabel(): string
    {
        return Number::fileSize(self::maxFileKb() * 1024);
    }

    /**
     * Batas dari php.ini bisa lebih kecil dari batas aplikasi. Yang ditampilkan ke admin
     * adalah batas yang benar-benar berlaku, supaya upload tidak gagal tanpa penjelasan.
     */
    private static function maxFileKb(): int
    {
        return min(PrivateFile::MAX_KB, intdiv((int) UploadedFile::getMaxFilesize(), 1024));
    }
}
