<?php

namespace Database\Factories;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseItem>
 */
class PurchaseItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'purchase_id' => Purchase::factory(),
            'item_name' => fake()->words(2, true),
            'quantity' => 1,
            'unit' => 'pcs',
            'unit_price' => 100000,
            'subtotal' => 100000,
            'notes' => null,
            'sort_order' => 0,
        ];
    }
}
