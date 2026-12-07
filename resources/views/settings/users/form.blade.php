@extends('layouts.app')

@php
    $editing = $user->exists;
    $input = 'form-input mt-2 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
@endphp

@section('title', $editing ? 'Ubah pengguna' : 'Tambah pengguna')
@section('heading', '')

@section('content')
<div class="max-w-2xl">
    <a href="{{ route('settings.users.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary mb-3"><i class="ri-arrow-left-line"></i>Kembali ke pengguna</a>
    <h4 class="text-2xl font-bold mb-6">{{ $editing ? 'Ubah pengguna' : 'Tambah pengguna' }}</h4>

    <form method="POST" action="{{ $editing ? route('settings.users.update', $user->id) : route('settings.users.store') }}"
          class="rounded-xl bg-white border border-gray-100 shadow-sm p-6 space-y-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div>
            <label for="name" class="font-semibold">Nama</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" class="{{ $input }}" autofocus>
            @error('name')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="email" class="font-semibold">Email (untuk masuk)</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" class="{{ $input }}">
            @error('email')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="role_id" class="font-semibold">Peran</label>
            <select id="role_id" name="role_id" class="{{ $input }}">
                <option value="">Pilih peran...</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->id }}" @selected((int) old('role_id', $user->role_id) === $role->id)>{{ $role->name }}{{ $role->is_owner ? ' (akses penuh)' : '' }}</option>
                @endforeach
            </select>
            @error('role_id')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div class="grid md:grid-cols-2 gap-5">
            <div>
                <label for="password" class="font-semibold">Kata sandi {{ $editing ? '(kosongkan bila tidak diganti)' : '' }}</label>
                <input id="password" name="password" type="password" autocomplete="new-password" class="{{ $input }}">
                @error('password')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="font-semibold">Ulangi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="{{ $input }}">
            </div>
        </div>

        <label class="inline-flex items-center gap-3 cursor-pointer">
            <input type="checkbox" name="is_active" value="1" class="size-5 accent-primary rounded" @checked(old('is_active', $user->is_active))>
            <span class="font-semibold">Akun aktif (bisa masuk)</span>
        </label>

        <div class="flex gap-3 pt-2">
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-5 py-2 font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-save-line"></i>Simpan</button>
            <a href="{{ route('settings.users.index') }}" class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</a>
        </div>
    </form>
</div>
@endsection
