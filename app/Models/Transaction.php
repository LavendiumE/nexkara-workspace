<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    public const TYPES = ['income', 'expense'];

    public const CATEGORIES = [
        'income' => ['Penjualan Produk', 'Jasa / Layanan', 'Proyek', 'Lainnya'],
        'expense' => ['Bahan Baku', 'Produksi', 'Operasional', 'Transportasi', 'Internet dan Listrik', 'Peralatan', 'Lainnya'],
    ];

    public const PAYMENT_METHODS = ['Cash', 'Transfer', 'QRIS', 'Lainnya'];

    protected $fillable = [
        'transaction_date', 'type', 'category', 'amount', 'description', 'payment_method',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'amount' => 'integer',
        ];
    }

    public function scopeForPeriod(Builder $query, int $year, int $month): Builder
    {
        return $query->whereYear('transaction_date', $year)->whereMonth('transaction_date', $month);
    }
}
