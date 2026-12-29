<?php

namespace App\Models;

use App\Enums\BillingUnit;
use App\Enums\LeaseStatus;
use App\Enums\RoomStatus;
use App\Models\Concerns\DeletesRemovedFiles;
use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['number', 'monthly_price', 'status', 'photos', 'facilities'])]
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use DeletesRemovedFiles, HasFactory, HasUuids;

    public const PHOTO_DIRECTORY = 'room-photos';

    protected $attributes = [
        'status' => 'available',
        'photos' => '[]',
        'facilities' => '[]',
    ];

    protected function casts(): array
    {
        return [
            'monthly_price' => 'integer',
            'status' => RoomStatus::class,
            'photos' => 'array',
            'facilities' => 'array',
        ];
    }

    protected static function fileListColumn(): string
    {
        return 'photos';
    }

    /**
     * URL foto untuk halaman publik. Hanya bisa dibuka selama kamarnya kosong.
     *
     * @return list<string>
     */
    public function photoUrls(): array
    {
        return array_map(
            fn (string $path): string => route('rooms.photo', [$this, basename($path)]),
            array_values($this->photos),
        );
    }

    /** @return HasMany<Lease, $this> */
    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * Kamar yang punya riwayat kontrak atau keluhan tidak boleh dihapus
     * (database juga menolaknya lewat foreign key).
     */
    public function hasHistory(): bool
    {
        return $this->leases()->exists() || $this->tickets()->exists();
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function vacant(Builder $query): void
    {
        $query->where('status', RoomStatus::Available);
    }

    /** @return HasOne<Lease, $this> */
    public function activeLease(): HasOne
    {
        return $this->hasOne(Lease::class)->where('status', LeaseStatus::Active);
    }

    /**
     * Saran harga per siklus untuk kontrak baru. Hanya siklus bulanan yang bisa
     * dihitung dari harga katalog; mingguan dan tahunan diisi manual oleh admin.
     */
    public function suggestedPricePerPeriod(BillingUnit $unit, int $interval): ?int
    {
        return $unit === BillingUnit::Month ? $this->monthly_price * $interval : null;
    }
}
