@php $sel = 'form-input w-full py-2 px-3 h-10 text-sm bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0'; @endphp
<div class="w-56">
    <select name="show" data-combobox data-autosubmit-change class="{{ $sel }}">
        <option value="holding" @selected($show === 'holding')>Yang memegang krat</option>
        <option value="all" @selected($show === 'all')>Semua pelanggan</option>
    </select>
</div>
