@extends('layouts.app')

@section('title', $plural)
@section('heading', '')

@section('content')
@php
    $btn = 'inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold duration-200';
@endphp

<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">{{ $plural }}</h4>
        <p class="text-slate-500 mt-1 mb-0">{{ number_format($rows->total(), 0, ',', '.') }} data</p>
    </div>
    <a href="{{ route($routeBase.'.create') }}" class="{{ $btn }} bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Tambah {{ strtolower($singular) }}</a>
</div>

<div class="rounded-xl bg-white border border-gray-100 shadow-sm">
    <form method="GET" class="p-4 border-b border-gray-100">
        <div class="relative max-w-sm">
            <i class="ri-search-line absolute top-1/2 -translate-y-1/2 inset-s-3 text-slate-400"></i>
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama..."
                   class="form-input w-full ps-9 py-2 px-3 h-10 rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0">
        </div>
    </form>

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
                        @foreach ($columns as [$label])
                            <th class="text-start font-semibold py-3 px-4">{{ $label }}</th>
                        @endforeach
                        <th class="text-end font-semibold py-3 px-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60">
                            @foreach ($columns as $i => [$label, $value])
                                @php $text = $value($row); @endphp
                                <td class="py-3 px-4 {{ $i === 0 ? 'font-semibold' : 'text-slate-600' }}">
                                    @if ($text === 'Aktif')
                                        <span class="text-xs font-semibold rounded-full px-2.5 py-1 bg-emerald-50 text-emerald-600">Aktif</span>
                                    @elseif ($text === 'Nonaktif')
                                        <span class="text-xs font-semibold rounded-full px-2.5 py-1 bg-gray-100 text-slate-500">Nonaktif</span>
                                    @else
                                        {{ $text }}
                                    @endif
                                </td>
                            @endforeach
                            <td class="py-3 px-4">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route($routeBase.'.edit', $row->id) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-edit-line"></i>Ubah</a>
                                    <form method="POST" action="{{ route($routeBase.'.destroy', $row->id) }}"
                                          onsubmit="return confirm('Hapus {{ addslashes($row->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-rose-50 text-rose-600 hover:bg-rose-100"><i class="ri-delete-bin-line"></i>Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($rows->hasPages())
            <div class="p-4 border-t border-gray-100">{{ $rows->links() }}</div>
        @endif
    @endif
</div>
@endsection
