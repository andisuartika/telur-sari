<?php

namespace App\Http\Controllers\Master;

use App\Http\Requests\Master\UnitRequest;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UnitController extends MasterController
{
    protected function model(): string
    {
        return Unit::class;
    }

    protected function requestClass(): string
    {
        return UnitRequest::class;
    }

    protected function routeBase(): string
    {
        return 'master.units';
    }

    protected function plural(): string
    {
        return 'Satuan';
    }

    protected function singular(): string
    {
        return 'Satuan';
    }

    protected function fields(): array
    {
        return [
            ['name', 'Nama satuan (mis. butir, kerat, kg, karung)', 'text'],
            ['is_active', 'Aktif (bisa dipilih di form produk)', 'checkbox'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['Nama', fn (Unit $e) => $e->name, 'name'],
            ['Dipakai produk', fn (Unit $e) => $e->productCount().' produk'],
            ['Status', fn (Unit $e) => $e->is_active ? 'Aktif' : 'Nonaktif', 'is_active'],
        ];
    }

    /** Tambah satuan dari dropdown di form produk. Mengembalikan opsi baru untuk dipilih langsung. */
    public function quick(Request $request): JsonResponse
    {
        $name = trim((string) $request->input('name'));

        $request->merge(['name' => $name]);
        $request->validate([
            'name' => ['required', 'string', 'max:20', fn ($attr, $value, $fail) => Unit::whereRaw('lower(name) = ?', [mb_strtolower($value)])->exists() ? $fail('Satuan "'.$value.'" sudah ada.') : null],
        ], [], ['name' => 'nama satuan']);

        $unit = Unit::create(['name' => $name, 'is_active' => true]);

        return response()->json(['value' => $unit->name, 'label' => $unit->name]);
    }

    /** Produk menyimpan nama satuan sebagai teks, jadi ganti nama harus ikut memperbarui produk. */
    public function update(int $id): RedirectResponse|JsonResponse
    {
        $unit = Unit::findOrFail($id);
        $data = app(UnitRequest::class)->validated();
        $old = $unit->name;

        $unit->update($data);

        if ($old !== $unit->name) {
            Product::where('unit', $old)->update(['unit' => $unit->name]);
            Product::where('pack_unit', $old)->update(['pack_unit' => $unit->name]);
        }

        return $this->done('Satuan berhasil diperbarui.');
    }

    protected function deleteItem(Model $item): ?string
    {
        if (($count = $item->productCount()) > 0) {
            return "Satuan \"{$item->name}\" dipakai {$count} produk dan tidak bisa dihapus. Nonaktifkan saja lewat tombol ubah.";
        }

        $item->delete();

        return null;
    }
}
