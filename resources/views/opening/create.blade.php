@extends('layouts.app')

@section('title', 'Tambah saldo awal')
@section('heading', '')

@section('content')
<div class="max-w-4xl">
    <a href="{{ route('opening.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary mb-3"><i class="ri-arrow-left-line"></i>Kembali ke saldo awal</a>
    <h4 class="text-2xl font-bold mb-6">Tambah saldo awal</h4>
    <div class="rounded-xl bg-white border border-gray-100 shadow-sm">@include('opening._form')</div>
</div>
@endsection
