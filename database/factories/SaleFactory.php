<?php

namespace Database\Factories;

use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'transaction_number' => 'SAL-'.now()->format('Ymd').'-'.Str::ulid(),
            'transaction_date' => fake()->date(),
            'customer_name' => fake()->optional()->company(),
            'payment_method' => fake()->randomElement(['Cash', 'Transfer', 'QRIS', 'Lainnya']),
            'notes' => fake()->optional()->sentence(),
            'total_sales' => 100000,
            'total_cost' => 60000,
            'gross_profit' => 40000,
        ];
    }
}
