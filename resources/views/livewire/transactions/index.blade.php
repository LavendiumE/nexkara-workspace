<div>
    @php($monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'])
    <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
        <div><p class="eyebrow">PENCATATAN BISNIS</p><h1 class="page-title">Keuangan</h1><p class="page-description">Kelola penjualan dan pembelian NEXKARA.</p></div>
        <button type="button" wire:click="create" class="primary-button"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M12 5v14M5 12h14"/></svg>Tambah {{ $activeTab === 'sale' ? 'penjualan' : 'pembelian' }}</button>
    </div>

    @if (session('status'))<div role="status" class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>@endif

    <section class="panel mt-8 overflow-hidden">
        <div class="flex gap-2 border-b border-slate-100 px-4 pt-4 sm:px-6">
            <button type="button" wire:click="$set('activeTab', 'sale')" @class(['transaction-tab', 'transaction-tab-active' => $activeTab === 'sale'])>Penjualan</button>
            <button type="button" wire:click="$set('activeTab', 'purchase')" @class(['transaction-tab', 'transaction-tab-active' => $activeTab === 'purchase'])>Pembelian</button>
        </div>
        <div class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-5 lg:p-5">
            <label class="filter-label sm:col-span-2 lg:col-span-1">Cari transaksi<input type="search" wire:model.live.debounce.300ms="search" placeholder="Nomor, item, nama" class="form-input mt-1.5"></label>
            <label class="filter-label">Bulan<select wire:model.live="monthFilter" class="form-input mt-1.5"><option value="">Semua bulan</option>@foreach ($monthNames as $number => $name)<option value="{{ $number + 1 }}">{{ $name }}</option>@endforeach</select></label>
            <label class="filter-label">Tahun<select wire:model.live="yearFilter" class="form-input mt-1.5"><option value="">Semua tahun</option>@foreach ($years as $year)<option value="{{ $year }}">{{ $year }}</option>@endforeach</select></label>
            <label class="filter-label">Dari tanggal<input type="date" wire:model.live="dateFrom" class="form-input mt-1.5"></label>
            <label class="filter-label">Sampai tanggal<input type="date" wire:model.live="dateTo" class="form-input mt-1.5"></label>
            <div class="flex items-end"><button type="button" wire:click="resetFilters" class="text-sm font-semibold text-slate-500 hover:text-blue-700">Reset filter</button></div>
        </div>
        <div class="flex items-center justify-between px-5 py-4"><p class="text-sm text-slate-500">{{ $records->total() }} {{ $activeTab === 'sale' ? 'penjualan' : 'pembelian' }}</p><span wire:loading class="text-xs font-medium text-blue-600">Memuat…</span></div>
        @if ($records->isEmpty())
            <div class="empty-state border-t border-slate-100"><span class="empty-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-6 w-6"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M8 14h8"/></svg></span><h2 class="mt-4 font-semibold text-slate-800">Belum ada {{ $activeTab === 'sale' ? 'penjualan' : 'pembelian' }}</h2><p class="mt-1 text-sm text-slate-500">Mulai dengan mencatat transaksi dan itemnya.</p></div>
        @else
            <div class="overflow-x-auto border-t border-slate-100"><table class="data-table"><thead><tr><th>Tanggal</th><th>Nomor transaksi</th><th>{{ $activeTab === 'sale' ? 'Pelanggan' : 'Toko / Supplier' }}</th><th>Item</th><th class="text-right">{{ $activeTab === 'sale' ? 'Total penjualan' : 'Total pembelian' }}</th><th class="text-right">Aksi</th></tr></thead><tbody>
                @foreach ($records as $record)
                    <tr wire:key="{{ $activeTab }}-{{ $record->id }}">
                        <td class="whitespace-nowrap text-slate-500">{{ $record->transaction_date->format('d M Y') }}</td>
                        <td><p class="font-semibold text-slate-800">{{ $record->transaction_number }}</p><p class="mt-1 text-xs text-slate-400">{{ $record->payment_method }}</p></td>
                        <td class="text-slate-600">{{ $activeTab === 'sale' ? ($record->customer_name ?: '—') : ($record->supplier_name ?: '—') }}</td>
                        <td><div class="space-y-1.5">@foreach ($record->items->take(3) as $item)<p class="max-w-[280px] truncate text-sm text-slate-700"><span class="font-medium">{{ $item->item_name }}</span><span class="text-xs text-slate-400"> · {{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }} {{ $item->unit }}</span></p>@endforeach @if ($record->items->count() > 3)<p class="text-xs font-medium text-slate-400">+{{ $record->items->count() - 3 }} item lainnya</p>@endif</div></td>
                        <td class="whitespace-nowrap text-right font-semibold text-slate-800">Rp {{ number_format($activeTab === 'sale' ? $record->total_sales : $record->total_amount, 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap text-right"><button type="button" wire:click="edit('{{ $activeTab }}', {{ $record->id }})" class="table-action">Edit</button><button type="button" wire:click="delete('{{ $activeTab }}', {{ $record->id }})" wire:confirm="Hapus transaksi beserta semua itemnya? Tindakan ini tidak dapat dibatalkan." class="table-action text-rose-600 hover:text-rose-800">Hapus</button></td>
                    </tr>
                @endforeach
            </tbody></table></div>
            <div class="border-t border-slate-100 px-5 py-4">{{ $records->links() }}</div>
        @endif
    </section>

    @if ($showForm)
        <div class="modal-backdrop" wire:click.self="closeForm" @keydown.escape.window="$wire.closeForm()">
            <section role="dialog" aria-modal="true" aria-labelledby="transaction-form-title" class="modal-card max-w-4xl" wire:key="multi-item-form">
                <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5"><div><p class="eyebrow">{{ $transactionType === 'sale' ? 'PEMASUKAN' : 'PENGELUARAN' }}</p><h2 id="transaction-form-title" class="section-title mt-1">{{ $editingId ? 'Edit' : 'Tambah' }} {{ $transactionType === 'sale' ? 'penjualan' : 'pembelian' }}</h2><p class="mt-1 text-sm text-slate-500">{{ $transactionType === 'sale' ? 'Harga dan modal item disimpan sebagai snapshot.' : 'Catat barang yang dibeli dalam satu transaksi.' }}</p></div><button type="button" wire:click="closeForm" aria-label="Tutup" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path d="m6 6 12 12M18 6 6 18"/></svg></button></div>
                <form wire:submit="save" class="space-y-5 px-6 py-5">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <label class="filter-label">{{ $transactionType === 'sale' ? 'Tanggal transaksi' : 'Tanggal pembelian' }}<input type="date" wire:model="transactionDate" class="form-input mt-1.5">@error('transactionDate')<span class="field-error">{{ $message }}</span>@enderror</label>
                        <label class="filter-label">{{ $transactionType === 'sale' ? 'Nama pelanggan' : 'Nama toko / supplier' }} @if ($transactionType === 'sale')<span class="font-normal text-slate-400">(opsional)</span>@endif<input type="text" wire:model="partyName" maxlength="255" class="form-input mt-1.5" placeholder="Nama">@error('partyName')<span class="field-error">{{ $message }}</span>@enderror</label>
                        <label class="filter-label">Metode pembayaran<select wire:model="paymentMethod" class="form-input mt-1.5"><option>Cash</option><option>Transfer</option><option>QRIS</option><option>Lainnya</option></select></label>
                        <label class="filter-label sm:col-span-2 lg:col-span-3">Keterangan umum <span class="font-normal text-slate-400">(opsional)</span><textarea rows="2" wire:model="notes" maxlength="1000" class="form-input mt-1.5 resize-y" placeholder="Catatan transaksi"></textarea>@error('notes')<span class="field-error">{{ $message }}</span>@enderror</label>
                    </div>

                    <div class="flex flex-col justify-between gap-2 border-b border-slate-100 pb-3 sm:flex-row sm:items-center"><div><h3 class="font-semibold text-slate-900">Detail item</h3><p class="mt-1 text-xs text-slate-500">Tambahkan satu atau lebih item pada transaksi.</p></div><button type="button" wire:click="addItem" @disabled(count($items) >= 50) class="secondary-button self-start sm:self-auto">+ Tambah item</button></div>
                    @error('items')<p class="field-error">{{ $message }}</p>@enderror
                    <div class="space-y-4">
                        @foreach ($items as $index => $item)
                            <article wire:key="item-row-{{ $index }}" class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                                <div class="mb-3 flex items-center justify-between"><p class="text-xs font-bold uppercase tracking-wide text-slate-400">Item {{ $index + 1 }}</p><button type="button" wire:click="removeItem({{ $index }})" @disabled(count($items) <= 1) class="rounded-md px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40">Hapus item</button></div>
                                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12">
                                    <label class="filter-label sm:col-span-2 lg:col-span-4">Nama {{ $transactionType === 'sale' ? 'produk / jasa' : 'barang' }}<input type="text" wire:model.live="items.{{ $index }}.item_name" maxlength="255" class="form-input mt-1.5" placeholder="Nama item">@error('items.'.$index.'.item_name')<span class="field-error">{{ $message }}</span>@enderror</label>
                                    <label class="filter-label lg:col-span-2">Jumlah<input type="number" min="0.001" max="999.999" step="0.001" wire:model.live="items.{{ $index }}.quantity" class="form-input mt-1.5">@error('items.'.$index.'.quantity')<span class="field-error">{{ $message }}</span>@enderror</label>
                                    <label class="filter-label lg:col-span-2">Satuan<input type="text" wire:model.live="items.{{ $index }}.unit" maxlength="30" class="form-input mt-1.5" placeholder="pcs, meter, ...">@error('items.'.$index.'.unit')<span class="field-error">{{ $message }}</span>@enderror</label>
                                    @if ($transactionType === 'sale')
                                        <label class="filter-label lg:col-span-2">Harga jual satuan<div class="relative mt-1.5"><span class="input-prefix">Rp</span><input type="number" min="1" step="1" wire:model.live.debounce.250ms="items.{{ $index }}.unit_sale_price" class="form-input pl-10" placeholder="0"></div>@error('items.'.$index.'.unit_sale_price')<span class="field-error">{{ $message }}</span>@enderror</label>
                                        <label class="filter-label lg:col-span-2">Modal / HPP satuan<div class="relative mt-1.5"><span class="input-prefix">Rp</span><input type="number" min="0" step="1" wire:model.live.debounce.250ms="items.{{ $index }}.unit_cost" class="form-input pl-10" placeholder="0"></div>@error('items.'.$index.'.unit_cost')<span class="field-error">{{ $message }}</span>@enderror</label>
                                    @else
                                        <label class="filter-label sm:col-span-2 lg:col-span-4">Harga beli satuan<div class="relative mt-1.5"><span class="input-prefix">Rp</span><input type="number" min="1" step="1" wire:model.live.debounce.250ms="items.{{ $index }}.unit_price" class="form-input pl-10" placeholder="0"></div>@error('items.'.$index.'.unit_price')<span class="field-error">{{ $message }}</span>@enderror</label>
                                    @endif
                                    <label @class(['filter-label sm:col-span-2', 'lg:col-span-12' => $transactionType === 'sale', 'lg:col-span-8' => $transactionType === 'purchase'])>Keterangan item <span class="font-normal text-slate-400">(opsional)</span><input type="text" wire:model.live="items.{{ $index }}.notes" maxlength="1000" class="form-input mt-1.5" placeholder="Ukuran, spesifikasi, atau detail lainnya">@error('items.'.$index.'.notes')<span class="field-error">{{ $message }}</span>@enderror</label>
                                </div>
                                <div class="mt-3 flex flex-wrap justify-end gap-x-5 gap-y-1 border-t border-slate-200 pt-3 text-xs">@if ($transactionType === 'sale')<span class="text-slate-500">Subtotal penjualan <strong class="ml-1 text-slate-800">Rp {{ number_format($itemTotals[$index]['sale'] ?? 0, 0, ',', '.') }}</strong></span><span class="text-slate-500">Subtotal modal <strong class="ml-1 text-slate-800">Rp {{ number_format($itemTotals[$index]['cost'] ?? 0, 0, ',', '.') }}</strong></span>@else<span class="text-slate-500">Subtotal pembelian <strong class="ml-1 text-slate-800">Rp {{ number_format($itemTotals[$index]['purchase'] ?? 0, 0, ',', '.') }}</strong></span>@endif</div>
                            </article>
                        @endforeach
                    </div>

                    <div class="flex flex-col gap-2 rounded-xl bg-blue-50/70 px-4 py-4 text-sm sm:ml-auto sm:w-80">
                        @if ($transactionType === 'sale')<div class="flex justify-between text-slate-600"><span>Total penjualan</span><strong class="text-slate-900">Rp {{ number_format(array_sum(array_column($itemTotals, 'sale')), 0, ',', '.') }}</strong></div><div class="flex justify-between text-slate-600"><span>Total modal</span><strong class="text-slate-900">Rp {{ number_format(array_sum(array_column($itemTotals, 'cost')), 0, ',', '.') }}</strong></div><div class="flex justify-between border-t border-blue-100 pt-2 font-semibold text-slate-900"><span>Keuntungan kotor</span><span>Rp {{ number_format(array_sum(array_column($itemTotals, 'sale')) - array_sum(array_column($itemTotals, 'cost')), 0, ',', '.') }}</span></div>
                        @else<div class="flex justify-between font-semibold text-slate-900"><span>Total pembelian</span><span>Rp {{ number_format(array_sum(array_column($itemTotals, 'purchase')), 0, ',', '.') }}</span></div>@endif
                    </div>
                    <div class="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" wire:click="closeForm" class="secondary-button">Batal</button><button type="submit" wire:loading.attr="disabled" class="primary-button"><span wire:loading.remove wire:target="save">{{ $editingId ? 'Simpan perubahan' : 'Simpan transaksi' }}</span><span wire:loading wire:target="save">Menyimpan…</span></button></div>
                </form>
            </section>
        </div>
    @endif
</div>
