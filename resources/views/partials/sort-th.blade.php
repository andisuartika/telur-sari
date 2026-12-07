{{-- Judul kolom yang bisa diurutkan. Variabel: $label, $key, $sort, $dir. --}}
@php
    $active = $sort === $key;
    $next = $active && $dir === 'asc' ? 'desc' : 'asc';
    $icon = ! $active ? 'ri-expand-up-down-line text-slate-300' : ($dir === 'asc' ? 'ri-arrow-up-s-line text-primary' : 'ri-arrow-down-s-line text-primary');
@endphp
<th class="{{ ($align ?? 'start') === 'end' ? 'text-end' : 'text-start' }} font-semibold py-3 px-4 whitespace-nowrap {{ $thClass ?? '' }}" aria-sort="{{ $active ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}">
    <a href="{{ request()->fullUrlWithQuery(['sort' => $key, 'dir' => $next, 'page' => null]) }}" class="inline-flex items-center gap-1 hover:text-primary {{ $active ? 'text-primary' : '' }}">{{ $label }}<i class="{{ $icon }}"></i></a>
</th>
