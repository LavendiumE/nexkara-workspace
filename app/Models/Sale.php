<?php

namespace App\Models;

use Database\Factories\SaleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    /** @use HasFactory<SaleFactory> */
    use HasFactory;

    protected $fillable = [
        'transaction_number', 'transaction_date', 'customer_name', 'payment_method', 'notes',
        'total_sales', 'total_cost', 'gross_profit',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'total_sales' => 'integer',
            'total_cost' => 'integer',
            'gross_profit' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class)->orderBy('sort_order')->orderBy('id');
    }
}
