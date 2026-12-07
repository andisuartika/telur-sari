@extends('layouts.app')

@section('title', ($purchase ?? null) ? 'Ubah pembelian' : 'Catat pembelian')
@section('heading', '')

@section('content')
<div class="max-w-6xl">
    <a href="{{ ($purchase ?? null) ? route('purchases.show', $purchase->id) : route('purchases.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary mb-3"><i class="ri-arrow-left-line"></i>Kembali</a>
    <h4 class="text-2xl font-bold mb-1">{{ ($purchase ?? null) ? 'Ubah pembelian' : 'Catat pembelian' }}</h4>
    <p class="text-slate-500 mb-6">Setiap barang yang dibeli menjadi satu batch stok dengan harga modalnya sendiri. Pembelian selalu dianggap lunas.</p>

    <div class="rounded-xl bg-white border border-gray-100 shadow-sm">@include('purchases._form')</div>
</div>
@endsection
