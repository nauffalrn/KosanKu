<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Data contoh untuk development lokal. JANGAN dijalankan di production:
 * buat admin production dengan `php artisan make:filament-user`.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Password admin di bawah ini tertulis di README, jadi siapa pun bisa masuk.
        if (app()->isProduction()) {
            throw new RuntimeException('Demo data cannot be seeded in production. Create an admin with make:filament-user.');
        }

        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@kosanku.test',
            'password' => 'password',
        ]);

        $this->call(DemoKosSeeder::class);
    }
}
