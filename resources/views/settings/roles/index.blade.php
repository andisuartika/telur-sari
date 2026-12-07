@extends('layouts.app')

@section('title', 'Peran & Izin')
@section('heading', '')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">Peran &amp; Izin</h4>
        <p class="text-slate-500 mt-1 mb-0">Atur siapa boleh melakukan apa. Setiap pengguna punya satu peran.</p>
    </div>
    <a href="{{ route('settings.roles.create') }}" data-modal-url="{{ route('settings.roles.create') }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Tambah peran</a>
</div>

<div class="rounded-xl bg-white border border-gray-100 shadow-sm">
    @include('partials.table-toolbar', ['search' => $search, 'perPage' => $perPage, 'sort' => $sort, 'dir' => $dir, 'placeholder' => 'Cari peran...'])

    <form id="bulk-form" method="POST" action="{{ route('settings.roles.bulk-destroy') }}" data-bulk-bar
          class="hidden flex flex-wrap items-center justify-between gap-3 px-4 py-3 bg-indigo-50 border-b border-indigo-100">
        @csrf
        @method('DELETE')
        <span class="text-sm font-semibold text-primary"><span data-bulk-count>0</span> dipilih</span>
        <span class="flex items-center gap-2">
            <button type="button" data-select-clear class="rounded-lg px-3 py-1.5 text-xs font-semibold bg-white text-slate-600 hover:bg-gray-100">Batal pilih</button>
            <button type="submit" data-confirm="Hapus {n} peran terpilih? Peran yang masih dipakai pengguna akan dilewati." class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-rose-600 hover:bg-rose-700 text-white"><i class="ri-delete-bin-line"></i>Hapus terpilih</button>
        </span>
    </form>

    @if ($roles->isEmpty())
        <div class="text-center text-slate-400 py-14">
            <i class="ri-inbox-line text-4xl"></i>
            <p class="mt-2 mb-0">{{ $search !== '' ? 'Tidak ada hasil untuk "'.$search.'".' : 'Belum ada peran.' }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                        <th class="w-12 py-3 ps-4 pe-0 text-start align-middle"><input type="checkbox" data-select-all class="size-4 accent-primary rounded" aria-label="Pilih semua"></th>
                        @include('partials.sort-th', ['label' => 'Peran', 'key' => 'name'])
                        <th class="text-start font-semibold py-3 px-4 whitespace-nowrap">Izin</th>
                        @include('partials.sort-th', ['label' => 'Pengguna', 'key' => 'users_count'])
                        <th class="text-end font-semibold py-3 px-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($roles as $role)
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60">
                            <td class="w-12 ps-4 pe-0 align-middle"><input type="checkbox" form="bulk-form" name="ids[]" value="{{ $role->id }}" data-select-row @disabled($role->isLocked()) class="size-4 accent-primary rounded disabled:opacity-30" aria-label="Pilih {{ $role->name }}"></td>
                            <td class="py-3 px-4">
                                <p class="font-semibold m-0">{{ $role->name }}</p>
                                <p class="text-slate-400 text-xs m-0">{{ $role->description ?: 'Tanpa deskripsi' }}</p>
                            </td>
                            <td class="py-3 px-4">
                                @if ($role->is_owner)
                                    <span class="text-xs font-semibold rounded-full px-2.5 py-1 bg-amber-50 text-amber-600">Akses penuh</span>
                                @else
                                    <span class="text-xs font-semibold rounded-full px-2.5 py-1 bg-indigo-50 text-primary">{{ count($role->permissions ?? []) }}/{{ $total }} izin</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-600">{{ $role->users_count }} pengguna</td>
                            <td class="py-3 px-4">
                                @if ($role->isLocked())
                                    <p class="text-xs text-slate-400 text-end m-0">Peran bawaan, tidak bisa diubah</p>
                                @else
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('settings.roles.edit', $role->id) }}" data-modal-url="{{ route('settings.roles.edit', $role->id) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-edit-line"></i>Atur izin</a>
                                        <form method="POST" action="{{ route('settings.roles.destroy', $role->id) }}" data-confirm="Hapus peran &quot;{{ $role->name }}&quot;?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-rose-50 text-rose-600 hover:bg-rose-100"><i class="ri-delete-bin-line"></i>Hapus</button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 p-4 border-t border-gray-100 text-sm text-slate-500">
            <span>Menampilkan {{ $roles->firstItem() }}–{{ $roles->lastItem() }} dari {{ number_format($roles->total(), 0, ',', '.') }}</span>
            @if ($roles->hasPages())
                <div>{{ $roles->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
