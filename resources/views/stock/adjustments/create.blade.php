@extends('layouts.app')

@section('title', 'Penyesuaian stok')
@section('heading', '')

@section('content')
<div class="max-w-3xl">
    <a href="{{ route('stock.adjustments.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary mb-3"><i class="ri-arrow-left-line"></i>Kembali</a>
    <h4 class="text-2xl font-bold mb-1">Penyesuaian stok</h4>
    <p class="text-slate-500 mb-6">Telur retak/busuk mengurangi stok dan dicatat sebagai kerugian.</p>

    <div class="rounded-xl bg-white border border-gray-100 shadow-sm">@include('stock.adjustments._form')</div>
</div>
@endsection
