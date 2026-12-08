@php $sel = 'form-input w-full py-2 px-3 h-10 text-sm bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0'; @endphp
<div class="w-44">
    <select name="status" data-combobox data-autosubmit-change class="{{ $sel }}">
        <option value="available" @selected($status === 'available')>Masih ada stok</option>
        <option value="empty" @selected($status === 'empty')>Sudah habis</option>
        <option value="all" @selected($status === 'all')>Semua batch</option>
    </select>
</div>
<div class="w-56">
    <select name="product" data-combobox data-autosubmit-change class="{{ $sel }}">
        <option value="">Semua produk</option>
        @foreach ($products as $p)
            <option value="{{ $p->id }}" @selected((int) $productId === $p->id)>{{ $p->name }}</option>
        @endforeach
    </select>
</div>
@if ($status !== 'available' || $productId)
    <a href="{{ route('stock.index', array_filter(['q' => $search, 'sort' => $sort, 'dir' => $dir, 'per_page' => $perPage])) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline"><i class="ri-close-line"></i>Reset filter</a>
@endif
