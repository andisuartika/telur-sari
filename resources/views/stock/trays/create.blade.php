@extends('layouts.app')

@section('title', 'Catat krat')
@section('heading', '')

@section('content')
<div class="max-w-xl">
    <a href="{{ route('trays.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary mb-3"><i class="ri-arrow-left-line"></i>Kembali</a>
    <h4 class="text-2xl font-bold mb-1">Catat krat</h4>
    <p class="text-slate-500 mb-6">Krat yang keluar/kembali di luar nota, atau saldo awal krat pelanggan.</p>

    <div class="rounded-xl bg-white border border-gray-100 shadow-sm">@include('stock.trays._form')</div>
</div>
@endsection
