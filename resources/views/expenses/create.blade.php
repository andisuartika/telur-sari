@extends('layouts.app')

@section('title', $expense ? 'Ubah pengeluaran' : 'Catat pengeluaran')
@section('heading', '')

@section('content')
<div class="max-w-xl">
    <a href="{{ route('expenses.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary mb-3"><i class="ri-arrow-left-line"></i>Kembali</a>
    <h4 class="text-2xl font-bold mb-1">{{ $expense ? 'Ubah pengeluaran' : 'Catat pengeluaran' }}</h4>
    <p class="text-slate-500 mb-6">Biaya di luar pembelian barang, mis. bensin, gaji, listrik.</p>

    <div class="rounded-xl bg-white border border-gray-100 shadow-sm">@include('expenses._form')</div>
</div>
@endsection
