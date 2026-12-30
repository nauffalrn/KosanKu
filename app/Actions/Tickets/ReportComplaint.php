<?php

namespace App\Actions\Tickets;

use App\Enums\LeaseStatus;
use App\Exceptions\TicketException;
use App\Models\Lease;
use App\Models\Ticket;
use App\Support\PrivateFile;
use Illuminate\Http\UploadedFile;

/**
 * Keluhan yang diisi penyewa sendiri lewat QR di area kos, tanpa login.
 *
 * QR bisa difoto siapa saja, jadi pengirim dikenali dari nomor kamar dan nomor HP:
 * keduanya harus cocok dengan penyewa yang sedang menyewa kamar itu.
 */
class ReportComplaint
{
    /**
     * @param  list<UploadedFile>  $photos
     *
     * @throws TicketException
     */
    public function handle(string $roomNumber, string $phone, string $title, ?string $description = null, array $photos = []): Ticket
    {
        // Pesannya sama untuk kamar yang salah maupun nomor yang salah, supaya tidak
        // bisa dipakai menebak kamar mana yang terisi.
        $lease = $this->findLease($roomNumber, $phone) ?? throw TicketException::reporterNotRecognised();

        // Foto baru disimpan setelah pengirimnya dikenali. Prioritas ditentukan admin.
        return Ticket::query()->create([
            'room_id' => $lease->room_id,
            'tenant_id' => $lease->tenant_id,
            'title' => $title,
            'description' => $description,
            'attachments' => array_map(
                fn (UploadedFile $photo): string => $photo->store(Ticket::ATTACHMENT_DIRECTORY, PrivateFile::DISK),
                $photos,
            ),
        ]);
    }

    private function findLease(string $roomNumber, string $phone): ?Lease
    {
        return Lease::query()
            ->where('status', LeaseStatus::Active)
            ->whereHas('room', fn ($query) => $query->whereRaw('lower(number) = ?', [mb_strtolower(trim($roomNumber))]))
            ->whereHas('tenant', fn ($query) => $query->withPhone($phone))
            ->first();
    }
}
