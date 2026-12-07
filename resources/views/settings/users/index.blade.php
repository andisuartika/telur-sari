@extends('layouts.app')

@section('title', 'Pengguna')
@section('heading', '')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">Pengguna</h4>
        <p class="text-slate-500 mt-1 mb-0">{{ $users->count() }} akun</p>
    </div>
    <a href="{{ route('settings.users.create') }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Tambah pengguna</a>
</div>

<div class="rounded-xl bg-white border border-gray-100 shadow-sm overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                <th class="text-start font-semibold py-3 px-4">Nama</th>
                <th class="text-start font-semibold py-3 px-4">Email</th>
                <th class="text-start font-semibold py-3 px-4">Peran</th>
                <th class="text-start font-semibold py-3 px-4">Status</th>
                <th class="text-end font-semibold py-3 px-4">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($users as $user)
                <tr class="border-t border-gray-100 hover:bg-gray-50/60">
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
                        <a href="{{ route('settings.users.edit', $user->id) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-edit-line"></i>Ubah</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
