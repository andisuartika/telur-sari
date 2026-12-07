@extends('layouts.app')

@section('title', 'Pengguna')
@section('heading', '')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">Pengguna</h4>
        <p class="text-slate-500 mt-1 mb-0">{{ number_format($users->total(), 0, ',', '.') }} akun</p>
    </div>
    <a href="{{ route('settings.users.create') }}" data-modal-url="{{ route('settings.users.create') }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Tambah pengguna</a>
</div>

<div class="rounded-xl bg-white border border-gray-100 shadow-sm">
    @include('partials.table-toolbar', ['search' => $search, 'perPage' => $perPage, 'sort' => $sort, 'dir' => $dir, 'placeholder' => 'Cari nama atau email...'])

    <form id="bulk-form" method="POST" action="{{ route('settings.users.bulk-status') }}" data-bulk-bar
          class="hidden flex flex-wrap items-center justify-between gap-3 px-4 py-3 bg-indigo-50 border-b border-indigo-100">
        @csrf
        <span class="text-sm font-semibold text-primary"><span data-bulk-count>0</span> dipilih</span>
        <span class="flex items-center gap-2">
            <button type="button" data-select-clear class="rounded-lg px-3 py-1.5 text-xs font-semibold bg-white text-slate-600 hover:bg-gray-100">Batal pilih</button>
            <button type="submit" name="status" value="1" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white"><i class="ri-checkbox-circle-line"></i>Aktifkan</button>
            <button type="submit" name="status" value="0" data-confirm="Nonaktifkan {n} akun terpilih? Mereka tidak bisa masuk lagi sampai diaktifkan." data-confirm-label="Nonaktifkan" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-rose-600 hover:bg-rose-700 text-white"><i class="ri-forbid-line"></i>Nonaktifkan</button>
        </span>
    </form>

    @if ($users->isEmpty())
        <div class="text-center text-slate-400 py-14">
            <i class="ri-inbox-line text-4xl"></i>
            <p class="mt-2 mb-0">{{ $search !== '' ? 'Tidak ada hasil untuk "'.$search.'".' : 'Belum ada pengguna.' }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                        <th class="w-12 py-3 ps-4 pe-0 text-start align-middle"><input type="checkbox" data-select-all class="size-4 accent-primary rounded" aria-label="Pilih semua"></th>
                        @include('partials.sort-th', ['label' => 'Nama', 'key' => 'name'])
                        @include('partials.sort-th', ['label' => 'Email', 'key' => 'email'])
                        @include('partials.sort-th', ['label' => 'Peran', 'key' => 'role'])
                        @include('partials.sort-th', ['label' => 'Status', 'key' => 'is_active'])
                        <th class="text-end font-semibold py-3 px-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60">
                            <td class="w-12 ps-4 pe-0 align-middle"><input type="checkbox" form="bulk-form" name="ids[]" value="{{ $user->id }}" data-select-row @disabled($user->is(auth()->user())) class="size-4 accent-primary rounded disabled:opacity-30" aria-label="Pilih {{ $user->name }}"></td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <span class="size-9 rounded-full bg-indigo-50 text-primary font-bold inline-flex items-center justify-center shrink-0">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                    <span class="font-semibold">{{ $user->name }}@if ($user->is(auth()->user())) <span class="text-xs text-slate-400 font-normal">(Anda)</span>@endif</span>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-slate-600">{{ $user->email }}</td>
                            <td class="py-3 px-4">
                                @if ($user->role)
                                    <span class="text-xs font-semibold rounded-full px-2.5 py-1 {{ $user->role->is_owner ? 'bg-amber-50 text-amber-600' : 'bg-indigo-50 text-primary' }}">{{ $user->role->name }}</span>
                                @else
                                    <span class="text-xs text-slate-400">Tanpa peran</span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <span class="text-xs font-semibold rounded-full px-2.5 py-1 {{ $user->is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-gray-100 text-slate-500' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td class="py-3 px-4 text-end">
                                <a href="{{ route('settings.users.edit', $user->id) }}" data-modal-url="{{ route('settings.users.edit', $user->id) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-edit-line"></i>Ubah</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 p-4 border-t border-gray-100 text-sm text-slate-500">
            <span>Menampilkan {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ number_format($users->total(), 0, ',', '.') }}</span>
            @if ($users->hasPages())
                <div>{{ $users->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
