<?php

namespace App\Models;

use App\Enums\BillingUnit;
use App\Enums\LeaseStatus;
use App\ValueObjects\BillingPeriod;
use Database\Factories\LeaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'room_id',
    'tenant_id',
    'start_date',
    'end_date',
    'billing_unit',
    'billing_interval',
    'price_per_period',
    'deposit_amount',
    'deposit_refunded_amount',
    'electricity_included',
    'water_included',
    'status',
    'ended_at',
])]
class Lease extends Model
{
    /** @use HasFactory<LeaseFactory> */
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'billing_unit' => BillingUnit::class,
            'billing_interval' => 'integer',
            'price_per_period' => 'integer',
            'deposit_amount' => 'integer',
            'deposit_refunded_amount' => 'integer',
            'electricity_included' => 'boolean',
            'water_included' => 'boolean',
            'status' => LeaseStatus::class,
            'ended_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** @return HasMany<TicketCost, $this> Biaya perbaikan yang ditanggung penyewa di kontrak ini. */
    public function repairCosts(): HasMany
    {
        return $this->hasMany(TicketCost::class);
    }

    public function unbilledRepairCost(): int
    {
        return (int) $this->repairCosts()->unbilled()->sum('amount');
    }

    public function billingCycleLabel(): string
    {
        return $this->billing_unit->cycleLabel($this->billing_interval);
    }

    public function isActive(): bool
    {
        return $this->status === LeaseStatus::Active;
    }

    /**
     * Periode tagihan berikutnya yang belum dibuat, atau null jika kontrak
     * sudah melewati rencana tanggal selesai.
     *
     * Tagihan selalu dibuat berurutan oleh GenerateNextInvoice dan tidak pernah
     * dihapus (yang batal di-void), jadi jumlah tagihan = indeks periode berikutnya.
     */
    public function nextBillingPeriod(): ?BillingPeriod
    {
        $period = BillingPeriod::nth(
            $this->start_date,
            $this->billing_unit,
            $this->billing_interval,
            $this->invoices()->count(),
        );

        if ($this->end_date !== null && $period->start->greaterThanOrEqualTo($this->end_date)) {
            return null;
        }

        return $period;
    }
}
