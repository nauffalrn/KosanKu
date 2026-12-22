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
            'full_name' => fake()->name(),
            'phone' => fake()->unique()->numerify('08##########'),
            'id_card_number' => null,
            'emergency_contact_name' => null,
            'emergency_contact_phone' => null,
            'notes' => null,
        ];
    }
}
