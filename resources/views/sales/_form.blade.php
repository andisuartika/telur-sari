@php
    $input = 'form-input mt-2 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
    $sale ??= null;
    $editing = $sale !== null;
    $paidBefore = $editing ? (int) $sale->paid_amount : 0;
    $lockCustomer = $paidBefore > 0;
    $chosenCustomer = old('customer_id', $editing ? $sale->customer_id : request('customer_id'));
    $paidOld = old('paid_amount', '');
    $lines = old('lines', $editing
        ? $sale->items->map(fn ($it) => ['batch_id' => $it->batch_id, 'unit' => $it->unit->value, 'quantity' => $it->quantity, 'unit_price' => $it->unit_price])->all()
        : [[]]);
    $trayValues = $editing
        ? collect(\App\Enums\TrayType::cases())->mapWithKeys(fn ($t) => [$t->value => [
            'out' => (int) $sale->trayMovements->where('tray_type', $t)->sum('qty_out') ?: '',
            'in' => (int) $sale->trayMovements->where('tray_type', $t)->sum('qty_in') ?: '',
        ]])->all()
        : [];
    $customerOptions = $lockCustomer ? $customers->where('id', $sale->customer_id) : $customers;
@endphp
<div data-modal-size="xl">
    @if ($modal)
        <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
            <div>
                <h4 class="text-xl font-bold m-0">{{ $editing ? 'Ubah nota '.$sale->number : 'Buat penjualan' }}</h4>
                <p class="text-sm text-slate-500 m-0">{{ $editing ? 'Stok dari isi nota lama dikembalikan dulu, lalu diambil lagi sesuai isi baru.' : 'Pilih batch di tiap baris. Stok dan modal dihitung dari batch itu.' }}</p>
            </div>
            <button type="button" data-modal-close class="size-8 rounded-lg text-slate-400 hover:bg-gray-100 hover:text-slate-600 inline-flex items-center justify-center" aria-label="Tutup"><i class="ri-close-line text-xl"></i></button>
        </div>
    @endif

    <form method="POST" action="{{ $editing ? route('sales.update', $sale->id) : route('sales.store') }}" data-ajax-form data-sale-form data-default-days="{{ $defaultDueDays }}" class="p-6 space-y-6">
        @csrf
        <p data-form-error class="rounded-md bg-red-50 text-red-700 px-4 py-3 text-sm empty:hidden"></p>

        <div class="rounded-xl bg-gray-50/70 border border-gray-100 p-5 grid md:grid-cols-2 gap-5">
            <div>
                <label for="customer_id" class="font-semibold">Pelanggan</label>
                <select id="customer_id" name="customer_id" data-combobox data-sale-customer class="{{ $input }}">
                    <option value="">Pilih pelanggan...</option>
                    @foreach ($customerOptions as $c)
                        <option value="{{ $c->id }}" @selected((string) $chosenCustomer === (string) $c->id)
                            data-term-days="{{ $c->payment_term_days }}" data-limit="{{ $c->credit_limit }}" data-outstanding="{{ (int) $c->open_total - (int) $c->open_paid }}" data-tray-paper="{{ (int) $c->paper_trays }}" data-tray-plastic="{{ (int) $c->plastic_trays }}">{{ $c->name }}</option>
                    @endforeach
                </select>
                <p data-error-for="customer_id" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('customer_id') }}</p>
                <p data-credit-info class="mt-2 text-xs text-slate-400 m-0 empty:hidden"></p>
                @if ($lockCustomer)
                    <p class="mt-1 text-xs text-slate-400 m-0"><i class="ri-lock-line"></i> Tidak bisa diganti karena nota ini sudah dibayar.</p>
                @endif
            </div>
            <div>
                <label for="sold_at" class="font-semibold">Tanggal jual</label>
                <input id="sold_at" type="date" name="sold_at" value="{{ old('sold_at', $editing ? $sale->sold_at->toDateString() : now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="{{ $input }}">
                <p data-error-for="sold_at" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('sold_at') }}</p>
            </div>
            <div class="md:col-span-2">
                <label for="note" class="font-semibold">Catatan <span class="text-slate-400 font-normal">(opsional)</span></label>
                <input id="note" type="text" name="note" value="{{ old('note', $editing ? $sale->note : '') }}" class="{{ $input }}">
                <p data-error-for="note" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('note') }}</p>
            </div>
        </div>

        <p data-credit-warn class="rounded-xl border border-amber-100 bg-amber-50 text-amber-700 px-4 py-3 text-sm m-0 empty:hidden"></p>

        <div>
            <div class="flex items-center justify-between mb-3">
                <h6 class="font-bold text-lg m-0">Barang</h6>
                <button type="button" data-add-line class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-add-line text-lg"></i>Tambah barang</button>
            </div>
            <p data-error-for="lines" class="mb-3 text-sm text-rose-600 empty:hidden">{{ $errors->first('lines') }}</p>

            @if ($batches->isEmpty())
                <p class="rounded-xl border border-dashed border-gray-200 text-slate-400 text-sm text-center py-8 m-0">Belum ada stok yang bisa dijual. Catat pembelian atau saldo awal dulu.</p>
            @endif

            <div data-lines class="space-y-4">
                @foreach ($lines as $i => $line)
                    @include('sales._line', ['i' => $i, 'line' => $line, 'removable' => true])
                @endforeach
            </div>

            <template data-line-template>
                @include('sales._line', ['i' => '__i__', 'line' => [], 'removable' => true])
            </template>
        </div>

        @include('sales._trays', ['trayValues' => $trayValues])

        <div class="rounded-xl bg-gray-50/70 border border-gray-100 p-5 grid md:grid-cols-3 gap-5">
            <div class="md:col-span-3 flex items-center justify-between">
                <h6 class="font-bold text-lg m-0">Pembayaran</h6>
                <p class="text-sm text-slate-500 m-0">Total nota <strong data-sale-total class="text-slate-900 text-lg">Rp0</strong></p>
            </div>
            @if ($editing)
                <div class="md:col-span-2">
                    <p class="font-semibold m-0">Sudah dibayar</p>
                    <p class="mt-2 mb-0 text-lg font-bold {{ $paidBefore > 0 ? 'text-emerald-600' : 'text-slate-400' }}">{{ \App\Support\Format::rupiah($paidBefore) }}</p>
                    <input type="hidden" data-paid-locked value="{{ $paidBefore }}">
                    <p class="mt-1 text-xs text-slate-400 m-0">Pembayaran tidak diubah di sini. Terima atau batalkan pembayaran dari halaman nota.</p>
                </div>
            @else
            <div>
                <div class="flex items-center justify-between">
                    <label for="paid_amount" class="font-semibold">Dibayar sekarang</label>
                    <span class="text-xs font-semibold">
                        <button type="button" data-pay-all class="text-primary hover:underline">Lunas</button>
                        <span class="text-slate-300 mx-1">·</span>
                        <button type="button" data-pay-none class="text-slate-500 hover:underline">Belum bayar</button>
                    </span>
                </div>
                <div class="relative">
                    <span class="absolute inset-s-3 top-1/2 mt-1 -translate-y-1/2 text-slate-400 text-sm">Rp</span>
                    <input id="paid_amount" type="text" data-thousands inputmode="numeric" name="paid_amount" value="{{ $paidOld }}" placeholder="0" class="{{ $input }} ps-9">
                </div>
                <p data-error-for="paid_amount" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('paid_amount') }}</p>
            </div>
            <div>
                <label for="payment_method" class="font-semibold">Cara bayar</label>
                <select id="payment_method" name="payment_method" data-combobox class="{{ $input }}">
                    @foreach (\App\Enums\PaymentMethod::cases() as $m)
                        <option value="{{ $m->value }}" @selected(old('payment_method', 'cash') === $m->value)>{{ $m->label() }}</option>
                    @endforeach
                </select>
                <p data-error-for="payment_method" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('payment_method') }}</p>
            </div>
            @endif
            <div data-due-field>
                <label for="due_at" class="font-semibold">Jatuh tempo tagihan</label>
                <input id="due_at" type="date" name="due_at" data-due-at value="{{ old('due_at', $editing ? $sale->due_at?->toDateString() : '') }}" class="{{ $input }}">
                <p data-error-for="due_at" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('due_at') }}</p>
                <p class="mt-2 text-xs text-slate-400 m-0">Terisi dari tempo pelanggan, bisa diubah.</p>
            </div>
            <p data-sale-status class="md:col-span-3 text-sm m-0 text-slate-500"></p>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
            <div>
                <p class="text-sm text-slate-500 m-0">Sisa tagihan</p>
                <p data-sale-remaining class="text-2xl font-extrabold m-0">Rp0</p>
            </div>
            <div class="flex gap-3">
                @if ($modal)
                    <button type="button" data-modal-close class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</button>
                @else
                    <a href="{{ $editing ? route('sales.show', $sale->id) : route('sales.index') }}" class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</a>
                @endif
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-5 py-2 font-semibold bg-primary hover:bg-primary-700 text-white disabled:opacity-60"><i class="ri-save-line"></i>{{ $editing ? 'Simpan perubahan' : 'Simpan penjualan' }}</button>
            </div>
        </div>
    </form>
</div>
