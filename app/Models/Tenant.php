<?php

namespace App\Models;

use App\Enums\LeaseStatus;
use App\Support\PhoneNumber;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'full_name',
    'phone',
    'id_card_number',
    'emergency_contact_name',
    'emergency_contact_phone',
    'notes',
])]
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            // Dienkripsi dengan APP_KEY. Jika database bocor, nomor KTP tetap aman.
            // Sengaja TIDAK memakai #[Hidden]: Filament mengisi form edit lewat
            // attributesToArray(), sehingga kolom hidden akan terhapus saat disimpan.
            // Perlindungan tampilan cukup dengan tidak menampilkannya di tabel.
            // PENTING: jangan simpan APP_KEY sembarangan; jika hilang, data ini tidak bisa dibuka.
            'id_card_number' => 'encrypted',
        ];
    }

    /** @return HasMany<Lease, $this> */
    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }

    /** @return HasMany<Lease, $this> */
    public function activeLeases(): HasMany
    {
        return $this->leases()->where('status', LeaseStatus::Active);
    }

    /**
     * Cari nomor HP tanpa membedakan awalan 08..., 628..., dan +628..., serta spasi atau tanda hubung.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withPhone(Builder $query, string $phone): void
    {
        $international = PhoneNumber::international($phone);

        $query->whereIn('phone', ["+{$international}", preg_replace('/^62/', '0', $international)]);
    }
}
