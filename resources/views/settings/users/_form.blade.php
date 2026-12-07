@php
    $editing = $user->exists;
    $input = 'form-input mt-2 w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-primary focus:ring-0';
@endphp
<div data-modal-size="lg">
    @if ($modal)
        <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
            <h4 class="text-xl font-bold m-0">{{ $editing ? 'Ubah pengguna' : 'Tambah pengguna' }}</h4>
            <button type="button" data-modal-close class="size-8 rounded-lg text-slate-400 hover:bg-gray-100 hover:text-slate-600 inline-flex items-center justify-center" aria-label="Tutup"><i class="ri-close-line text-xl"></i></button>
        </div>
    @endif

    <form method="POST" action="{{ $editing ? route('settings.users.update', $user->id) : route('settings.users.store') }}" data-ajax-form class="p-6 space-y-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        <p data-form-error class="rounded-md bg-red-50 text-red-700 px-4 py-3 text-sm empty:hidden"></p>

        <div>
            <label for="name" class="font-semibold">Nama</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" class="{{ $input }}" autofocus>
            <p data-error-for="name" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('name') }}</p>
        </div>

        <div>
            <label for="email" class="font-semibold">Email (untuk masuk)</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" class="{{ $input }}">
            <p data-error-for="email" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('email') }}</p>
        </div>

        <div>
            <label for="role_id" class="font-semibold">Peran</label>
            @include('partials.select', [
                'id' => 'role_id',
                'name' => 'role_id',
                'options' => ['' => 'Pilih peran...'] + $roles->mapWithKeys(fn ($r) => [$r->id => $r->name.($r->is_owner ? ' (akses penuh)' : '')])->all(),
                'selected' => old('role_id', $user->role_id),
                'class' => $input,
                'create' => auth()->user()->can('roles.manage') ? route('settings.roles.quick') : null,
                'createLabel' => 'peran',
            ])
            <p data-error-for="role_id" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('role_id') }}</p>
        </div>

        <div class="grid md:grid-cols-2 gap-5">
            <div>
                <label for="password" class="font-semibold">Kata sandi {{ $editing ? '(kosongkan bila tidak diganti)' : '' }}</label>
                <input id="password" name="password" type="password" autocomplete="new-password" class="{{ $input }}">
                <p data-error-for="password" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('password') }}</p>
            </div>
            <div>
                <label for="password_confirmation" class="font-semibold">Ulangi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="{{ $input }}">
            </div>
        </div>

        <label class="inline-flex items-center gap-3 cursor-pointer">
            <input type="checkbox" name="is_active" value="1" class="size-5 accent-primary rounded" @checked(old('is_active', $user->is_active))>
            <span class="font-semibold">Akun aktif (bisa masuk)</span>
        </label>

        <div class="flex justify-end gap-3 pt-2">
            @if ($modal)
                <button type="button" data-modal-close class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</button>
            @else
                <a href="{{ route('settings.users.index') }}" class="inline-flex items-center rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</a>
            @endif
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-5 py-2 font-semibold bg-primary hover:bg-primary-700 text-white disabled:opacity-60"><i class="ri-save-line"></i>Simpan</button>
        </div>
    </form>
</div>
