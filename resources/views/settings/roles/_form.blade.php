@php
    $editing = $role->exists;
    $selected = old('permissions', $role->permissions ?? []);
    $input = 'form-input mt-2 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
@endphp
<div data-modal-size="xl">
    @if ($modal)
        <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
            <h4 class="text-xl font-bold m-0">{{ $editing ? 'Atur peran '.$role->name : 'Tambah peran' }}</h4>
            <button type="button" data-modal-close class="size-8 rounded-lg text-slate-400 hover:bg-gray-100 hover:text-slate-600 inline-flex items-center justify-center" aria-label="Tutup"><i class="ri-close-line text-xl"></i></button>
        </div>
    @endif

    <form method="POST" action="{{ $editing ? route('settings.roles.update', $role->id) : route('settings.roles.store') }}" data-ajax-form class="p-6 space-y-6">
        @csrf
        @if ($editing) @method('PUT') @endif

        <p data-form-error class="rounded-md bg-red-50 text-red-700 px-4 py-3 text-sm empty:hidden"></p>

        <div class="grid md:grid-cols-2 gap-5">
            <div>
                <label for="name" class="font-semibold">Nama peran</label>
                <input id="name" name="name" type="text" value="{{ old('name', $role->name) }}" class="{{ $input }}" autofocus>
                <p data-error-for="name" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('name') }}</p>
            </div>
            <div>
                <label for="description" class="font-semibold">Deskripsi (opsional)</label>
                <input id="description" name="description" type="text" value="{{ old('description', $role->description) }}" class="{{ $input }}">
                <p data-error-for="description" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('description') }}</p>
            </div>
        </div>

        <div>
            <h6 class="font-bold text-lg mb-1">Izin</h6>
            <p class="text-slate-500 text-sm mb-4">Mencentang aksi (buat, batalkan, dst.) otomatis menyertakan izin "lihat" di modul yang sama.</p>
            <p data-error-for="permissions" class="mb-3 text-sm text-rose-600 empty:hidden">{{ $errors->first('permissions') }}</p>

            <div class="grid md:grid-cols-2 gap-4">
                @foreach ($modules as $module => $def)
                    <fieldset class="rounded-xl bg-gray-50/70 border border-gray-100 p-5" data-module>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <legend class="font-bold m-0 p-0 text-base w-auto">{{ $def['label'] }}</legend>
                            <button type="button" data-toggle-all class="text-xs font-semibold text-primary hover:underline">Pilih semua</button>
                        </div>
                        <div class="space-y-2.5">
                            @foreach ($def['actions'] as $action => $label)
                                <label class="flex items-center gap-3 cursor-pointer">
                                    <input type="checkbox" name="permissions[]" value="{{ $module }}.{{ $action }}" class="size-5 accent-primary rounded"
                                           @checked(in_array("{$module}.{$action}", $selected, true))>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>
        </div>

        <div class="flex justify-end gap-3">
            @if ($modal)
                <button type="button" data-modal-close class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</button>
            @else
                <a href="{{ route('settings.roles.index') }}" class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</a>
            @endif
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-5 py-2 font-semibold bg-primary hover:bg-primary-700 text-white disabled:opacity-60"><i class="ri-save-line"></i>Simpan</button>
        </div>
    </form>
</div>
