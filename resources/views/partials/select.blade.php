{{--
    Pilihan (select). Semua select berupa dropdown dengan pencarian (public/assets/js/combobox.js), berapa pun jumlah opsinya,
    dan bisa menambah opsi baru bila tidak ada (selama $create diisi).

    Variabel: $id, $name, $options (daftar nilai, atau [nilai => teks]; kunci '' = pilihan kosong), $selected, $class,
    opsional: $create (alamat POST untuk membuat opsi di server, atau 'local' = opsi baru hanya berupa teks), $createLabel, $createField.
--}}
@php
    $options = array_is_list($options) ? array_combine($options, $options) : $options;
    $selected = (string) ($selected ?? '');
    $create = $create ?? null;
@endphp
<select id="{{ $id }}" name="{{ $name }}" class="{{ $class }}"
        data-combobox @if ($create) data-create="{{ $create }}" data-create-label="{{ $createLabel ?? 'opsi' }}" data-create-field="{{ $createField ?? 'name' }}" @endif>
    @foreach ($options as $value => $text)
        <option value="{{ $value }}" @selected((string) $value === $selected)>{{ $text }}</option>
    @endforeach
</select>
