@php
    $purchase ??= null;
    $locked ??= false;
    $initialLines ??= [[]];
    $editing = (bool) $purchase;
    $method = old('payment_method', $purchase?->payment_method ?? 'cash');
    $dueAt = old('due_at', $purchase?->due_at?->toDateString());
    $input = 'form-input mt-2 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
@endphp
<div data-modal-size="xl">
    @if ($modal)
        <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
            <div>
                <h4 class="text-xl font-bold m-0">{{ $editing ? 'Ubah pembelian' : 'Catat pembelian' }}</h4>
                <p class="text-sm text-slate-500 m-0">Tiap barang menjadi satu batch stok dengan modalnya sendiri. Pembelian dianggap lunas.</p>
            </div>
            <button type="button" data-modal-close class="size-8 rounded-lg text-slate-400 hover:bg-gray-100 hover:text-slate-600 inline-flex items-center justify-center" aria-label="Tutup"><i class="ri-close-line text-xl"></i></button>
        </div>
    @endif

    <form method="POST" action="{{ $editing ? route('purchases.update', $purchase->id) : route('purchases.store') }}" data-ajax-form data-purchase-form data-default-days="{{ config('telur.default_due_days') }}" @unless ($locked) data-lines-root @endunless class="p-6 space-y-6">
        @csrf
        <p data-form-error class="rounded-md bg-red-50 text-red-700 px-4 py-3 text-sm empty:hidden"></p>

        <div class="rounded-xl bg-gray-50/70 border border-gray-100 p-5 grid md:grid-cols-2 gap-5">
            <div>
                <label for="supplier_id" class="font-semibold">Supplier</label>
                <select id="supplier_id" name="supplier_id" data-combobox class="{{ $input }}">
                    <option value="">Pilih supplier...</option>
                    @foreach ($suppliers as $s)
                        <option value="{{ $s->id }}" @selected((string) old('supplier_id', $editing ? $purchase->supplier_id : request('supplier_id')) === (string) $s->id) data-term-days="{{ $s->payment_term_days }}">{{ $s->name }}</option>
                    @endforeach
                </select>
                <p data-error-for="supplier_id" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('supplier_id') }}</p>
            </div>
            <div>
                <label for="purchased_at" class="font-semibold">Tanggal beli</label>
                <input id="purchased_at" type="date" name="purchased_at" value="{{ old('purchased_at', $editing ? $purchase->purchased_at->toDateString() : now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="{{ $input }}">
                <p data-error-for="purchased_at" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('purchased_at') }}</p>
            </div>
            <div>
                <label for="invoice_no" class="font-semibold">Nomor nota supplier <span class="text-slate-400 font-normal">(opsional)</span></label>
                <input id="invoice_no" type="text" name="invoice_no" value="{{ old('invoice_no', $purchase?->invoice_no) }}" class="{{ $input }}">
                <p data-error-for="invoice_no" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('invoice_no') }}</p>
            </div>
            <div>
                <label for="note" class="font-semibold">Catatan <span class="text-slate-400 font-normal">(opsional)</span></label>
                <input id="note" type="text" name="note" value="{{ old('note', $purchase?->note) }}" class="{{ $input }}">
                <p data-error-for="note" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('note') }}</p>
            </div>
        </div>

        <div class="rounded-xl bg-gray-50/70 border border-gray-100 p-5 grid md:grid-cols-2 gap-5">
            <div>
                <label for="payment_method" class="font-semibold">Pembayaran</label>
                <select id="payment_method" name="payment_method" data-combobox data-payment-method class="{{ $input }}">
                    @foreach (\App\Enums\PurchaseMethod::cases() as $m)
                        <option value="{{ $m->value }}" @selected($method === $m->value)>{{ $m->label() }}</option>
                    @endforeach
                </select>
                <p data-error-for="payment_method" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('payment_method') }}</p>
                <p class="mt-2 text-xs text-slate-400 m-0">Tunai dan transfer langsung lunas. Kredit dicatat sebagai hutang ke supplier dan dibayar belakangan.</p>
            </div>
            <div data-due-field @class(['hidden' => $method !== 'credit'])>
                <label for="due_at" class="font-semibold">Jatuh tempo hutang</label>
                <input id="due_at" type="date" name="due_at" data-due-at value="{{ $dueAt }}" class="{{ $input }}">
                <p data-error-for="due_at" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('due_at') }}</p>
                <p class="mt-2 text-xs text-slate-400 m-0">Terisi otomatis dari tempo bayar supplier, bisa diubah.</p>
            </div>
        </div>

        @if ($locked)
            <div class="rounded-xl border border-amber-100 bg-amber-50 text-amber-700 px-4 py-3 flex items-start gap-3">
                <i class="ri-lock-line text-xl leading-none mt-0.5"></i>
                <p class="m-0 text-sm">Sebagian stok pembelian ini sudah terjual atau disesuaikan, jadi barang, jumlah, dan harganya dikunci supaya stok tetap aman. Info nota di atas masih bisa diubah. Untuk koreksi barang, gunakan penyesuaian stok.</p>
            </div>
        @else
        <div>
            <div class="flex items-center justify-between mb-3">
                <h6 class="font-bold text-lg m-0">Barang</h6>
                <button type="button" data-add-line class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-add-line text-lg"></i>Tambah barang</button>
            </div>
            <p data-error-for="lines" class="mb-3 text-sm text-rose-600 empty:hidden">{{ $errors->first('lines') }}</p>

            <div data-lines class="space-y-4">
                @php $lines = old('lines', $initialLines); @endphp
                @foreach ($lines as $i => $line)
                    @include('purchases._line', ['i' => $i, 'line' => $line, 'removable' => true])
                @endforeach
            </div>

            <template data-line-template>
                @include('purchases._line', ['i' => '__i__', 'line' => [], 'removable' => true])
            </template>
        </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
            <div>
                @unless ($locked)
                    <p class="text-sm text-slate-500 m-0">Total pembelian</p>
                    <p data-lines-total class="text-2xl font-extrabold m-0">Rp0</p>
                @endunless
            </div>
            <div class="flex gap-3">
                @if ($modal)
                    <button type="button" data-modal-close class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</button>
                @else
                    <a href="{{ route('purchases.index') }}" class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</a>
                @endif
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-5 py-2 font-semibold bg-primary hover:bg-primary-700 text-white disabled:opacity-60"><i class="ri-save-line"></i>{{ $editing ? 'Simpan perubahan' : 'Simpan pembelian' }}</button>
            </div>
        </div>
    </form>
</div>
