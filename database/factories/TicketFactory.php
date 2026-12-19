<?php

namespace Database\Factories;

use App\Enums\Channel;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Ticket> */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subject' => fake()->sentence(5),
            'customer_name' => fake()->name(),
            'customer_email' => fake()->unique()->safeEmail(),
            'channel' => fake()->randomElement(Channel::cases()),
            'status' => TicketStatus::Open,
            'priority' => TicketPriority::Normal,
            'tags' => [],
        ];
    }

    public function status(TicketStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
