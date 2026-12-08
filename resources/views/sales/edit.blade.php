@extends('layouts.app')

@section('title', 'Ubah nota '.$sale->number)
@section('heading', '')

@section('content')
<div class="max-w-6xl">
    <a href="{{ route('sales.show', $sale->id) }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary mb-3"><i class="ri-arrow-left-line"></i>Kembali</a>
    <h4 class="text-2xl font-bold mb-1">Ubah nota {{ $sale->number }}</h4>
    <p class="text-slate-500 mb-6">Stok dari isi nota lama dikembalikan dulu, lalu diambil lagi sesuai isi baru.</p>

    <div class="rounded-xl bg-white border border-gray-100 shadow-sm">@include('sales._form')</div>
</div>
@endsection
