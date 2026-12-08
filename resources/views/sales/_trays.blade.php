{{--
    Krat di form penjualan. Kertas dipinjamkan (keluar sekarang, kembali nanti),
    plastik ditukar (yang kosong kembali saat yang berisi dibawa). Kosongkan bila tidak ada.
--}}
@php
    $input = 'form-input mt-1 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
    $types = [
        'paper' => ['Krat kertas', 'Dipinjamkan: dibawa sekarang, kembali di kunjungan berikutnya.', 'bg-amber-50 text-amber-600'],
        'plastic' => ['Krat plastik', 'Ditukar: yang kosong dikembalikan saat yang berisi dibawa.', 'bg-sky-50 text-sky-600'],
    ];
@endphp
<div data-trays class="rounded-xl border border-gray-200 p-5">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
            <h6 class="font-bold text-lg m-0">Krat <span class="text-sm font-normal text-slate-400">(opsional)</span></h6>
            <p class="text-sm text-slate-500 m-0">Isi krat yang dibawa ke pelanggan dan yang diterima kembali di pengantaran ini.</p>
        </div>
        <span data-tray-packs class="text-xs font-semibold rounded-full bg-gray-100 text-slate-500 px-3 py-1 empty:hidden"></span>
    </div>

    <div class="grid lg:grid-cols-2 gap-4">
        @foreach ($types as $key => [$label, $hint, $tone])
            <div data-tray-row="{{ $key }}" class="rounded-xl bg-gray-50/70 border border-gray-100 p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="size-10 rounded-lg inline-flex items-center justify-center text-xl {{ $tone }}"><i class="ri-inbox-archive-line"></i></span>
                        <div>
                            <p class="font-semibold m-0">{{ $label }}</p>
                            <p class="text-xs text-slate-400 m-0">{{ $hint }}</p>
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3 mt-3">
                    <div>
                        <label class="text-sm font-semibold"><i class="ri-arrow-right-up-line text-rose-500"></i> Dibawa ke pelanggan</label>
                        <input type="text" data-thousands inputmode="numeric" name="trays[{{ $key }}][out]" data-tray-out value="{{ old("trays.$key.out", $trayValues[$key]['out'] ?? '') }}" placeholder="0" class="{{ $input }}">
                        <p data-error-for="trays.{{ $key }}.out" class="mt-1 text-sm text-rose-600 empty:hidden">{{ $errors->first("trays.$key.out") }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-semibold"><i class="ri-arrow-left-down-line text-emerald-600"></i> Diterima kembali</label>
                        <input type="text" data-thousands inputmode="numeric" name="trays[{{ $key }}][in]" data-tray-in value="{{ old("trays.$key.in", $trayValues[$key]['in'] ?? '') }}" placeholder="0" class="{{ $input }}">
                        <p data-error-for="trays.{{ $key }}.in" class="mt-1 text-sm text-rose-600 empty:hidden">{{ $errors->first("trays.$key.in") }}</p>
                    </div>
                </div>
                <p data-tray-info class="mt-3 mb-0 text-sm text-slate-500">Pilih pelanggan untuk melihat krat yang ada padanya.</p>
                <p data-tray-warn class="mt-2 mb-0 rounded-lg px-3 py-2 text-sm bg-amber-50 text-amber-700 empty:hidden"></p>
            </div>
        @endforeach
    </div>
</div>
