<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transactions')) {
            return;
        }

        DB::table('transactions')->orderBy('id')->chunkById(200, function (Collection $transactions): void {
            foreach ($transactions as $transaction) {
                DB::transaction(function () use ($transaction): void {
                    $amount = (int) $transaction->amount;
                    $date = $transaction->transaction_date;

                    if ($transaction->type === 'income') {
                        $transactionNumber = 'SAL-LEGACY-'.str_pad((string) $transaction->id, 12, '0', STR_PAD_LEFT);

                        if (DB::table('sales')->where('transaction_number', $transactionNumber)->exists()) {
                            return;
                        }

                        $saleId = DB::table('sales')->insertGetId([
                            'transaction_number' => $transactionNumber,
                            'transaction_date' => $date,
                            'customer_name' => null,
                            'payment_method' => $transaction->payment_method,
                            'notes' => $transaction->description,
                            'total_sales' => $amount,
                            'total_cost' => null,
                            'gross_profit' => null,
                            'created_at' => $transaction->created_at,
                            'updated_at' => $transaction->updated_at,
                        ]);

                        DB::table('sale_items')->insert([
                            'sale_id' => $saleId,
                            'item_name' => $transaction->category,
                            'quantity' => 1,
                            'unit' => 'pcs',
                            'unit_sale_price' => $amount,
                            'unit_cost' => null,
                            'subtotal_sale' => $amount,
                            'subtotal_cost' => null,
                            'notes' => null,
                            'sort_order' => 0,
                            'created_at' => $transaction->created_at,
                            'updated_at' => $transaction->updated_at,
                        ]);

                        return;
                    }

                    if ($transaction->type === 'expense') {
                        $transactionNumber = 'PUR-LEGACY-'.str_pad((string) $transaction->id, 12, '0', STR_PAD_LEFT);

                        if (DB::table('purchases')->where('transaction_number', $transactionNumber)->exists()) {
                            return;
                        }

                        $purchaseId = DB::table('purchases')->insertGetId([
                            'transaction_number' => $transactionNumber,
                            'transaction_date' => $date,
                            'supplier_name' => null,
                            'payment_method' => $transaction->payment_method,
                            'notes' => $transaction->description,
                            'total_amount' => $amount,
                            'created_at' => $transaction->created_at,
                            'updated_at' => $transaction->updated_at,
                        ]);

                        DB::table('purchase_items')->insert([
                            'purchase_id' => $purchaseId,
                            'item_name' => $transaction->category,
                            'quantity' => 1,
                            'unit' => 'pcs',
                            'unit_price' => $amount,
                            'subtotal' => $amount,
                            'notes' => null,
                            'sort_order' => 0,
                            'created_at' => $transaction->created_at,
                            'updated_at' => $transaction->updated_at,
                        ]);
                    }
                });
            }
        });
    }

    public function down(): void
    {
        DB::table('sales')->where('transaction_number', 'like', 'SAL-LEGACY-%')->delete();
        DB::table('purchases')->where('transaction_number', 'like', 'PUR-LEGACY-%')->delete();
    }
};
