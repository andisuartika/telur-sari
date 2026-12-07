@extends('layouts.app')

@section('title', 'Peran & Izin')
@section('heading', '')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">Peran &amp; Izin</h4>
        <p class="text-slate-500 mt-1 mb-0">Atur siapa boleh melakukan apa. Setiap pengguna punya satu peran.</p>
    </div>
    <a href="{{ route('settings.roles.create') }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Tambah peran</a>
</div>

<div class="grid xl:grid-cols-3 md:grid-cols-2 gap-5">
    @foreach ($roles as $role)
        <div class="rounded-xl bg-white border border-gray-100 shadow-sm p-5 flex flex-col">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-bold text-lg m-0 truncate">{{ $role->name }}</p>
                    <p class="text-slate-400 text-sm m-0">{{ $role->description ?: 'Tanpa deskripsi' }}</p>
                </div>
                @if ($role->is_owner)
                    <span class="shrink-0 text-xs font-semibold rounded-full px-2.5 py-1 bg-amber-50 text-amber-600">Akses penuh</span>
                @else
                    <span class="shrink-0 text-xs font-semibold rounded-full px-2.5 py-1 bg-indigo-50 text-primary">{{ count($role->permissions ?? []) }}/{{ $total }} izin</span>
                @endif
            </div>

            <p class="text-sm text-slate-500 mt-4 mb-0"><i class="ri-user-line me-1"></i>{{ $role->users_count }} pengguna</p>

            <div class="flex gap-2 mt-4 pt-4 border-t border-gray-100">
                @if ($role->isLocked())
                    <span class="text-xs text-slate-400">Peran bawaan, tidak bisa diubah.</span>
                @else
                    <a href="{{ route('settings.roles.edit', $role->id) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-edit-line"></i>Atur izin</a>
                    <form method="POST" action="{{ route('settings.roles.destroy', $role->id) }}" onsubmit="return confirm('Hapus peran {{ addslashes($role->name) }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-rose-50 text-rose-600 hover:bg-rose-100"><i class="ri-delete-bin-line"></i>Hapus</button>
                    </form>
                @endif
            </div>
        </div>
    @endforeach
</div>
@endsection
