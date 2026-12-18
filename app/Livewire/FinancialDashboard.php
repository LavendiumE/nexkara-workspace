<?php

namespace App\Livewire;

use App\Models\Purchase;
use App\Models\Sale;
use Illuminate\View\View;
use Livewire\Component;

class FinancialDashboard extends Component
{
    public int $month;

    public int $year;

    public function mount(): void
    {
        $this->month = (int) now()->month;
        $this->year = (int) now()->year;
    }

    public function render(): View
    {
        $sales = Sale::query()->whereYear('transaction_date', $this->year)->whereMonth('transaction_date', $this->month);
        $purchases = Purchase::query()->whereYear('transaction_date', $this->year)->whereMonth('transaction_date', $this->month);

        $totalSales = (clone $sales)->sum('total_sales');
        $totalPurchases = (clone $purchases)->sum('total_amount');
        $totalCost = (clone $sales)->sum('total_cost');
        $salesWithoutCost = (clone $sales)->whereNull('total_cost')->count();
        $grossProfit = (clone $sales)->sum('gross_profit');

        $recentSales = (clone $sales)->latest('transaction_date')->latest('id')->limit(6)->get()
            ->map(fn (Sale $sale): array => [
                'number' => $sale->transaction_number,
                'date' => $sale->transaction_date,
                'party' => $sale->customer_name,
                'label' => 'Penjualan',
                'amount' => $sale->total_sales,
                'type' => 'income',
            ]);
        $recentPurchases = (clone $purchases)->latest('transaction_date')->latest('id')->limit(6)->get()
            ->map(fn (Purchase $purchase): array => [
                'number' => $purchase->transaction_number,
                'date' => $purchase->transaction_date,
                'party' => $purchase->supplier_name,
                'label' => 'Pembelian',
                'amount' => $purchase->total_amount,
                'type' => 'expense',
            ]);
        $recentTransactions = $recentSales->concat($recentPurchases)
            ->sortByDesc(fn (array $transaction): string => $transaction['date']->format('Y-m-d').'-'.$transaction['number'])
            ->take(6)->values();

        return view('livewire.financial-dashboard', [
            'totalSales' => $totalSales,
            'totalPurchases' => $totalPurchases,
            'totalCost' => $totalCost,
            'salesWithoutCost' => $salesWithoutCost,
            'grossProfit' => $grossProfit,
            'netProfit' => $grossProfit - $totalPurchases,
            'netCashFlow' => $totalSales - $totalPurchases,
            'salesPurchaseDifference' => $totalSales - $totalPurchases,
            'transactionCount' => (clone $sales)->count() + (clone $purchases)->count(),
            'recentTransactions' => $recentTransactions,
            'months' => ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
            'years' => range(now()->year - 5, now()->year + 1),
        ])->layout('layouts.app', ['title' => 'Dashboard']);
    }
}
