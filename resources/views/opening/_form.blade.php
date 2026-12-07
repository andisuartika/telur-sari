@php $input = 'form-input mt-2 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0'; @endphp
<div data-modal-size="xl">
    @if ($modal)
        <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
            <h4 class="text-xl font-bold m-0">Tambah saldo awal</h4>
            <button type="button" data-modal-close class="size-8 rounded-lg text-slate-400 hover:bg-gray-100 hover:text-slate-600 inline-flex items-center justify-center" aria-label="Tutup"><i class="ri-close-line text-xl"></i></button>
        </div>
    @endif

    <form method="POST" action="{{ route('opening.store') }}" data-ajax-form data-lines-root class="p-6 space-y-5">
        @csrf
        <p data-form-error class="rounded-md bg-red-50 text-red-700 px-4 py-3 text-sm empty:hidden"></p>

        <p class="text-sm text-slate-500 m-0">Stok yang sudah ada di gudang saat sistem mulai dipakai. Dicatat sebagai stok, bukan pembelian, jadi tidak masuk total belanja.</p>

        <div class="max-w-xs">
            <label for="received_at" class="font-semibold">Tanggal stok dihitung</label>
            <input id="received_at" type="date" name="received_at" value="{{ old('received_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="{{ $input }}">
            <p data-error-for="received_at" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('received_at') }}</p>
        </div>

        <div data-lines>
            @include('purchases._line', ['i' => null, 'line' => [], 'removable' => false])
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <p class="text-sm text-slate-500 m-0">Nilai modal <strong data-lines-total class="text-slate-900 text-base">Rp0</strong></p>
            <div class="flex gap-3">
                @if ($modal)
                    <button type="button" data-modal-close class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</button>
                @else
                    <a href="{{ route('opening.index') }}" class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</a>
                @endif
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-5 py-2 font-semibold bg-primary hover:bg-primary-700 text-white disabled:opacity-60"><i class="ri-save-line"></i>Simpan</button>
            </div>
        </div>
    </form>
</div>
