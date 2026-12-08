@php $sel = 'form-input w-full py-2 px-3 h-10 text-sm bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0'; @endphp
<div class="w-56">
    <select name="status" data-combobox data-autosubmit-change aria-label="Status tagihan" class="{{ $sel }}">
        <option value="all" @selected($status === 'all')>Semua tagihan</option>
        <option value="overdue" @selected($status === 'overdue')>Ada yang lewat tempo</option>
        <option value="soon" @selected($status === 'soon')>Jatuh tempo 7 hari ini</option>
        <option value="current" @selected($status === 'current')>Belum ada yang telat</option>
    </select>
</div>
@if ($status !== 'all')
    <a href="{{ route('receivables.index', array_filter(['q' => $search, 'sort' => $sort, 'dir' => $dir, 'per_page' => $perPage])) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline"><i class="ri-close-line"></i>Reset filter</a>
@endif
