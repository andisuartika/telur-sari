@php
    $input = 'form-input mt-2 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
    $chosen = old('customer_id', $customerId);
    $type = old('tray_type', 'paper');
@endphp
<div data-modal-size="md">
    @if ($modal)
        <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
            <div>
                <h4 class="text-xl font-bold m-0">Catat krat</h4>
                <p class="text-sm text-slate-500 m-0">Krat yang keluar/kembali di luar nota, atau saldo awal krat pelanggan.</p>
            </div>
            <button type="button" data-modal-close class="size-8 rounded-lg text-slate-400 hover:bg-gray-100 hover:text-slate-600 inline-flex items-center justify-center" aria-label="Tutup"><i class="ri-close-line text-xl"></i></button>
        </div>
    @endif

    <form method="POST" action="{{ route('trays.store') }}" data-ajax-form data-tray-form class="p-6 space-y-5">
        @csrf
        <p data-form-error class="rounded-md bg-red-50 text-red-700 px-4 py-3 text-sm empty:hidden"></p>
        @if ($returnTo)<input type="hidden" name="return_to" value="{{ $returnTo }}">@endif

        <div>
            <label for="customer_id" class="font-semibold">Pelanggan</label>
            <select id="customer_id" name="customer_id" data-combobox data-tray-customer class="{{ $input }}">
                <option value="">Pilih pelanggan...</option>
                @foreach ($customers as $c)
                    <option value="{{ $c->id }}" @selected((string) $chosen === (string) $c->id) data-tray-paper="{{ (int) $c->paper_trays }}" data-tray-plastic="{{ (int) $c->plastic_trays }}">{{ $c->name }}{{ $c->is_active ? '' : ' (nonaktif)' }}</option>
                @endforeach
            </select>
            <p data-error-for="customer_id" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('customer_id') }}</p>
        </div>

        <div>
            <span class="font-semibold">Jenis krat</span>
            <div class="mt-2 grid grid-cols-2 gap-2">
                @foreach (\App\Enums\TrayType::cases() as $t)
                    <label class="relative cursor-pointer">
                        <input type="radio" name="tray_type" value="{{ $t->value }}" data-tray-type class="peer sr-only" @checked($type === $t->value)>
                        <span class="flex items-center gap-3 rounded-xl border border-gray-200 p-3 peer-checked:border-primary peer-checked:bg-indigo-50/60">
                            <span class="size-9 rounded-lg inline-flex items-center justify-center text-lg {{ $t === \App\Enums\TrayType::Paper ? 'bg-amber-50 text-amber-600' : 'bg-sky-50 text-sky-600' }}"><i class="ri-inbox-archive-line"></i></span>
                            <span>
                                <span class="block font-semibold text-sm">{{ $t->label() }}</span>
                                <span class="block text-xs text-slate-400">Di pelanggan: <strong data-tray-balance="{{ $t->value }}">-</strong></span>
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>
            <p data-error-for="tray_type" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('tray_type') }}</p>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="qty_out" class="font-semibold"><i class="ri-arrow-right-up-line text-rose-500"></i> Dibawa ke pelanggan</label>
                <input id="qty_out" type="text" data-thousands inputmode="numeric" name="qty_out" data-tray-out value="{{ old('qty_out') }}" placeholder="0" class="{{ $input }}">
                <p data-error-for="qty_out" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('qty_out') }}</p>
            </div>
            <div>
                <label for="qty_in" class="font-semibold"><i class="ri-arrow-left-down-line text-emerald-600"></i> Diterima kembali</label>
                <input id="qty_in" type="text" data-thousands inputmode="numeric" name="qty_in" data-tray-in value="{{ old('qty_in') }}" placeholder="0" class="{{ $input }}">
                <p data-error-for="qty_in" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('qty_in') }}</p>
            </div>
        </div>

        <div class="rounded-xl bg-gray-50/70 border border-gray-100 p-4 grid grid-cols-2 gap-3 text-sm">
            <div><p class="text-slate-400 m-0">Di pelanggan sekarang</p><p data-tray-before class="font-bold text-lg m-0">-</p></div>
            <div><p class="text-slate-400 m-0">Setelah dicatat</p><p data-tray-after class="font-bold text-lg m-0">-</p></div>
        </div>
        <p data-tray-warn class="rounded-lg px-3 py-2 text-sm bg-rose-50 text-rose-700 m-0 empty:hidden"></p>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="moved_at" class="font-semibold">Tanggal</label>
                <input id="moved_at" type="date" name="moved_at" value="{{ old('moved_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="{{ $input }}">
                <p data-error-for="moved_at" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('moved_at') }}</p>
            </div>
            <div>
                <label for="note" class="font-semibold">Catatan <span class="text-slate-400 font-normal">(opsional)</span></label>
                <input id="note" type="text" name="note" value="{{ old('note') }}" placeholder="mis. saldo awal krat" class="{{ $input }}">
                <p data-error-for="note" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('note') }}</p>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            @if ($modal)
                <button type="button" data-modal-close class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</button>
            @else
                <a href="{{ route('trays.index') }}" class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</a>
            @endif
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-5 py-2 font-semibold bg-primary hover:bg-primary-700 text-white disabled:opacity-60"><i class="ri-save-line"></i>Simpan</button>
        </div>
    </form>
</div>
