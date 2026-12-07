<div class="flex flex-wrap items-center gap-2">
    <div class="w-44">
        <select name="status" data-combobox data-autosubmit-change class="form-input w-full py-2 px-3 h-10 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0">
            <option value="all" @selected($status === 'all')>Semua status</option>
            <option value="active" @selected($status === 'active')>Aktif</option>
            <option value="voided" @selected($status === 'voided')>Dibatalkan</option>
        </select>
    </div>
    <label class="inline-flex items-center gap-2 text-sm text-slate-500">
        Dari
        <input type="date" name="from" value="{{ $from }}" data-autosubmit-change class="form-input h-10 py-1 px-3 rounded-lg border border-gray-200 focus:border-primary focus:ring-0 text-slate-700">
    </label>
    <label class="inline-flex items-center gap-2 text-sm text-slate-500">
        sampai
        <input type="date" name="to" value="{{ $to }}" data-autosubmit-change class="form-input h-10 py-1 px-3 rounded-lg border border-gray-200 focus:border-primary focus:ring-0 text-slate-700">
    </label>
    @if ($status !== 'all' || $from || $to)
        <a href="{{ route('purchases.index', array_filter(['q' => $search, 'sort' => $sort, 'dir' => $dir, 'per_page' => $perPage])) }}" class="text-sm font-semibold text-primary hover:underline">Reset filter</a>
    @endif
</div>
