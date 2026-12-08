@php
    $input = 'form-input mt-2 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
    $method = old('method', $expense?->method->value ?? 'cash');
    $title = $expense ? 'Ubah pengeluaran' : 'Catat pengeluaran';
@endphp
<div data-modal-size="md">
    @if ($modal)
        <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
            <div>
                <h4 class="text-xl font-bold m-0">{{ $title }}</h4>
                <p class="text-sm text-slate-500 m-0">Biaya di luar pembelian barang, mis. bensin, gaji, listrik.</p>
            </div>
            <button type="button" data-modal-close class="size-8 rounded-lg text-slate-400 hover:bg-gray-100 hover:text-slate-600 inline-flex items-center justify-center" aria-label="Tutup"><i class="ri-close-line text-xl"></i></button>
        </div>
    @endif

    <form method="POST" action="{{ $expense ? route('expenses.update', $expense->id) : route('expenses.store') }}" data-ajax-form class="p-6 space-y-5">
        @csrf
        <p data-form-error class="rounded-md bg-red-50 text-red-700 px-4 py-3 text-sm empty:hidden"></p>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="spent_at" class="font-semibold">Tanggal</label>
                <input id="spent_at" type="date" name="spent_at" value="{{ old('spent_at', $expense?->spent_at->toDateString() ?? now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="{{ $input }}">
                <p data-error-for="spent_at" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('spent_at') }}</p>
            </div>
            <div>
                <label for="amount" class="font-semibold">Jumlah</label>
                <div class="relative">
                    <span class="absolute inset-s-3 top-1/2 mt-1 -translate-y-1/2 text-slate-400 text-sm">Rp</span>
                    <input id="amount" type="text" data-thousands inputmode="numeric" name="amount" value="{{ old('amount', $expense?->amount) }}" placeholder="0" class="{{ $input }} ps-9">
                </div>
                <p data-error-for="amount" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('amount') }}</p>
            </div>
        </div>

        <div>
            <label for="category" class="font-semibold">Kategori</label>
            @include('partials.select', [
                'id' => 'category', 'name' => 'category', 'class' => $input,
                'options' => ['' => 'Pilih atau ketik kategori...'] + array_combine($categories, $categories),
                'selected' => old('category', $expense?->category),
                'create' => 'local', 'createLabel' => 'kategori',
            ])
            <p data-error-for="category" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('category') }}</p>
        </div>

        <div>
            <span class="font-semibold">Cara bayar</span>
            <div class="mt-2 grid grid-cols-2 gap-2">
                @foreach (\App\Enums\PaymentMethod::cases() as $m)
                    <label class="relative cursor-pointer">
                        <input type="radio" name="method" value="{{ $m->value }}" class="peer sr-only" @checked($method === $m->value)>
                        <span class="flex items-center gap-2 rounded-xl border border-gray-200 px-4 py-2.5 font-semibold text-sm text-slate-600 peer-checked:border-primary peer-checked:bg-indigo-50/60 peer-checked:text-primary">
                            <i class="{{ $m === \App\Enums\PaymentMethod::Cash ? 'ri-money-dollar-box-line' : 'ri-bank-line' }} text-lg"></i>{{ $m->label() }}
                        </span>
                    </label>
                @endforeach
            </div>
            <p data-error-for="method" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('method') }}</p>
        </div>

        <div>
            <label for="note" class="font-semibold">Keterangan <span class="text-slate-400 font-normal">(opsional)</span></label>
            <input id="note" type="text" name="note" value="{{ old('note', $expense?->note) }}" placeholder="mis. bensin antar ke Lovina" class="{{ $input }}">
            <p data-error-for="note" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('note') }}</p>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            @if ($modal)
                <button type="button" data-modal-close class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</button>
            @else
                <a href="{{ route('expenses.index') }}" class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</a>
            @endif
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-5 py-2 font-semibold bg-primary hover:bg-primary-700 text-white disabled:opacity-60"><i class="ri-save-line"></i>Simpan</button>
        </div>
    </form>
</div>
