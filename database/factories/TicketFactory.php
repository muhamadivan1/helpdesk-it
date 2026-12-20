<?php

namespace Database\Factories;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Untuk tes. Tiket "sungguhan" sebaiknya dibuat lewat TicketService agar SLA terhitung.
 *
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'category_id' => Category::factory(),
            'priority' => TicketPriority::Medium,
            'status' => TicketStatus::Open,
            'requester_id' => User::factory(),
            'assignee_id' => null,
            'first_response_due_at' => now()->addHours(4),
            'resolution_due_at' => now()->addDays(2),
            'sla_paused_minutes' => 0,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn ($t) => $t->update(['code' => sprintf('TKT-%s-%05d', now()->format('Y'), $t->id)]));
    }
}
