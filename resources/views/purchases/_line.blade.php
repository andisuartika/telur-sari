{{--
    Satu baris barang masuk. Dipakai form pembelian (nama lines[i][...]) dan saldo awal ($i = null, nama datar).
    Variabel: $products, $i, $line (nilai awal, array), $removable.
--}}
@php
    $n = fn (string $f) => $i === null ? $f : "lines[{$i}][{$f}]";
    $e = fn (string $f) => $i === null ? $f : "lines.{$i}.{$f}";
    $line ??= [];
    $input = 'form-input mt-1 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
    $chosen = old($e('product_id'), $line['product_id'] ?? '');
@endphp
<div data-line class="rounded-xl border border-gray-200 bg-white p-4">
    @if ($i !== null && ! empty($line['batch_id']))
        <input type="hidden" name="{{ $n('batch_id') }}" value="{{ $line['batch_id'] }}">
    @endif
    <div class="grid md:grid-cols-12 gap-4">
        <div class="md:col-span-4">
            <label class="text-sm font-semibold">Produk</label>
            <select name="{{ $n('product_id') }}" data-line-product data-combobox class="form-input mt-1 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0">
                <option value="">Pilih produk...</option>
                @foreach ($products as $p)
                    <option value="{{ $p->id }}" data-pack-unit="{{ $p->pack_unit }}" data-unit="{{ $p->unit }}" data-per-pack="{{ $p->units_per_pack }}" data-last-price="{{ $p->last_price }}" @selected((string) $chosen === (string) $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <p data-error-for="{{ $e('product_id') }}" class="mt-1 text-sm text-rose-600 empty:hidden">{{ $errors->first($e('product_id')) }}</p>
        </div>

        <div class="md:col-span-2">
            <label class="text-sm font-semibold">Jumlah <span data-line-pack-unit class="text-slate-400">kemasan</span></label>
            <input type="text" data-thousands inputmode="numeric" name="{{ $n('packs') }}" data-line-packs value="{{ old($e('packs'), $line['packs'] ?? '') }}" placeholder="0" class="{{ $input }}">
            <p data-error-for="{{ $e('packs') }}" class="mt-1 text-sm text-rose-600 empty:hidden">{{ $errors->first($e('packs')) }}</p>
        </div>

        <div class="md:col-span-2">
            <label class="text-sm font-semibold">+ <span data-line-unit class="text-slate-400">satuan</span> lepas</label>
            <input type="text" data-thousands inputmode="numeric" name="{{ $n('loose_units') }}" data-line-loose value="{{ old($e('loose_units'), $line['loose_units'] ?? '') }}" placeholder="0" class="{{ $input }}">
            <p data-error-for="{{ $e('loose_units') }}" class="mt-1 text-sm text-rose-600 empty:hidden">{{ $errors->first($e('loose_units')) }}</p>
        </div>

        <div class="md:col-span-2">
            <label class="text-sm font-semibold">Harga beli / <span data-line-pack-unit class="text-slate-400">kemasan</span></label>
            <div class="relative">
                <span class="absolute inset-s-3 top-1/2 mt-0.5 -translate-y-1/2 text-slate-400 text-sm">Rp</span>
                <input type="text" data-thousands inputmode="numeric" name="{{ $n('price_per_pack') }}" data-line-price value="{{ old($e('price_per_pack'), $line['price_per_pack'] ?? '') }}" placeholder="0" class="{{ $input }} ps-9">
            </div>
            <p data-line-lastprice class="mt-1 text-xs text-slate-400 m-0 empty:hidden"></p>
            <p data-error-for="{{ $e('price_per_pack') }}" class="mt-1 text-sm text-rose-600 empty:hidden">{{ $errors->first($e('price_per_pack')) }}</p>
        </div>

        <div class="md:col-span-2">
            <label class="text-sm font-semibold">Harga jual saran</label>
            <div class="relative">
                <span class="absolute inset-s-3 top-1/2 mt-0.5 -translate-y-1/2 text-slate-400 text-sm">Rp</span>
                <input type="text" data-thousands inputmode="numeric" name="{{ $n('suggested_price_per_pack') }}" value="{{ old($e('suggested_price_per_pack'), $line['suggested_price_per_pack'] ?? '') }}" placeholder="Opsional" class="{{ $input }} ps-9">
            </div>
            <p data-error-for="{{ $e('suggested_price_per_pack') }}" class="mt-1 text-sm text-rose-600 empty:hidden">{{ $errors->first($e('suggested_price_per_pack')) }}</p>
        </div>
    </div>

    <div class="mt-3 pt-3 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3 text-sm">
        <span class="text-slate-500">Masuk stok: <strong data-line-qty class="text-slate-700">-</strong></span>
        <span class="flex items-center gap-4">
            <span class="text-slate-500">Subtotal <strong data-line-subtotal class="text-slate-900 text-base">Rp0</strong></span>
            @if ($removable ?? false)
                <button type="button" data-remove-line class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-rose-50 text-rose-600 hover:bg-rose-100"><i class="ri-delete-bin-line"></i>Hapus baris</button>
            @endif
        </span>
    </div>
</div>
