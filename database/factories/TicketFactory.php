<?php

namespace Database\Factories;

use App\Enums\TicketPriority;
use App\Models\Room;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'tenant_id' => null,
            'title' => fake()->randomElement(['AC tidak dingin', 'Keran air bocor', 'Lampu kamar mati', 'Kunci pintu macet']),
            'description' => null,
            'priority' => TicketPriority::Normal,
        ];
    }
}
