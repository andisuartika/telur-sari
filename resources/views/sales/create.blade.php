@extends('layouts.app')

@section('title', 'Buat penjualan')
@section('heading', '')

@section('content')
<div class="max-w-6xl">
    <a href="{{ route('sales.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary mb-3"><i class="ri-arrow-left-line"></i>Kembali</a>
    <h4 class="text-2xl font-bold mb-1">Buat penjualan</h4>
    <p class="text-slate-500 mb-6">Pilih batch di tiap baris. Stok dan modal dihitung dari batch itu.</p>

    <div class="rounded-xl bg-white border border-gray-100 shadow-sm">@include('sales._form')</div>
</div>
@endsection
