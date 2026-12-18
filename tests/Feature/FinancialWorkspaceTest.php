<?php

namespace Tests\Feature;

use App\Livewire\FinancialDashboard;
use App\Livewire\Transactions\Index;
use App\Models\Purchase;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinancialWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_uses_transaction_date_and_separates_gross_profit_from_cash_flow(): void
    {
        $period = now()->startOfMonth();
        Sale::factory()->create([
            'transaction_date' => $period->format('Y-m-d'),
            'total_sales' => 250000,
            'total_cost' => 100000,
            'gross_profit' => 150000,
        ]);
        Purchase::factory()->create([
            'transaction_date' => $period->format('Y-m-d'),
            'total_amount' => 80000,
        ]);
        Purchase::factory()->create([
            'transaction_date' => $period->copy()->subMonth()->format('Y-m-d'),
            'total_amount' => 100000,
        ]);
        Sale::factory()->create([
            'transaction_date' => $period->copy()->subMonth()->format('Y-m-d'),
            'total_sales' => 900000,
            'total_cost' => 400000,
            'gross_profit' => 500000,
        ]);

        Livewire::test(FinancialDashboard::class)
            ->assertSee('Rp 250.000')
            ->assertSee('Rp 80.000')
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 170.000')
            ->assertSeeHtml('class="metric-value text-emerald-600">Rp 170.000</p>');

        Livewire::test(FinancialDashboard::class)
            ->set('month', $period->copy()->subMonth()->month)
            ->set('year', $period->copy()->subMonth()->year)
            ->assertSee('Rp 900.000')
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 500.000')
            ->assertSee('Rp 400.000')
            ->assertSee('Rp 800.000')
            ->assertDontSee('Rp 250.000');
    }

    public function test_dashboard_shows_negative_and_zero_sales_purchase_differences_with_correct_colors(): void
    {
        $period = now()->startOfMonth();
        Sale::factory()->create([
            'transaction_date' => $period->format('Y-m-d'),
            'total_sales' => 80000,
            'total_cost' => 40000,
            'gross_profit' => 40000,
        ]);
        Purchase::factory()->create([
            'transaction_date' => $period->format('Y-m-d'),
            'total_amount' => 100000,
        ]);

        Livewire::test(FinancialDashboard::class)
            ->assertSeeHtml('class="metric-value text-rose-600">Rp -20.000</p>');

        Sale::factory()->create([
            'transaction_date' => $period->format('Y-m-d'),
            'total_sales' => 20000,
            'total_cost' => 10000,
            'gross_profit' => 10000,
        ]);

        Livewire::test(FinancialDashboard::class)
            ->assertSeeHtml('class="metric-value">Rp 0</p>');
    }

    public function test_sales_and_purchases_can_be_searched_and_filtered_by_transaction_date(): void
    {
        $sale = Sale::factory()->create([
            'transaction_date' => now()->format('Y-m-d'),
            'customer_name' => 'Pelanggan Uji',
        ]);
        $sale->items()->create([
            'item_name' => 'Cetak katalog',
            'quantity' => 1,
            'unit' => 'paket',
            'unit_sale_price' => 100000,
            'unit_cost' => 60000,
            'subtotal_sale' => 100000,
            'subtotal_cost' => 60000,
        ]);
        $purchase = Purchase::factory()->create([
            'transaction_date' => now()->format('Y-m-d'),
            'supplier_name' => 'Supplier Kertas',
            'total_amount' => 60000,
        ]);
        $purchase->items()->create([
            'item_name' => 'Kertas katalog',
            'quantity' => 2,
            'unit' => 'rim',
            'unit_price' => 30000,
            'subtotal' => 60000,
        ]);

        Livewire::test(Index::class)
            ->set('search', 'Cetak katalog')
            ->assertSee('Pelanggan Uji')
            ->set('dateFrom', now()->addDay()->format('Y-m-d'))
            ->assertSee('Belum ada penjualan');

        Livewire::test(Index::class)
            ->set('activeTab', 'purchase')
            ->set('search', 'Kertas katalog')
            ->assertSee('Supplier Kertas')
            ->assertSee('Rp 60.000');
    }

    public function test_sale_form_rejects_a_missing_item_name_and_missing_cost_snapshot(): void
    {
        Livewire::test(Index::class)
            ->call('create')
            ->set('transactionDate', now()->format('Y-m-d'))
            ->set('items.0.item_name', '')
            ->set('items.0.unit_sale_price', '1000')
            ->set('items.0.unit_cost', '')
            ->call('save')
            ->assertHasErrors(['items.0.item_name', 'items.0.unit_cost']);

        $this->assertDatabaseCount('sales', 0);
    }
}
