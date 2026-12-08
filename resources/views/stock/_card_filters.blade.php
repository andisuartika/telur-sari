@php $sel = 'form-input w-full py-2 px-3 h-10 text-sm bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0'; @endphp
<div class="w-56">
    <select name="product" data-combobox data-autosubmit-change aria-label="Produk" class="{{ $sel }}">
        @foreach ($products as $p)
            <option value="{{ $p->id }}" @selected($product->id === $p->id)>{{ $p->name }}</option>
        @endforeach
    </select>
</div>
<div class="w-64">
    <select name="batch" data-combobox data-autosubmit-change aria-label="Batch" class="{{ $sel }}">
        <option value="">Semua batch</option>
        @foreach ($batches as $b)
            <option value="{{ $b->id }}" @selected($batch?->id === $b->id)>Masuk {{ $b->received_at->format('d/m/y') }} · {{ $b->purchase?->supplier?->name ?? 'Saldo awal' }}</option>
        @endforeach
    </select>
</div>
<div class="w-44">
    <select name="type" data-combobox data-autosubmit-change aria-label="Jenis gerak" class="{{ $sel }}">
        @foreach (['all' => 'Semua gerak', 'in' => 'Hanya masuk', 'out' => 'Hanya keluar', 'purchase' => 'Pembelian / saldo awal', 'sale' => 'Penjualan', 'adjustment' => 'Penyesuaian'] as $val => $label)
            <option value="{{ $val }}" @selected($type === $val)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div class="inline-flex items-center h-10 rounded-lg border border-gray-200 bg-white text-sm text-slate-700 focus-within:border-primary overflow-hidden">
    <input type="date" name="from" value="{{ $from }}" aria-label="Dari tanggal" title="Dari tanggal" data-autosubmit-change class="border-0 bg-transparent h-full py-1 px-3 w-[9.5rem] text-sm focus:ring-0">
    <span class="select-none text-slate-400">–</span>
    <input type="date" name="to" value="{{ $to }}" aria-label="Sampai tanggal" title="Sampai tanggal" data-autosubmit-change class="border-0 bg-transparent h-full py-1 px-3 w-[9.5rem] text-sm focus:ring-0">
</div>
@if ($batch || $type !== 'all' || $from !== today()->startOfMonth()->toDateString() || $to !== today()->toDateString())
    <a href="{{ route('stock.card', ['product' => $product->id]) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline"><i class="ri-close-line"></i>Reset filter</a>
@endif
