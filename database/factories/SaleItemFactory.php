<?php

namespace Database\Factories;

use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SaleItem>
 */
class SaleItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sale_id' => Sale::factory(),
            'item_name' => fake()->words(2, true),
            'quantity' => 1,
            'unit' => 'pcs',
            'unit_sale_price' => 100000,
            'unit_cost' => 60000,
            'subtotal_sale' => 100000,
            'subtotal_cost' => 60000,
            'notes' => null,
            'sort_order' => 0,
        ];
    }
}
