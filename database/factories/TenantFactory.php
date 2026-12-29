<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    public function definition(): array
    {
        return [
            // Bukan fake()->name(): versi Indonesianya sering menambahkan gelar (S.Kom, M.Pd).
            'full_name' => fake()->firstName().' '.fake()->lastName(),
            // Awalan 0800 bukan nomor seluler, jadi nomor contoh tidak pernah milik orang sungguhan.
            'phone' => fake()->unique()->numerify('0800########'),
            'id_card_number' => null,
            'emergency_contact_name' => null,
            'emergency_contact_phone' => null,
            'notes' => null,
        ];
    }
}
