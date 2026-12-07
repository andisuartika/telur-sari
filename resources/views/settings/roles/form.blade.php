@extends('layouts.app')

@php
    $editing = $role->exists;
    $selected = old('permissions', $role->permissions ?? []);
    $input = 'form-input mt-2 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
@endphp

@section('title', $editing ? 'Atur peran' : 'Tambah peran')
@section('heading', '')

@section('content')
<div class="max-w-4xl">
    <a href="{{ route('settings.roles.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary mb-3"><i class="ri-arrow-left-line"></i>Kembali ke peran</a>
    <h4 class="text-2xl font-bold mb-6">{{ $editing ? 'Atur peran '.$role->name : 'Tambah peran' }}</h4>

    <form method="POST" action="{{ $editing ? route('settings.roles.update', $role->id) : route('settings.roles.store') }}" class="space-y-6">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="rounded-xl bg-white border border-gray-100 shadow-sm p-6 grid md:grid-cols-2 gap-5">
            <div>
                <label for="name" class="font-semibold">Nama peran</label>
                <input id="name" name="name" type="text" value="{{ old('name', $role->name) }}" class="{{ $input }}" autofocus>
                @error('name')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="description" class="font-semibold">Deskripsi (opsional)</label>
                <input id="description" name="description" type="text" value="{{ old('description', $role->description) }}" class="{{ $input }}">
                @error('description')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <h6 class="font-bold text-lg mb-1">Izin</h6>
            <p class="text-slate-500 text-sm mb-4">Mencentang aksi (buat, batalkan, dst.) otomatis menyertakan izin "lihat" di modul yang sama.</p>
            @error('permissions')<p class="mb-3 text-sm text-rose-600">{{ $message }}</p>@enderror

            <div class="grid md:grid-cols-2 gap-5">
                @foreach ($modules as $module => $def)
                    <fieldset class="rounded-xl bg-white border border-gray-100 shadow-sm p-5" data-module>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <legend class="font-bold m-0 p-0 text-base w-auto">{{ $def['label'] }}</legend>
                            <button type="button" data-toggle-all class="text-xs font-semibold text-primary hover:underline">Pilih semua</button>
                        </div>
                        <div class="space-y-2.5">
                            @foreach ($def['actions'] as $action => $label)
                                <label class="flex items-center gap-3 cursor-pointer">
                                    <input type="checkbox" name="permissions[]" value="{{ $module }}.{{ $action }}" class="size-5 accent-primary rounded"
                                           @checked(in_array("{$module}.{$action}", $selected, true))>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-5 py-2 font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-save-line"></i>Simpan</button>
            <a href="{{ route('settings.roles.index') }}" class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-module]').forEach((box) => {
        box.querySelector('[data-toggle-all]').addEventListener('click', () => {
            const boxes = box.querySelectorAll('input[type=checkbox]');
            const allOn = [...boxes].every((b) => b.checked);
            boxes.forEach((b) => (b.checked = !allOn));
        });
    });
</script>
@endpush
