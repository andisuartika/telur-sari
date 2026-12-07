@php $input = 'form-input mt-2 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0'; @endphp
@use('App\Support\Format')
<div data-modal-size="md">
    <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
        <div>
            <h4 class="text-xl font-bold m-0">Bayar hutang supplier</h4>
            <p class="text-sm text-slate-500 m-0">{{ $purchase->supplier->name }}{{ $purchase->invoice_no ? ' · #'.$purchase->invoice_no : '' }}</p>
        </div>
        <button type="button" data-modal-close class="size-8 rounded-lg text-slate-400 hover:bg-gray-100 hover:text-slate-600 inline-flex items-center justify-center" aria-label="Tutup"><i class="ri-close-line text-xl"></i></button>
    </div>

    <form method="POST" action="{{ route('purchases.pay', $purchase->id) }}" data-ajax-form class="p-6 space-y-5">
        @csrf
        <p data-form-error class="rounded-md bg-red-50 text-red-700 px-4 py-3 text-sm empty:hidden"></p>

        <div class="grid grid-cols-3 gap-3 text-sm rounded-xl bg-gray-50/70 border border-gray-100 p-4">
            <div><p class="text-slate-400 m-0">Total</p><p class="font-bold m-0">{{ Format::rupiah($purchase->total) }}</p></div>
            <div><p class="text-slate-400 m-0">Sudah dibayar</p><p class="font-bold m-0">{{ Format::rupiah($purchase->paid_amount) }}</p></div>
            <div><p class="text-slate-400 m-0">Sisa hutang</p><p class="font-bold text-rose-600 m-0">{{ Format::rupiah($purchase->remaining()) }}</p></div>
        </div>

        <div>
            <div class="flex items-center justify-between">
                <label for="amount" class="font-semibold">Jumlah dibayar</label>
                <button type="button" data-fill="{{ $purchase->remaining() }}" data-fill-target="#amount" class="text-sm font-semibold text-primary hover:underline">Lunasi semua</button>
            </div>
            <div class="relative">
                <span class="absolute start-3 top-1/2 -translate-y-1/2 text-sm text-slate-400 mt-1">Rp</span>
                <input id="amount" name="amount" type="text" data-thousands inputmode="numeric" value="{{ $purchase->remaining() }}" class="{{ $input }} ps-9">
            </div>
            <p data-error-for="amount" class="mt-2 text-sm text-rose-600 empty:hidden"></p>
        </div>

        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label for="paid_at" class="font-semibold">Tanggal bayar</label>
                <input id="paid_at" type="date" name="paid_at" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="{{ $input }}">
                <p data-error-for="paid_at" class="mt-2 text-sm text-rose-600 empty:hidden"></p>
            </div>
            <div>
                <label for="method" class="font-semibold">Cara bayar</label>
                <select id="method" name="method" data-combobox class="{{ $input }}">
                    @foreach (\App\Enums\PaymentMethod::cases() as $m)
                        <option value="{{ $m->value }}">{{ $m->label() }}</option>
                    @endforeach
                </select>
                <p data-error-for="method" class="mt-2 text-sm text-rose-600 empty:hidden"></p>
            </div>
        </div>

        <div>
            <label for="note" class="font-semibold">Catatan <span class="text-slate-400 font-normal">(opsional)</span></label>
            <input id="note" type="text" name="note" class="{{ $input }}">
            <p data-error-for="note" class="mt-2 text-sm text-rose-600 empty:hidden"></p>
        </div>

        <div class="flex justify-end gap-3 pt-1">
            <button type="button" data-modal-close class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</button>
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-5 py-2 font-semibold bg-primary hover:bg-primary-700 text-white disabled:opacity-60"><i class="ri-save-line"></i>Simpan pembayaran</button>
        </div>
    </form>
</div>
