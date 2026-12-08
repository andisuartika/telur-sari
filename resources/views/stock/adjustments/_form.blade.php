@php
    $input = 'form-input mt-2 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
    $chosen = old('batch_id', $batchId);
    $reason = old('reason', 'cracked');
    $direction = old('direction', 'minus');
    $unit = old('unit', 'base');
    $segment = 'block rounded-md py-1.5 px-2 text-slate-500 peer-checked:bg-white peer-checked:text-primary peer-checked:shadow-sm';
@endphp
<div data-modal-size="lg">
    @if ($modal)
        <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
            <div>
                <h4 class="text-xl font-bold m-0">Penyesuaian stok</h4>
                <p class="text-sm text-slate-500 m-0">Telur retak/busuk mengurangi stok dan dicatat sebagai kerugian.</p>
            </div>
            <button type="button" data-modal-close class="size-8 rounded-lg text-slate-400 hover:bg-gray-100 hover:text-slate-600 inline-flex items-center justify-center" aria-label="Tutup"><i class="ri-close-line text-xl"></i></button>
        </div>
    @endif

    <form method="POST" action="{{ route('stock.adjustments.store') }}" data-ajax-form data-adjust-form class="p-6 space-y-5">
        @csrf
        <p data-form-error class="rounded-md bg-red-50 text-red-700 px-4 py-3 text-sm empty:hidden"></p>
        @if ($returnTo)<input type="hidden" name="return_to" value="{{ $returnTo }}">@endif

        <div>
            <label for="batch_id" class="font-semibold">Barang (batch)</label>
            <select id="batch_id" name="batch_id" data-combobox data-adjust-batch class="{{ $input }}">
                <option value="">Pilih batch...</option>
                @foreach ($batches as $b)
                    @php $p = $b->product; @endphp
                    <option value="{{ $b->id }}" @selected((string) $chosen === (string) $b->id)
                        data-pack-unit="{{ $p->pack_unit }}" data-unit="{{ $p->unit }}" data-per-pack="{{ $b->units_per_pack }}"
                        data-remaining="{{ $b->qty_remaining }}" data-cost="{{ $b->cost_remaining }}" data-qty-in="{{ $b->qty_in }}" data-total-cost="{{ $b->total_cost }}">{{ $p->name }} · masuk {{ $b->received_at->format('d/m/y') }} · {{ $b->purchase?->supplier?->name ?? 'saldo awal' }} · sisa {{ $p->format($b->qty_remaining, $b->units_per_pack) }}</option>
                @endforeach
            </select>
            <p data-error-for="batch_id" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('batch_id') }}</p>
        </div>

        <div>
            <span class="font-semibold">Alasan</span>
            <div class="mt-2 grid sm:grid-cols-3 gap-2">
                @foreach ([['cracked', 'ri-contrast-drop-2-line', 'Mengurangi stok'], ['rotten', 'ri-delete-bin-6-line', 'Mengurangi stok'], ['opname', 'ri-scales-3-line', 'Kurang atau lebih']] as [$val, $icon, $hint])
                    <label class="relative cursor-pointer">
                        <input type="radio" name="reason" value="{{ $val }}" data-adjust-reason class="peer sr-only" @checked($reason === $val)>
                        <span class="flex items-center gap-3 rounded-xl border border-gray-200 p-3 peer-checked:border-primary peer-checked:bg-indigo-50/60 peer-focus-visible:ring-2 peer-focus-visible:ring-primary/30">
                            <i class="{{ $icon }} text-xl text-slate-400"></i>
                            <span>
                                <span class="block font-semibold text-sm">{{ \App\Enums\AdjustmentReason::from($val)->label() }}</span>
                                <span class="block text-xs text-slate-400">{{ $hint }}</span>
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>
            <p data-error-for="reason" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('reason') }}</p>
        </div>

        <div data-adjust-direction class="{{ $reason === 'opname' ? '' : 'hidden' }}">
            <span class="font-semibold">Hasil hitung fisik</span>
            <div class="mt-2 grid grid-cols-2 rounded-lg border border-gray-200 bg-gray-50 p-0.5 text-sm font-semibold max-w-sm">
                @foreach (['minus' => 'Fisik lebih sedikit', 'plus' => 'Fisik lebih banyak'] as $val => $label)
                    <label class="relative cursor-pointer text-center">
                        <input type="radio" name="direction" value="{{ $val }}" class="peer sr-only" @checked($direction === $val)>
                        <span class="{{ $segment }}">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            <p data-error-for="direction" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('direction') }}</p>
        </div>

        <div class="grid sm:grid-cols-3 gap-5">
            <div>
                <span class="font-semibold">Dihitung per</span>
                <div class="mt-2 grid grid-cols-2 rounded-lg border border-gray-200 bg-gray-50 p-0.5 text-sm font-semibold">
                    @foreach (['base' => 'satuan', 'pack' => 'kemasan'] as $val => $fallback)
                        <label class="relative cursor-pointer text-center">
                            <input type="radio" name="unit" value="{{ $val }}" data-adjust-unit class="peer sr-only" @checked($unit === $val)>
                            <span data-unit-label="{{ $val }}" class="{{ $segment }}">{{ $fallback }}</span>
                        </label>
                    @endforeach
                </div>
                <p data-error-for="unit" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('unit') }}</p>
            </div>
            <div>
                <label for="quantity" class="font-semibold">Jumlah</label>
                <input id="quantity" type="text" data-thousands inputmode="numeric" name="quantity" data-adjust-qty value="{{ old('quantity') }}" placeholder="0" class="{{ $input }}">
                <p data-error-for="quantity" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('quantity') }}</p>
            </div>
            <div>
                <label for="adjusted_at" class="font-semibold">Tanggal</label>
                <input id="adjusted_at" type="date" name="adjusted_at" value="{{ old('adjusted_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="{{ $input }}">
                <p data-error-for="adjusted_at" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('adjusted_at') }}</p>
            </div>
        </div>

        <div data-adjust-preview class="rounded-xl bg-gray-50/70 border border-gray-100 p-4 grid grid-cols-3 gap-3 text-sm">
            <div><p class="text-slate-400 m-0">Stok sekarang</p><p data-adjust-before class="font-bold m-0">-</p></div>
            <div><p class="text-slate-400 m-0">Setelah disesuaikan</p><p data-adjust-after class="font-bold m-0">-</p></div>
            <div><p class="text-slate-400 m-0" data-adjust-value-label>Nilai kerugian</p><p data-adjust-value class="font-bold m-0">-</p></div>
        </div>
        <p data-adjust-warn class="rounded-lg px-3 py-2 text-sm bg-rose-50 text-rose-700 m-0 empty:hidden"></p>

        <div>
            <label for="note" class="font-semibold">Catatan <span class="text-slate-400 font-normal">(opsional)</span></label>
            <input id="note" type="text" name="note" value="{{ old('note') }}" placeholder="mis. pecah saat bongkar muat" class="{{ $input }}">
            <p data-error-for="note" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('note') }}</p>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            @if ($modal)
                <button type="button" data-modal-close class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</button>
            @else
                <a href="{{ route('stock.adjustments.index') }}" class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</a>
            @endif
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-5 py-2 font-semibold bg-primary hover:bg-primary-700 text-white disabled:opacity-60"><i class="ri-save-line"></i>Simpan penyesuaian</button>
        </div>
    </form>
</div>
