<?php

namespace Database\Factories;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(Transaction::TYPES);

        return [
            'transaction_date' => fake()->dateTimeBetween('-11 months', 'now')->format('Y-m-d'),
            'type' => $type,
            'category' => fake()->randomElement(Transaction::CATEGORIES[$type]),
            'amount' => fake()->numberBetween(10000, 5000000),
            'description' => fake()->optional()->sentence(),
            'payment_method' => fake()->randomElement(Transaction::PAYMENT_METHODS),
        ];
    }
}
