<?php

namespace Tests\Feature;

use App\Livewire\FinancialDashboard;
use App\Livewire\Transactions\Index;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MultiItemFinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_item_sale_and_purchase_totals_feed_dashboard_without_double_counting(): void
    {
        $saleComponent = Livewire::test(Index::class)
            ->call('create')
            ->set('transactionDate', now()->format('Y-m-d'))
            ->set('partyName', 'Pelanggan NEXKARA')
            ->set('paymentMethod', 'Transfer')
            ->set('items', [
                ['item_name' => 'Kartu nama', 'quantity' => '2.5', 'unit' => 'rim', 'unit_sale_price' => '12000', 'unit_cost' => '8000', 'unit_price' => '', 'notes' => 'Art carton 260 gsm'],
                ['item_name' => 'Desain', 'quantity' => '1', 'unit' => 'jasa', 'unit_sale_price' => '50000', 'unit_cost' => '10000', 'unit_price' => '', 'notes' => null],
                ['item_name' => 'Stiker', 'quantity' => '3', 'unit' => 'lembar', 'unit_sale_price' => '2500', 'unit_cost' => '1000', 'unit_price' => '', 'notes' => 'Potong sesuai bentuk'],
            ])
            ->assertSee('Rp 87.500')
            ->assertSee('Rp 33.000')
            ->assertSee('Rp 54.500')
            ->call('save')
            ->assertHasNoErrors();

        $sale = Sale::query()->with('items')->firstOrFail();

        $this->assertSame(87500, $sale->total_sales);
        $this->assertSame(33000, $sale->total_cost);
        $this->assertSame(54500, $sale->gross_profit);
        $this->assertCount(3, $sale->items);
        $this->assertSame(12000, $sale->items[0]->unit_sale_price);
        $this->assertSame(30000, $sale->items[0]->subtotal_sale);
        $this->assertSame(20000, $sale->items[0]->subtotal_cost);

        $purchaseComponent = Livewire::test(Index::class)
            ->set('activeTab', 'purchase')
            ->call('create')
            ->set('transactionDate', now()->format('Y-m-d'))
            ->set('partyName', 'Toko Bahan')
            ->set('paymentMethod', 'Cash')
            ->set('items', [
                ['item_name' => 'Kertas', 'quantity' => '4', 'unit' => 'rim', 'unit_sale_price' => '', 'unit_cost' => '', 'unit_price' => '10000', 'notes' => null],
                ['item_name' => 'Tinta', 'quantity' => '2', 'unit' => 'botol', 'unit_sale_price' => '', 'unit_cost' => '', 'unit_price' => '22500', 'notes' => 'Hitam'],
            ])
            ->assertSee('Rp 85.000')
            ->call('save')
            ->assertHasNoErrors();

        $purchase = Purchase::query()->with('items')->firstOrFail();
        $this->assertSame(85000, $purchase->total_amount);
        $this->assertCount(2, $purchase->items);
        $this->assertSame(40000, $purchase->items[0]->subtotal);

        Livewire::test(Index::class)
            ->call('edit', 'sale', $sale->id)
            ->set('items.1.unit_cost', '12000')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(Index::class)
            ->set('activeTab', 'purchase')
            ->call('edit', 'purchase', $purchase->id)
            ->set('items.1.unit_price', '23000')
            ->call('save')
            ->assertHasNoErrors();

        $sale->refresh();
        $purchase->refresh();
        $this->assertSame(35000, $sale->total_cost);
        $this->assertSame(52500, $sale->gross_profit);
        $this->assertSame(86000, $purchase->total_amount);

        Livewire::test(FinancialDashboard::class)
            ->assertSee('Rp 87.500')
            ->assertSee('Rp 86.000')
            ->assertSee('Rp 35.000')
            ->assertSee('Rp 52.500')
            ->assertSee('Rp 1.500');

        $saleComponent->call('delete', 'sale', $sale->id);
        $this->assertDatabaseMissing('sales', ['id' => $sale->id]);
        $this->assertDatabaseMissing('sale_items', ['sale_id' => $sale->id]);
    }

    public function test_legacy_transactions_are_copied_to_itemized_records_without_losing_the_source(): void
    {
        $legacySale = Transaction::factory()->create([
            'transaction_date' => '2025-04-12',
            'type' => 'income',
            'category' => 'Jasa / Layanan',
            'amount' => 275000,
            'description' => 'Pemasukan lama',
            'payment_method' => 'QRIS',
        ]);
        $legacyPurchase = Transaction::factory()->create([
            'transaction_date' => '2025-04-13',
            'type' => 'expense',
            'category' => 'Bahan Baku',
            'amount' => 95000,
            'description' => 'Pengeluaran lama',
            'payment_method' => 'Cash',
        ]);

        $migration = require database_path('migrations/2026_12_15_064657_migrate_legacy_transactions_to_sales_and_purchases.php');
        $migration->up();
        $migration->up();

        $this->assertDatabaseHas('transactions', ['id' => $legacySale->id, 'amount' => 275000]);
        $this->assertDatabaseHas('sales', ['transaction_number' => 'SAL-LEGACY-'.str_pad((string) $legacySale->id, 12, '0', STR_PAD_LEFT), 'total_sales' => 275000, 'total_cost' => null]);
        $this->assertDatabaseHas('sale_items', ['item_name' => 'Jasa / Layanan', 'unit_sale_price' => 275000, 'unit_cost' => null]);
        $this->assertDatabaseHas('purchases', ['transaction_number' => 'PUR-LEGACY-'.str_pad((string) $legacyPurchase->id, 12, '0', STR_PAD_LEFT), 'total_amount' => 95000]);
        $this->assertDatabaseHas('purchase_items', ['item_name' => 'Bahan Baku', 'unit_price' => 95000]);
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_a_multi_item_transaction_requires_at_least_one_valid_item(): void
    {
        Livewire::test(Index::class)
            ->call('create')
            ->call('removeItem', 0)
            ->assertSet('items', [['item_name' => '', 'quantity' => '1', 'unit' => 'pcs', 'unit_sale_price' => '', 'unit_cost' => '', 'unit_price' => '', 'notes' => null]])
            ->call('save')
            ->assertHasErrors(['items.0.item_name', 'items.0.unit_sale_price', 'items.0.unit_cost']);

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('purchases', 0);
    }
}
