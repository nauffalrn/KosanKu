<?php

namespace App\Models;

use App\Enums\CostBearer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Biaya perbaikan sebuah keluhan. Selalu dihitung sebagai pengeluaran. Jika ditanggung
 * penyewa (lease_id terisi), biayanya juga ditagihkan supaya uang pemilik kembali.
 */
#[Fillable(['ticket_id', 'amount', 'lease_id', 'invoice_id'])]
class TicketCost extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
        ];
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function bearer(): CostBearer
    {
        return $this->lease_id === null ? CostBearer::Owner : CostBearer::Tenant;
    }

    /**
     * Biaya yang ditanggung penyewa tetapi belum masuk tagihan mana pun.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unbilled(Builder $query): void
    {
        $query->whereNotNull('lease_id')->whereNull('invoice_id');
    }
}
