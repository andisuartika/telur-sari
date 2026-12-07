@php
    $input = 'form-input mt-2 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
    $total = $sale ? $sale->remaining() : array_sum(array_column($invoices, 'remaining'));
@endphp
@use('App\Support\Format')
<div data-modal-size="md">
    <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
        <div>
            <h4 class="text-xl font-bold m-0">Terima pembayaran</h4>
            <p class="text-sm text-slate-500 m-0">{{ $sale ? 'Untuk nota '.$sale->number : 'Uang dipakai melunasi nota terlama lebih dulu.' }}</p>
        </div>
        <button type="button" data-modal-close class="size-8 rounded-lg text-slate-400 hover:bg-gray-100 hover:text-slate-600 inline-flex items-center justify-center" aria-label="Tutup"><i class="ri-close-line text-xl"></i></button>
    </div>

    <form method="POST" action="{{ route('payments.store') }}" data-ajax-form data-pay-form data-total="{{ $total }}" data-invoices-url="{{ route('payments.invoices', '__id__') }}" class="p-6 space-y-5">
        @csrf
        <p data-form-error class="rounded-md bg-red-50 text-red-700 px-4 py-3 text-sm empty:hidden"></p>
        @if ($returnTo)<input type="hidden" name="return_to" value="{{ parse_url($returnTo, PHP_URL_PATH) }}{{ parse_url($returnTo, PHP_URL_QUERY) ? '?'.parse_url($returnTo, PHP_URL_QUERY) : '' }}">@endif

        @if ($sale)
            <input type="hidden" name="customer_id" value="{{ $sale->customer_id }}">
            <input type="hidden" name="sale_id" value="{{ $sale->id }}">
            <div class="rounded-xl bg-gray-50/70 border border-gray-100 p-4 text-sm grid grid-cols-3 gap-3">
                <div><p class="text-slate-400 m-0">Total nota</p><p class="font-bold m-0">{{ Format::rupiah($sale->total) }}</p></div>
                <div><p class="text-slate-400 m-0">Sudah dibayar</p><p class="font-bold m-0">{{ Format::rupiah($sale->paid_amount) }}</p></div>
                <div><p class="text-slate-400 m-0">Sisa tagihan</p><p class="font-bold text-rose-600 m-0">{{ Format::rupiah($sale->remaining()) }}</p></div>
            </div>
        @else
            <div>
                <label for="customer_id" class="font-semibold">Pelanggan</label>
                <select id="customer_id" name="customer_id" data-combobox data-pay-customer class="{{ $input }}">
                    <option value="">Pilih pelanggan...</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}" @selected((string) $customerId === (string) $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                <p data-error-for="customer_id" class="mt-2 text-sm text-rose-600 empty:hidden"></p>
            </div>

            <div class="rounded-xl bg-gray-50/70 border border-gray-100 p-4">
                <div class="flex items-center justify-between mb-2">
                    <p class="font-semibold text-sm m-0">Tagihan terbuka</p>
                    <p class="text-sm text-slate-500 m-0">Total <strong data-pay-total class="text-rose-600">{{ Format::rupiah($total) }}</strong></p>
                </div>
                <div data-pay-invoices>
                    @if ($customerId && $invoices)
                        <ul class="divide-y divide-gray-100 m-0 p-0 list-none text-sm">
                            @foreach ($invoices as $inv)
                                <li class="flex items-center justify-between py-1.5">
                                    <span>{{ $inv['number'] }} <span class="text-slate-400">· {{ $inv['sold_at'] }}</span>@if ($inv['overdue']) <span class="text-rose-600 font-semibold">lewat tempo</span>@endif</span>
                                    <strong>{{ Format::rupiah($inv['remaining']) }}</strong>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm text-slate-400 m-0">{{ $customerId ? 'Pelanggan ini tidak punya tagihan terbuka.' : 'Pilih pelanggan untuk melihat tagihannya.' }}</p>
                    @endif
                </div>
            </div>
        @endif

        <div>
            <div class="flex items-center justify-between">
                <label for="amount" class="font-semibold">Jumlah dibayar</label>
                <button type="button" data-pay-fill class="text-sm font-semibold text-primary hover:underline">Bayar semua</button>
            </div>
            <div class="relative">
                <span class="absolute inset-s-3 top-1/2 mt-1 -translate-y-1/2 text-sm text-slate-400">Rp</span>
                <input id="amount" name="amount" type="text" data-thousands inputmode="numeric" value="{{ $total ?: '' }}" class="{{ $input }} ps-9">
            </div>
            <p data-pay-warn class="mt-2 text-sm text-amber-600 m-0 empty:hidden"></p>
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
