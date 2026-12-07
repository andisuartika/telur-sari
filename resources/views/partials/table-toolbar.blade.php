{{-- Cari + jumlah baris per halaman. Urutan ikut dibawa lewat input tersembunyi. Variabel: $search, $perPage, $sort, $dir, opsional $placeholder dan $filtersView (view isian filter tambahan). --}}
<form method="GET" class="p-4 border-b border-gray-100 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
    <input type="hidden" name="sort" value="{{ $sort }}">
    <input type="hidden" name="dir" value="{{ $dir }}">

    <div class="relative w-full sm:max-w-sm">
        <i class="ri-search-line absolute top-1/2 -translate-y-1/2 inset-s-3 text-slate-400"></i>
        <input type="search" name="q" value="{{ $search }}" data-autosubmit placeholder="{{ $placeholder ?? 'Cari nama...' }}"
               class="form-input w-full ps-9 py-2 px-3 h-10 text-sm rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0">
    </div>

    <label class="inline-flex items-center gap-2 text-sm text-slate-500">
        Tampilkan
        <select name="per_page" data-autosubmit-change data-combobox data-cb-align="end" class="form-select h-10 py-1 ps-3 pe-8 text-sm rounded-lg border border-gray-200 focus:border-primary focus:ring-0 text-slate-700">
            @foreach ([10, 25, 50, 100] as $n)
                <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>
            @endforeach
        </select>
        baris
    </label>
    </div>

    @isset($filtersView)
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
            <span class="inline-flex items-center gap-1 text-sm font-semibold text-slate-500 me-1"><i class="ri-filter-3-line text-base"></i>Filter</span>
            @include($filtersView)
        </div>
    @endisset
</form>
