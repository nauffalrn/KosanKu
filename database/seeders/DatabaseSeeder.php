<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk development lokal. JANGAN dijalankan di production:
 * buat admin production dengan `php artisan make:filament-user`.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@kosanku.test',
            'password' => 'password',
        ]);

        foreach (['A01', 'A02', 'A03', 'B01', 'B02'] as $number) {
            Room::factory()->create(['number' => $number]);
        }

        Tenant::factory()->count(3)->create();
    }
}
