@extends('layouts.app')

@section('title', $role->exists ? 'Atur peran' : 'Tambah peran')
@section('heading', '')

@section('content')
<div class="max-w-4xl">
    <a href="{{ route('settings.roles.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary mb-3"><i class="ri-arrow-left-line"></i>Kembali ke peran</a>
    <h4 class="text-2xl font-bold mb-6">{{ $role->exists ? 'Atur peran '.$role->name : 'Tambah peran' }}</h4>
    <div class="rounded-xl bg-white border border-gray-100 shadow-sm">@include('settings.roles._form')</div>
</div>
@endsection
