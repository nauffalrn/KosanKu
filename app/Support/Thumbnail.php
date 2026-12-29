<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Versi kecil sebuah foto di disk privat. Dibuat saat pertama kali diminta, lalu disimpan
 * di folder "thumbs" di samping foto aslinya.
 */
final class Thumbnail
{
    private const MAX_SIDE = 800;

    /** Foto yang lebih besar dari ini bisa menghabiskan memori PHP saat dibuka. */
    private const MAX_PIXELS = 16_000_000;

    public static function pathFor(string $path): string
    {
        return dirname($path).'/thumbs/'.basename($path).'.webp';
    }

    /** Path versi kecil, atau path aslinya jika foto itu tidak bisa dikecilkan. */
    public static function make(string $path): string
    {
        $disk = Storage::disk(PrivateFile::DISK);
        $thumbnail = self::pathFor($path);

        if ($disk->exists($thumbnail)) {
            return $thumbnail;
        }

        $contents = self::shrink($disk->path($path));

        if ($contents === null) {
            return $path;
        }

        // Ditulis ke nama sementara dulu, supaya permintaan lain tidak membaca file yang baru setengah jadi.
        $temporary = $thumbnail.'.'.Str::random(8);
        $disk->put($temporary, $contents);
        $disk->move($temporary, $thumbnail);

        return $thumbnail;
    }

    private static function shrink(string $file): ?string
    {
        [$width, $height] = @getimagesize($file) ?: [0, 0];

        if ($width * $height === 0 || $width * $height > self::MAX_PIXELS) {
            return null;
        }

        $image = @imagecreatefromstring((string) file_get_contents($file));

        if ($image === false) {
            return null;
        }

        $scale = min(1, self::MAX_SIDE / max($width, $height));
        $small = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        $small = imagerotate($small, self::rotation($file), 0);

        ob_start();
        imagewebp($small, null, 78);

        return ob_get_clean() ?: null;
    }

    /** Kamera HP menyimpan arah foto di data EXIF, yang hilang saat fotonya dibuat ulang. */
    private static function rotation(string $file): int
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($file) : false;

        return match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };
    }
}
