@php $sel = 'form-input w-full py-2 px-3 h-10 text-sm bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0'; @endphp
<div class="w-52">
    <select name="category" data-combobox data-autosubmit-change aria-label="Kategori" class="{{ $sel }}">
        <option value="">Semua kategori</option>
        @foreach ($categories as $c)
            <option value="{{ $c }}" @selected($category === $c)>{{ $c }}</option>
        @endforeach
    </select>
</div>
<div class="w-44">
    <select name="status" data-combobox data-autosubmit-change aria-label="Status" class="{{ $sel }}">
        <option value="active" @selected($status === 'active')>Aktif</option>
        <option value="void" @selected($status === 'void')>Dibatalkan</option>
        <option value="all" @selected($status === 'all')>Semua</option>
    </select>
</div>
<div class="inline-flex items-center h-10 rounded-lg border border-gray-200 bg-white text-sm text-slate-400 focus-within:border-primary overflow-hidden">
    <input type="date" name="from" value="{{ $from }}" aria-label="Dari tanggal" title="Dari tanggal" data-autosubmit-change class="border-0 bg-transparent h-full py-1 px-3 w-[9.5rem] text-sm focus:ring-0 {{ $from ? 'text-slate-700' : 'text-slate-400' }}">
    <span class="select-none">–</span>
    <input type="date" name="to" value="{{ $to }}" aria-label="Sampai tanggal" title="Sampai tanggal" data-autosubmit-change class="border-0 bg-transparent h-full py-1 px-3 w-[9.5rem] text-sm focus:ring-0 {{ $to ? 'text-slate-700' : 'text-slate-400' }}">
</div>
@if ($category !== '' || $status !== 'active' || $from || $to)
    <a href="{{ route('expenses.index', array_filter(['q' => $search, 'sort' => $sort, 'dir' => $dir, 'per_page' => $perPage])) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline"><i class="ri-close-line"></i>Reset filter</a>
@endif
