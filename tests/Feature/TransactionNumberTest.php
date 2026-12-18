<?php

namespace Tests\Feature;

use App\Livewire\Transactions\Index;
use App\Models\Purchase;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_and_purchases_have_independent_daily_sequences(): void
    {
        $saleItem = [
            'item_name' => 'Cetak brosur',
            'quantity' => '1',
            'unit' => 'paket',
            'unit_sale_price' => '1000',
            'unit_cost' => '500',
            'unit_price' => '',
            'notes' => null,
        ];

        Livewire::test(Index::class)
            ->call('create')
            ->set('transactionDate', '2026-12-15')
            ->set('items', [$saleItem])
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(Index::class)
            ->call('create')
            ->set('transactionDate', '2026-12-15')
            ->set('items', [$saleItem])
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(Index::class)
            ->call('create')
            ->set('transactionDate', '2026-12-16')
            ->set('items', [$saleItem])
            ->call('save')
            ->assertHasNoErrors();

        $purchaseItem = [
            'item_name' => 'Kertas brosur',
            'quantity' => '1',
            'unit' => 'rim',
            'unit_sale_price' => '',
            'unit_cost' => '',
            'unit_price' => '700',
            'notes' => null,
        ];

        Livewire::test(Index::class)
            ->set('activeTab', 'purchase')
            ->call('create')
            ->set('transactionDate', '2026-12-15')
            ->set('partyName', 'Toko Kertas')
            ->set('items', [$purchaseItem])
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(Index::class)
            ->set('activeTab', 'purchase')
            ->call('create')
            ->set('transactionDate', '2026-12-15')
            ->set('partyName', 'Toko Kertas')
            ->set('items', [$purchaseItem])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(
            ['SAL-20261215-001', 'SAL-20261215-002', 'SAL-20261216-001'],
            Sale::query()->orderBy('id')->pluck('transaction_number')->all(),
        );
        $this->assertSame(
            ['PUR-20261215-001', 'PUR-20261215-002'],
            Purchase::query()->orderBy('id')->pluck('transaction_number')->all(),
        );
        $this->assertDatabaseHas('transaction_sequences', ['transaction_type' => 'SAL', 'sequence_date' => '2026-12-15', 'last_number' => 2]);
        $this->assertDatabaseHas('transaction_sequences', ['transaction_type' => 'PUR', 'sequence_date' => '2026-12-15', 'last_number' => 2]);
    }

    public function test_existing_transaction_numbers_remain_unchanged(): void
    {
        $existingNumber = 'SAL-20261215-01M9W7XWD38G5V91KHDJTVAJKK';
        $existingSale = Sale::factory()->create([
            'transaction_number' => $existingNumber,
            'transaction_date' => '2026-12-15',
        ]);

        Livewire::test(Index::class)
            ->call('create')
            ->set('transactionDate', '2026-12-15')
            ->set('items', [[
                'item_name' => 'Cetak kartu',
                'quantity' => '1',
                'unit' => 'paket',
                'unit_sale_price' => '1000',
                'unit_cost' => '500',
                'unit_price' => '',
                'notes' => null,
            ]])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($existingNumber, $existingSale->fresh()->transaction_number);
        $this->assertDatabaseHas('sales', ['transaction_number' => 'SAL-20261215-001']);
    }
}
