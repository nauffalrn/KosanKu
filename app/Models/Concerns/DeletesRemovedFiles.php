<?php

namespace App\Models\Concerns;

use App\Support\PrivateFile;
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

            Storage::disk(PrivateFile::DISK)->delete(array_values($removed));
        });

        static::deleted(function (self $model) use ($column): void {
            Storage::disk(PrivateFile::DISK)->delete(array_values($model->getAttribute($column) ?? []));
        });
    }
}
