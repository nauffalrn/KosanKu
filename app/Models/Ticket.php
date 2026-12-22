<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Exceptions\TicketException;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Keluhan penyewa. Perpindahan status hanya lewat method di bawah
 * (start, resolve, reopen) supaya aturannya ada di satu tempat.
 *
 * Status sengaja tidak ada di #[Fillable]: form tidak bisa mengubahnya langsung.
 */
#[Fillable(['room_id', 'tenant_id', 'title', 'description', 'priority'])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory, HasUuids;

    protected $attributes = [
        'status' => 'open',
        'priority' => 'normal',
    ];

    protected function casts(): array
    {
        return [
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'resolved_at' => 'datetime',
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

    public function isActive(): bool
    {
        return in_array($this->status, TicketStatus::active(), true);
    }

    /** Baru → Dikerjakan. */
    public function start(): void
    {
        $this->transitionTo(TicketStatus::InProgress, allowedFrom: [TicketStatus::Open]);
    }

    /** Baru/Dikerjakan → Selesai, dengan catatan penyelesaian. */
    public function resolve(string $resolution): void
    {
        if (trim($resolution) === '') {
            throw TicketException::resolutionRequired();
        }

        $this->transitionTo(TicketStatus::Resolved, allowedFrom: TicketStatus::active(), attributes: [
            'resolution' => $resolution,
            'resolved_at' => now(),
        ]);
    }

    /** Selesai → Baru, misalnya karena masalahnya muncul lagi. Catatan lama tetap disimpan. */
    public function reopen(): void
    {
        $this->transitionTo(TicketStatus::Open, allowedFrom: [TicketStatus::Resolved], attributes: [
            'resolved_at' => null,
        ]);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereIn('status', TicketStatus::active());
    }

    /**
     * @param  list<TicketStatus>  $allowedFrom
     * @param  array<string, mixed>  $attributes
     */
    private function transitionTo(TicketStatus $to, array $allowedFrom, array $attributes = []): void
    {
        if (! in_array($this->status, $allowedFrom, true)) {
            throw TicketException::invalidTransition($this->status, $to);
        }

        $this->forceFill(['status' => $to, ...$attributes])->save();
    }
}
