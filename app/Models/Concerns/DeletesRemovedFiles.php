<?php

namespace App\Models\Concerns;

use App\Support\PrivateFile;
use App\Support\Thumbnail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Untuk model yang menyimpan daftar path file di satu kolom JSON. File yang dilepas
 * dari daftar, atau yang datanya dihapus, ikut dihapus dari disk supaya tidak menumpuk.
 *
 * @mixin Model
 */
trait DeletesRemovedFiles
{
    abstract protected static function fileListColumn(): string;

    protected static function bootDeletesRemovedFiles(): void
    {
        $column = static::fileListColumn();

        static::updated(function (self $model) use ($column): void {
            $removed = array_diff($model->getOriginal($column) ?? [], $model->getAttribute($column) ?? []);

            self::deleteFiles($removed);
        });

        static::deleted(function (self $model) use ($column): void {
            self::deleteFiles($model->getAttribute($column) ?? []);
        });
    }

    /** @param  array<int, string>  $paths */
    private static function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            Storage::disk(PrivateFile::DISK)->delete([$path, Thumbnail::pathFor($path)]);
        }
    }
}
