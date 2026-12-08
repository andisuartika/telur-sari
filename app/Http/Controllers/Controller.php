<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** Alamat kembali yang aman: hanya di aplikasi ini (diawali satu garis miring). Hasilnya path, bukan URL penuh. */
    protected function returnPath(mixed $value): ?string
    {
        return is_string($value) && preg_match('#^/(?!/)[\w\-/?=&%.]*$#', $value) ? $value : null;
    }

    /** Tanggal Y-m-d dari query string, selain itu diabaikan. */
    protected function dateQuery(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }

    /** Ambil nilai query yang ada di daftar, selain itu pakai bawaan. */
    protected function oneOf(mixed $value, array $allowed, string $default): string
    {
        return in_array($value, $allowed, true) ? $value : $default;
    }

    protected function perPage(mixed $value): int
    {
        return in_array((int) $value, [10, 25, 50, 100], true) ? (int) $value : 10;
    }
}
