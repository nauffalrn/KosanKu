<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\ValueObjects\BillingPeriod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['lease_id', 'period_start', 'period_end', 'due_date', 'status', 'notes'])]
class Invoice extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'due_date' => 'date',
            'status' => InvoiceStatus::class,
        ];
    }

    /** @return BelongsTo<Lease, $this> */
    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    /** @return HasMany<InvoiceItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function period(): BillingPeriod
    {
        return new BillingPeriod($this->period_start->toImmutable(), $this->period_end->toImmutable());
    }

    public function totalAmount(): int
    {
        return (int) $this->items()->sum('amount');
    }

    public function paidAmount(): int
    {
        return (int) $this->payments()->sum('amount');
    }

    public function outstandingAmount(): int
    {
        return $this->totalAmount() - $this->paidAmount();
    }

    /**
     * Total sisa tagihan (jumlah item dikurangi jumlah pembayaran) dari
     * sekumpulan tagihan, dihitung di database dengan dua query agregat.
     *
     * @param  Builder<self>  $invoices
     */
    public static function balanceOf(Builder $invoices): int
    {
        $ids = $invoices->select('id');

        $billed = InvoiceItem::query()->whereIn('invoice_id', $ids)->sum('amount');
        $paid = Payment::query()->whereIn('invoice_id', $ids)->sum('amount');

        return (int) $billed - (int) $paid;
    }

    public function isOutstanding(): bool
    {
        return in_array($this->status, InvoiceStatus::outstanding(), true);
    }

    public function isOverdue(): bool
    {
        return $this->isOutstanding() && $this->due_date->lt(today());
    }

    /**
     * Tagihan yang masih harus ditagih (belum dibayar atau baru dibayar sebagian).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function outstanding(Builder $query): void
    {
        $query->whereIn('status', InvoiceStatus::outstanding());
    }

    /**
     * Tambahkan kolom total_amount dan paid_amount dalam satu query,
     * supaya tabel tidak menghitung ulang per baris (N+1).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withAmounts(Builder $query): void
    {
        $query->withSum('items as total_amount', 'amount')
            ->withSum('payments as paid_amount', 'amount');
    }
}
