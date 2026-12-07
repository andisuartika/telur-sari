@extends('layouts.app')

@section('title', $user->exists ? 'Ubah pengguna' : 'Tambah pengguna')
@section('heading', '')

@section('content')
<div class="max-w-2xl">
    <a href="{{ route('settings.users.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary mb-3"><i class="ri-arrow-left-line"></i>Kembali ke pengguna</a>
    <h4 class="text-2xl font-bold mb-6">{{ $user->exists ? 'Ubah pengguna' : 'Tambah pengguna' }}</h4>
    <div class="rounded-xl bg-white border border-gray-100 shadow-sm">@include('settings.users._form')</div>
</div>
@endsection
