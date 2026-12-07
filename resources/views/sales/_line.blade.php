{{--
    Satu baris penjualan (satu batch). Nama lines[i][...].
    Variabel: $batches, $i, $line (nilai awal), $removable.
--}}
@php
    $n = fn (string $f) => "lines[{$i}][{$f}]";
    $e = fn (string $f) => "lines.{$i}.{$f}";
    $line ??= [];
    $input = 'form-input mt-1 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
    $chosen = old($e('batch_id'), $line['batch_id'] ?? '');
    $unit = old($e('unit'), $line['unit'] ?? 'pack');
@endphp
<div data-line class="rounded-xl border border-gray-200 bg-white p-4">
    <div class="grid md:grid-cols-12 gap-4">
        <div class="md:col-span-5">
            <label class="text-sm font-semibold">Barang (batch)</label>
            <select name="{{ $n('batch_id') }}" data-line-batch data-combobox class="{{ $input }}">
                <option value="">Pilih barang...</option>
                @foreach ($batches as $b)
                    @php $p = $b->product; @endphp
                    <option value="{{ $b->id }}"
                        data-product="{{ $p->name }}" data-pack-unit="{{ $p->pack_unit }}" data-unit="{{ $p->unit }}" data-per-pack="{{ $b->units_per_pack }}"
                        data-remaining="{{ $b->qty_remaining }}" data-cost="{{ $b->cost_remaining }}" data-suggested="{{ $b->suggested_price_per_pack }}"
                        @selected((string) $chosen === (string) $b->id)>{{ $p->name }} · masuk {{ $b->received_at->format('d/m/y') }} · sisa {{ $p->format($b->qty_remaining, $b->units_per_pack) }}</option>
                @endforeach
            </select>
            <p data-error-for="{{ $e('batch_id') }}" class="mt-1 text-sm text-rose-600 empty:hidden">{{ $errors->first($e('batch_id')) }}</p>
        </div>

        <div class="md:col-span-3">
            <label class="text-sm font-semibold">Dijual per</label>
            <div class="mt-1 grid grid-cols-2 rounded-lg border border-gray-200 bg-gray-50 p-0.5 text-sm font-semibold">
                @foreach (['pack' => 'kemasan', 'base' => 'satuan'] as $val => $fallback)
                    <label class="relative cursor-pointer text-center">
                        <input type="radio" name="{{ $n('unit') }}" value="{{ $val }}" data-line-unit-radio class="peer sr-only" @checked($unit === $val)>
                        <span data-unit-label="{{ $val }}" class="block rounded-md py-1.5 px-2 text-slate-500 peer-checked:bg-white peer-checked:text-primary peer-checked:shadow-sm">{{ $fallback }}</span>
                    </label>
                @endforeach
            </div>
            <p data-error-for="{{ $e('unit') }}" class="mt-1 text-sm text-rose-600 empty:hidden">{{ $errors->first($e('unit')) }}</p>
        </div>

        <div class="md:col-span-2">
            <label class="text-sm font-semibold">Jumlah</label>
            <input type="text" data-thousands inputmode="numeric" name="{{ $n('quantity') }}" data-line-qty-input value="{{ old($e('quantity'), $line['quantity'] ?? '') }}" placeholder="0" class="{{ $input }}">
            <p data-error-for="{{ $e('quantity') }}" class="mt-1 text-sm text-rose-600 empty:hidden">{{ $errors->first($e('quantity')) }}</p>
        </div>

        <div class="md:col-span-2">
            <label class="text-sm font-semibold">Harga / <span data-line-price-unit class="text-slate-400">kemasan</span></label>
            <div class="relative">
                <span class="absolute inset-s-3 top-1/2 mt-0.5 -translate-y-1/2 text-slate-400 text-sm">Rp</span>
                <input type="text" data-thousands inputmode="numeric" name="{{ $n('unit_price') }}" data-line-price value="{{ old($e('unit_price'), $line['unit_price'] ?? '') }}" placeholder="0" class="{{ $input }} ps-9">
            </div>
            <p data-error-for="{{ $e('unit_price') }}" class="mt-1 text-sm text-rose-600 empty:hidden">{{ $errors->first($e('unit_price')) }}</p>
        </div>
    </div>

    <p data-line-warn class="mt-3 rounded-lg px-3 py-2 text-sm bg-amber-50 text-amber-700 empty:hidden"></p>

    <div class="mt-3 pt-3 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3 text-sm">
        <span class="text-slate-500" data-line-info>Pilih barang untuk melihat stok dan modal.</span>
        <span class="flex items-center gap-4">
            <span class="text-slate-500">Subtotal <strong data-line-subtotal class="text-slate-900 text-base">Rp0</strong></span>
            @if ($removable ?? false)
                <button type="button" data-remove-line class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-rose-50 text-rose-600 hover:bg-rose-100"><i class="ri-delete-bin-line"></i>Hapus baris</button>
            @endif
        </span>
    </div>
</div>
