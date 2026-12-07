@extends('layouts.app')

@php
    $editing = $item->exists;
    $input = 'form-input mt-2 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
@endphp

@section('title', ($editing ? 'Ubah ' : 'Tambah ').$singular)
@section('heading', '')

@section('content')
<div class="max-w-2xl">
    <a href="{{ route($routeBase.'.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary mb-3"><i class="ri-arrow-left-line"></i>Kembali ke {{ strtolower($plural) }}</a>
    <h4 class="text-2xl font-bold mb-6">{{ $editing ? 'Ubah' : 'Tambah' }} {{ strtolower($singular) }}</h4>

    <form method="POST" action="{{ $editing ? route($routeBase.'.update', $item->id) : route($routeBase.'.store') }}"
          class="rounded-xl bg-white border border-gray-100 shadow-sm p-6 space-y-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        @foreach ($fields as $field)
            @php [$name, $label, $type] = $field; $options = $field[3] ?? []; @endphp
            <div>
                @if ($type === 'checkbox')
                    <label class="inline-flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="{{ $name }}" value="1" class="size-5 accent-primary rounded"
                               @checked(old($name, $item->{$name}))>
                        <span class="font-semibold">{{ $label }}</span>
                    </label>
                @else
                    <label for="{{ $name }}" class="font-semibold">{{ $label }}</label>
                    @if ($type === 'select')
                        <select id="{{ $name }}" name="{{ $name }}" class="{{ $input }}">
                            @foreach ($options as $option)
                                <option value="{{ $option }}" @selected(old($name, $item->{$name}) === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    @elseif ($type === 'textarea')
                        <textarea id="{{ $name }}" name="{{ $name }}" rows="3" class="{{ $input }}">{{ old($name, $item->{$name}) }}</textarea>
                    @else
                        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type === 'number' ? 'number' : 'text' }}" @if ($type === 'number') min="1" @endif value="{{ old($name, $item->{$name}) }}"
                               class="{{ $input }}" @if ($loop->first) autofocus @endif>
                    @endif
                @endif
                @error($name)<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>
        @endforeach

        <div class="flex gap-3 pt-2">
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-5 py-2 font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-save-line"></i>Simpan</button>
            <a href="{{ route($routeBase.'.index') }}" class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</a>
        </div>
    </form>
</div>
@endsection
