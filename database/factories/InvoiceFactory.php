<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        $issueDate = fake()->dateTimeBetween('-3 months', 'now');
        $dueDate = fake()->dateTimeBetween($issueDate, '+30 days');

        return [
            'user_id' => User::factory(),
            'client_id' => Client::factory(),
            'invoice_number' => strtoupper(fake()->bothify('INV-####')),
            'status' => fake()->randomElement(InvoiceStatus::cases()),
            'issue_date' => $issueDate,
            'due_date' => $dueDate,
            'currency' => 'USD',
            'template' => fake()->randomElement(['classic', 'modern', 'minimal']),
            'subtotal' => 0,
            'tax_rate' => fake()->randomElement([0, 5, 10, 20]),
            'tax_amount' => 0,
            'discount' => 0,
            'total' => 0,
            'notes' => fake()->optional()->sentence(),
            'sent_at' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => InvoiceStatus::Draft]);
    }

    public function sent(): static
    {
        return $this->state(fn () => [
            'status' => InvoiceStatus::Sent,
            'sent_at' => now(),
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => InvoiceStatus::Paid,
            'sent_at' => now()->subDays(3),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => [
            'status' => InvoiceStatus::Overdue,
            'due_date' => now()->subDays(10),
        ]);
    }
}
