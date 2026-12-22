<?php

namespace Database\Factories;

use App\Enums\RoomStatus;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->bothify('?##'),
            'monthly_price' => fake()->numberBetween(5, 30) * 100_000,
            'status' => RoomStatus::Available,
        ];
    }
}
