<?php

namespace App\Livewire\Transactions;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $activeTab = 'sale';

    public string $search = '';

    public string $monthFilter = '';

    public string $yearFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public bool $showForm = false;

    public string $transactionType = 'sale';

    public ?int $editingId = null;

    public string $transactionDate = '';

    public string $partyName = '';

    public string $paymentMethod = 'Cash';

    public ?string $notes = null;

    /** @var array<int, array{item_name: string, quantity: string, unit: string, unit_sale_price: string, unit_cost: string, unit_price: string, notes: ?string}> */
    public array $items = [];

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'monthFilter', 'yearFilter', 'dateFrom', 'dateTo', 'activeTab'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->resetForm();
        $this->transactionType = $this->activeTab;
        $this->showForm = true;
    }

    public function addItem(): void
    {
        if (count($this->items) >= 50) {
            return;
        }

        $this->items[] = $this->blankItem();
    }

    public function removeItem(int $index): void
    {
        if (count($this->items) <= 1 || ! array_key_exists($index, $this->items)) {
            return;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function edit(string $type, int $id): void
    {
        if ($type === 'sale') {
            $record = Sale::query()->with('items')->findOrFail($id);
            $this->transactionType = 'sale';
            $this->partyName = $record->customer_name ?? '';
            $this->items = $record->items->map(fn (SaleItem $item): array => [
                'item_name' => $item->item_name,
                'quantity' => (string) $item->quantity,
                'unit' => $item->unit,
                'unit_sale_price' => (string) $item->unit_sale_price,
                'unit_cost' => (string) $item->unit_cost,
                'unit_price' => '',
                'notes' => $item->notes,
            ])->all();
        } elseif ($type === 'purchase') {
            $record = Purchase::query()->with('items')->findOrFail($id);
            $this->transactionType = 'purchase';
            $this->partyName = $record->supplier_name ?? '';
            $this->items = $record->items->map(fn (PurchaseItem $item): array => [
                'item_name' => $item->item_name,
                'quantity' => (string) $item->quantity,
                'unit' => $item->unit,
                'unit_sale_price' => '',
                'unit_cost' => '',
                'unit_price' => (string) $item->unit_price,
                'notes' => $item->notes,
            ])->all();
        } else {
            abort(404);
        }

        $this->editingId = $id;
        $this->transactionDate = $record->transaction_date->format('Y-m-d');
        $this->paymentMethod = $record->payment_method;
        $this->notes = $record->notes;
        $this->showForm = true;
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'transactionType' => ['required', Rule::in(['sale', 'purchase'])],
            'transactionDate' => ['required', 'date'],
            'partyName' => [$this->transactionType === 'purchase' ? 'required' : 'nullable', 'string', 'max:255'],
            'paymentMethod' => ['required', Rule::in(['Cash', 'Transfer', 'QRIS', 'Lainnya'])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999.999'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.unit_sale_price' => ['exclude_unless:transactionType,sale', 'required', 'integer', 'min:1', 'max:999999999999'],
            'items.*.unit_cost' => ['exclude_unless:transactionType,sale', 'required', 'integer', 'min:0', 'max:999999999999'],
            'items.*.unit_price' => ['exclude_unless:transactionType,purchase', 'required', 'integer', 'min:1', 'max:999999999999'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'items.min' => 'Transaksi harus memiliki minimal satu item.',
            'items.*.item_name.required' => 'Nama item wajib diisi.',
            'items.*.quantity.gt' => 'Jumlah item harus lebih besar dari nol.',
        ]);

        $lineItems = $this->calculateLineItems($validated['items']);

        DB::transaction(function () use ($validated, $lineItems): void {
            if ($this->transactionType === 'sale') {
                $sale = $this->editingId === null
                    ? new Sale
                    : Sale::query()->lockForUpdate()->findOrFail($this->editingId);

                $sale->fill([
                    'transaction_number' => $sale->transaction_number ?: $this->nextTransactionNumber('SAL', $validated['transactionDate']),
                    'transaction_date' => $validated['transactionDate'],
                    'customer_name' => $validated['partyName'] ?: null,
                    'payment_method' => $validated['paymentMethod'],
                    'notes' => $validated['notes'],
                    'total_sales' => array_sum(array_column($lineItems, 'subtotal_sale')),
                    'total_cost' => array_sum(array_column($lineItems, 'subtotal_cost')),
                    'gross_profit' => array_sum(array_column($lineItems, 'subtotal_sale')) - array_sum(array_column($lineItems, 'subtotal_cost')),
                ])->save();

                $sale->items()->delete();
                $sale->items()->createMany($lineItems);

                return;
            }

            $purchase = $this->editingId === null
                ? new Purchase
                : Purchase::query()->lockForUpdate()->findOrFail($this->editingId);

            $purchase->fill([
                'transaction_number' => $purchase->transaction_number ?: $this->nextTransactionNumber('PUR', $validated['transactionDate']),
                'transaction_date' => $validated['transactionDate'],
                'supplier_name' => $validated['partyName'] ?: null,
                'payment_method' => $validated['paymentMethod'],
                'notes' => $validated['notes'],
                'total_amount' => array_sum(array_column($lineItems, 'subtotal')),
            ])->save();

            $purchase->items()->delete();
            $purchase->items()->createMany($lineItems);
        }, 5);

        $this->showForm = false;
        $this->resetForm();
        session()->flash('status', $this->transactionType === 'sale' ? 'Penjualan berhasil disimpan.' : 'Pembelian berhasil disimpan.');
    }

    public function delete(string $type, int $id): void
    {
        DB::transaction(function () use ($type, $id): void {
            if ($type === 'sale') {
                Sale::query()->findOrFail($id)->delete();

                return;
            }

            if ($type === 'purchase') {
                Purchase::query()->findOrFail($id)->delete();

                return;
            }

            abort(404);
        });

        session()->flash('status', $type === 'sale' ? 'Penjualan berhasil dihapus.' : 'Pembelian berhasil dihapus.');
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->monthFilter = '';
        $this->yearFilter = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->resetPage();
    }

    private function blankItem(): array
    {
        return [
            'item_name' => '',
            'quantity' => '1',
            'unit' => 'pcs',
            'unit_sale_price' => '',
            'unit_cost' => '',
            'unit_price' => '',
            'notes' => null,
        ];
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->transactionDate = now()->format('Y-m-d');
        $this->partyName = '';
        $this->paymentMethod = 'Cash';
        $this->notes = null;
        $this->items = [$this->blankItem()];
    }

    /** @param array<int, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    private function calculateLineItems(array $items): array
    {
        return collect($items)->values()->map(function (array $item, int $index): array {
            $quantityMilli = (int) round((float) $item['quantity'] * 1000);
            $quantity = number_format($quantityMilli / 1000, 3, '.', '');

            if ($this->transactionType === 'sale') {
                $unitSalePrice = (int) $item['unit_sale_price'];
                $unitCost = (int) $item['unit_cost'];

                return [
                    'item_name' => $item['item_name'],
                    'quantity' => $quantity,
                    'unit' => $item['unit'],
                    'unit_sale_price' => $unitSalePrice,
                    'unit_cost' => $unitCost,
                    'subtotal_sale' => (int) round($quantityMilli * $unitSalePrice / 1000),
                    'subtotal_cost' => (int) round($quantityMilli * $unitCost / 1000),
                    'notes' => $item['notes'] ?: null,
                    'sort_order' => $index,
                ];
            }

            $unitPrice = (int) $item['unit_price'];

            return [
                'item_name' => $item['item_name'],
                'quantity' => $quantity,
                'unit' => $item['unit'],
                'unit_price' => $unitPrice,
                'subtotal' => (int) round($quantityMilli * $unitPrice / 1000),
                'notes' => $item['notes'] ?: null,
                'sort_order' => $index,
            ];
        })->all();
    }

    private function nextTransactionNumber(string $prefix, string $date): string
    {
        $parsedDate = Carbon::parse($date);
        $sequenceDate = $parsedDate->toDateString();
        $sequenceKey = [
            'transaction_type' => $prefix,
            'sequence_date' => $sequenceDate,
        ];

        DB::table('transaction_sequences')->insertOrIgnore([
            ...$sequenceKey,
            'last_number' => 0,
        ]);

        $sequence = DB::table('transaction_sequences')
            ->where($sequenceKey)
            ->lockForUpdate()
            ->first();

        abort_if($sequence === null || $sequence->last_number >= 999999999, 409, 'Nomor transaksi untuk tanggal ini telah mencapai batas.');

        $nextNumber = $sequence->last_number + 1;

        DB::table('transaction_sequences')
            ->where($sequenceKey)
            ->update(['last_number' => $nextNumber]);

        return $prefix.'-'.$parsedDate->format('Ymd').'-'.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }

    public function render(): View
    {
        $query = $this->activeTab === 'sale'
            ? Sale::query()->with('items')
            : Purchase::query()->with('items');

        $records = $query
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('transaction_number', 'like', '%'.$this->search.'%')
                        ->orWhere('notes', 'like', '%'.$this->search.'%')
                        ->orWhere($this->activeTab === 'sale' ? 'customer_name' : 'supplier_name', 'like', '%'.$this->search.'%')
                        ->orWhereHas('items', fn (Builder $items): Builder => $items->where('item_name', 'like', '%'.$this->search.'%'));
                });
            })
            ->when($this->monthFilter !== '', fn (Builder $query): Builder => $query->whereMonth('transaction_date', (int) $this->monthFilter))
            ->when($this->yearFilter !== '', fn (Builder $query): Builder => $query->whereYear('transaction_date', (int) $this->yearFilter))
            ->when($this->dateFrom !== '', fn (Builder $query): Builder => $query->whereDate('transaction_date', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn (Builder $query): Builder => $query->whereDate('transaction_date', '<=', $this->dateTo))
            ->latest('transaction_date')->latest('id')->paginate(10);

        return view('livewire.transactions.index', [
            'records' => $records,
            'itemTotals' => $this->previewTotals(),
            'months' => ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
            'years' => range(now()->year - 5, now()->year + 1),
        ])->layout('layouts.app', ['title' => 'Keuangan']);
    }

    /** @return array<int, array{sale: int, cost: int, purchase: int}> */
    private function previewTotals(): array
    {
        return collect($this->items)->map(function (array $item): array {
            $quantityMilli = (int) round((float) ($item['quantity'] ?: 0) * 1000);
            $saleSubtotal = (int) round($quantityMilli * (int) ($item['unit_sale_price'] ?: 0) / 1000);
            $costSubtotal = (int) round($quantityMilli * (int) ($item['unit_cost'] ?: 0) / 1000);
            $purchaseSubtotal = (int) round($quantityMilli * (int) ($item['unit_price'] ?: 0) / 1000);

            return ['sale' => $saleSubtotal, 'cost' => $costSubtotal, 'purchase' => $purchaseSubtotal];
        })->all();
    }
}
