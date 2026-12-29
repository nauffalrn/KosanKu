<?php

namespace Database\Seeders;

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

        $this->call(DemoKosSeeder::class);
    }
}
