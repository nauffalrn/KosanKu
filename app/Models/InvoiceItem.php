<?php

namespace App\Models;

use App\Enums\InvoiceItemKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['invoice_id', 'kind', 'description', 'amount', 'ticket_cost_id'])]
class InvoiceItem extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'kind' => InvoiceItemKind::class,
            'amount' => 'integer',
        ];
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
