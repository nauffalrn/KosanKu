<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * Siapa yang menanggung biaya perbaikan keluhan. Pemilik kos memutuskannya per keluhan:
 * kerusakan karena kesalahan penyewa dibayar penyewa, selain itu dibayar pemilik.
 */
enum CostBearer: string implements HasDescription, HasLabel
{
    case Owner = 'owner';
    case Tenant = 'tenant';

    public function getLabel(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Tenant => 'Tenant',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Owner => 'For normal wear, or damage the tenant did not cause. The tenant is not billed.',
            self::Tenant => 'For damage the tenant caused. Added to their invoice, so you get the money back when they pay.',
        };
    }
}
