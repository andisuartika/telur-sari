@extends('layouts.app')

@section('title', ($item->exists ? 'Ubah ' : 'Tambah ').$singular)
@section('heading', '')

@section('content')
<div class="max-w-xl">
    <a href="{{ route($routeBase.'.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary mb-3"><i class="ri-arrow-left-line"></i>Kembali ke {{ strtolower($plural) }}</a>
    <h4 class="text-2xl font-bold mb-6">{{ $item->exists ? 'Ubah' : 'Tambah' }} {{ strtolower($singular) }}</h4>

    <div class="rounded-xl bg-white border border-gray-100 shadow-sm">
        @include('master._form')
    </div>
</div>
@endsection
