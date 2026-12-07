@php
    $editing = $item->exists;
    $input = 'form-input mt-2 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
    $title = ($editing ? 'Ubah ' : 'Tambah ').strtolower($singular);
@endphp
<div data-modal-size="{{ $modalSize }}">
    @if ($modal)
        <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
            <h4 class="text-xl font-bold m-0">{{ $title }}</h4>
            <button type="button" data-modal-close class="size-8 rounded-lg text-slate-400 hover:bg-gray-100 hover:text-slate-600 inline-flex items-center justify-center" aria-label="Tutup"><i class="ri-close-line text-xl"></i></button>
        </div>
    @endif

    <form method="POST" action="{{ $editing ? route($routeBase.'.update', $item->id) : route($routeBase.'.store') }}" data-ajax-form class="p-6">
        @csrf
        @if ($editing) @method('PUT') @endif

        <p data-form-error class="rounded-md bg-red-50 text-red-700 px-4 py-3 text-sm empty:hidden mb-5"></p>

        <div class="grid md:grid-cols-2 gap-5">
        @foreach ($fields as $field)
            @php [$name, $label, $type] = $field; $options = $field[3] ?? []; $span = ($field[4] ?? null) === 'half' ? '' : 'md:col-span-2'; $placeholder = $field[5] ?? ''; $create = $field[6] ?? null; @endphp

            @if ($type === 'section')
                <h6 class="md:col-span-2 font-bold text-base m-0 pt-2 border-t border-gray-100">{{ $label }}</h6>
                @continue
            @endif

            <div class="{{ $span }}">
                @if ($type === 'checkbox')
                    <label class="inline-flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="{{ $name }}" value="1" class="size-5 accent-primary rounded"
                               @checked(old($name, $item->{$name}))>
                        <span class="font-semibold">{{ $label }}</span>
                    </label>
                @elseif ($type === 'map')
                    @include('master._map', ['item' => $item, 'input' => $input])
                @else
                    <label for="{{ $name }}" class="font-semibold">{{ $label }}</label>
                    @if ($type === 'select')
                        @include('partials.select', ['id' => $name, 'name' => $name, 'options' => $options, 'selected' => old($name, $item->{$name}), 'class' => $input, 'create' => $create, 'createLabel' => strtolower(trim(\Illuminate\Support\Str::before($label, ' (')))])
                    @elseif ($type === 'textarea')
                        <textarea id="{{ $name }}" name="{{ $name }}" rows="3" class="{{ $input }}">{{ old($name, $item->{$name}) }}</textarea>
                    @else
                        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type === 'number' ? 'number' : 'text' }}" @if ($type === 'number') min="{{ in_array($name, ['payment_term_days', 'credit_limit'], true) ? 0 : 1 }}" @endif value="{{ old($name, $item->{$name}) }}" @if ($placeholder !== '') placeholder="{{ $placeholder }}" @endif
                               class="{{ $input }}" @if ($loop->first) autofocus @endif>
                    @endif
                @endif
                @unless ($type === 'map')
                    <p data-error-for="{{ $name }}" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first($name) }}</p>
                @endunless
            </div>
        @endforeach
        </div>

        <div class="flex justify-end gap-3 pt-6">
            @if ($modal)
                <button type="button" data-modal-close class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</button>
            @else
                <a href="{{ route($routeBase.'.index') }}" class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</a>
            @endif
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-5 py-2 font-semibold bg-primary hover:bg-primary-700 text-white disabled:opacity-60"><i class="ri-save-line"></i>Simpan</button>
        </div>
    </form>
</div>
