<?php

namespace Database\Factories;

use App\Models\Purchase;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Purchase>
 */
class PurchaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'transaction_number' => 'PUR-'.now()->format('Ymd').'-'.Str::ulid(),
            'transaction_date' => fake()->date(),
            'supplier_name' => fake()->optional()->company(),
            'payment_method' => fake()->randomElement(['Cash', 'Transfer', 'QRIS', 'Lainnya']),
            'notes' => fake()->optional()->sentence(),
            'total_amount' => 100000,
        ];
    }
}
