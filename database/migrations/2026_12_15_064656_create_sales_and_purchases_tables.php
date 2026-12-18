<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table): void {
            $table->id();
            $table->string('transaction_number', 48)->unique();
            $table->date('transaction_date')->index();
            $table->string('customer_name')->nullable();
            $table->string('payment_method', 20);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('total_sales');
            $table->unsignedBigInteger('total_cost')->nullable();
            $table->bigInteger('gross_profit')->nullable();
            $table->timestamps();
        });

        Schema::create('sale_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->string('item_name');
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 30);
            $table->unsignedBigInteger('unit_sale_price');
            $table->unsignedBigInteger('unit_cost')->nullable();
            $table->unsignedBigInteger('subtotal_sale');
            $table->unsignedBigInteger('subtotal_cost')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['sale_id', 'sort_order']);
        });

        Schema::create('purchases', function (Blueprint $table): void {
            $table->id();
            $table->string('transaction_number', 48)->unique();
            $table->date('transaction_date')->index();
            $table->string('supplier_name')->nullable();
            $table->string('payment_method', 20);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('total_amount');
            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->string('item_name');
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 30);
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('subtotal');
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['purchase_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
    }
};
