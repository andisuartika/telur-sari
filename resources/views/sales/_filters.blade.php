@php $sel = 'form-input w-full py-2 px-3 h-10 text-sm bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0'; @endphp
<div class="w-48">
    <select name="status" data-combobox data-autosubmit-change class="{{ $sel }}">
        <option value="all" @selected($status === 'all')>Semua status</option>
        <option value="unpaid" @selected($status === 'unpaid')>Belum dibayar</option>
        <option value="partial" @selected($status === 'partial')>Dibayar sebagian</option>
        <option value="paid" @selected($status === 'paid')>Lunas</option>
        <option value="overdue" @selected($status === 'overdue')>Lewat tempo</option>
        <option value="void" @selected($status === 'void')>Dibatalkan</option>
    </select>
</div>
<div class="inline-flex items-center h-10 rounded-lg border border-gray-200 bg-white text-sm text-slate-400 focus-within:border-primary overflow-hidden">
    <input type="date" name="from" value="{{ $from }}" aria-label="Dari tanggal" title="Dari tanggal" data-autosubmit-change class="border-0 bg-transparent h-full py-1 px-3 w-[9.5rem] text-sm focus:ring-0 {{ $from ? 'text-slate-700' : 'text-slate-400' }}">
    <span class="select-none">–</span>
    <input type="date" name="to" value="{{ $to }}" aria-label="Sampai tanggal" title="Sampai tanggal" data-autosubmit-change class="border-0 bg-transparent h-full py-1 px-3 w-[9.5rem] text-sm focus:ring-0 {{ $to ? 'text-slate-700' : 'text-slate-400' }}">
</div>
@if ($status !== 'all' || $from || $to)
    <a href="{{ route('sales.index', array_filter(['q' => $search, 'sort' => $sort, 'dir' => $dir, 'per_page' => $perPage])) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline"><i class="ri-close-line"></i>Reset filter</a>
@endif
