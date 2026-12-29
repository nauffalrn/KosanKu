<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan kos. Tabel singleton: selalu tepat satu baris dengan id = 1.
 */
#[Fillable(['allow_partial_payment', 'default_electricity_included', 'default_water_included', 'extra_fees', 'invoice_message', 'whatsapp_number', 'address', 'facilities', 'house_rules'])]
class Setting extends Model
{
    public const SINGLETON_ID = 1;

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'allow_partial_payment' => 'boolean',
            'default_electricity_included' => 'boolean',
            'default_water_included' => 'boolean',
            // Daftar {name, monthly_amount}: biaya rutin buatan admin, misalnya sampah atau wifi.
            'extra_fees' => 'array',
            'facilities' => 'array',
            'house_rules' => 'array',
        ];
    }

    /**
     * Ambil satu-satunya baris pengaturan. Baris ini dibuat oleh migration,
     * jadi jika tidak ada berarti database rusak dan harus gagal dengan jelas.
     */
    public static function current(): self
    {
        return static::query()->findOrFail(self::SINGLETON_ID);
    }
}
