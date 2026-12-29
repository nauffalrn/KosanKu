<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * Siapa yang menanggung biaya perbaikan keluhan.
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
            self::Owner => 'Recorded as an expense.',
            self::Tenant => 'Recorded as an expense and added to the tenant\'s invoice. It counts as income once the tenant pays.',
        };
    }
}
