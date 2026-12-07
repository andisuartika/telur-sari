@extends('layouts.app')

@section('title', $plural)
@section('heading', '')

@section('content')
@php
    $btn = 'inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold duration-200';
    $canManage = auth()->user()->can('master.manage');
@endphp

<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">{{ $plural }}</h4>
        <p class="text-slate-500 mt-1 mb-0">{{ number_format($rows->total(), 0, ',', '.') }} data</p>
    </div>
    @if ($canManage)
        <a href="{{ route($routeBase.'.create') }}" data-modal-url="{{ route($routeBase.'.create') }}" class="{{ $btn }} bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Tambah {{ strtolower($singular) }}</a>
    @endif
</div>

<div class="rounded-xl bg-white border border-gray-100 shadow-sm">
    @include('partials.table-toolbar')

    @if ($canManage)
        {{-- Muncul saat ada baris terpilih. Kotak centang baris memakai form="bulk-form". --}}
        <form id="bulk-form" method="POST" action="{{ route($routeBase.'.bulk-destroy') }}" data-bulk-bar
              class="hidden flex flex-wrap items-center justify-between gap-3 px-4 py-3 bg-indigo-50 border-b border-indigo-100">
            @csrf
            @method('DELETE')
            <span class="text-sm font-semibold text-primary"><span data-bulk-count>0</span> dipilih</span>
            <span class="flex items-center gap-2">
                <button type="button" data-select-clear class="rounded-lg px-3 py-1.5 text-xs font-semibold bg-white text-slate-600 hover:bg-gray-100">Batal pilih</button>
                <button type="submit" data-confirm="Hapus {n} {{ strtolower($singular) }} terpilih? Yang sudah dipakai transaksi akan dilewati." class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-rose-600 hover:bg-rose-700 text-white"><i class="ri-delete-bin-line"></i>Hapus terpilih</button>
            </span>
        </form>
    @endif

    @if ($rows->isEmpty())
        <div class="text-center text-slate-400 py-14">
            <i class="ri-inbox-line text-4xl"></i>
            <p class="mt-2 mb-0">{{ $search !== '' ? 'Tidak ada hasil untuk "'.$search.'".' : 'Belum ada data.' }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                        @if ($canManage)
                            <th class="w-12 py-3 ps-4 pe-0 text-start align-middle"><input type="checkbox" data-select-all class="size-4 accent-primary rounded" aria-label="Pilih semua"></th>
                        @endif
                        @foreach ($columns as $col)
                            @php [$label, $key] = [$col[0], $col[2] ?? null]; @endphp
                            @if ($key)
                                @include('partials.sort-th', ['label' => $label, 'key' => $key])
                            @else
                                <th class="text-start font-semibold py-3 px-4 whitespace-nowrap">{{ $label }}</th>
                            @endif
                        @endforeach
                        @if ($canManage)
                            <th class="text-end font-semibold py-3 px-4">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60">
                            @if ($canManage)
                                <td class="w-12 ps-4 pe-0 align-middle"><input type="checkbox" form="bulk-form" name="ids[]" value="{{ $row->id }}" data-select-row class="size-4 accent-primary rounded" aria-label="Pilih {{ $row->name }}"></td>
                            @endif
                            @foreach ($columns as $i => [$label, $value])
                                @php $text = $value($row); @endphp
                                <td class="py-3 px-4 {{ $i === 0 ? 'font-semibold' : 'text-slate-600' }}">
                                    @if ($text === 'Aktif')
                                        <span class="text-xs font-semibold rounded-full px-2.5 py-1 bg-emerald-50 text-emerald-600">Aktif</span>
                                    @elseif ($text === 'Nonaktif')
                                        <span class="text-xs font-semibold rounded-full px-2.5 py-1 bg-gray-100 text-slate-500">Nonaktif</span>
                                    @elseif ($i === 0 && Route::has($routeBase.'.show'))
                                        <a href="{{ route($routeBase.'.show', $row->id) }}" class="hover:text-primary">{{ $text }}</a>
                                    @else
                                        {{ $text }}
                                    @endif
                                </td>
                            @endforeach
                            @if ($canManage)
                                <td class="py-3 px-4">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route($routeBase.'.edit', $row->id) }}" data-modal-url="{{ route($routeBase.'.edit', $row->id) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-edit-line"></i>Ubah</a>
                                        <form method="POST" action="{{ route($routeBase.'.destroy', $row->id) }}" data-confirm="Hapus {{ $singular }} &quot;{{ $row->name }}&quot;?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-rose-50 text-rose-600 hover:bg-rose-100"><i class="ri-delete-bin-line"></i>Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 p-4 border-t border-gray-100 text-sm text-slate-500">
            <span>Menampilkan {{ $rows->firstItem() }}–{{ $rows->lastItem() }} dari {{ number_format($rows->total(), 0, ',', '.') }}</span>
            @if ($rows->hasPages())
                <div>{{ $rows->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection

@if (collect($fields)->contains(fn ($f) => $f[2] === 'map'))
    @push('styles')
        <link rel="stylesheet" href="{{ asset('assets/libs/leaflet/leaflet.css') }}">
    @endpush
    @push('scripts')
        <script src="{{ asset('assets/libs/leaflet/leaflet.js') }}"></script>
        <script src="{{ asset('assets/js/map-picker.js') }}?v={{ filemtime(public_path('assets/js/map-picker.js')) }}"></script>
    @endpush
@endif
