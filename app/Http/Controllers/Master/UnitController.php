<?php

namespace App\Http\Controllers\Master;

use App\Http\Requests\Master\UnitRequest;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;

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
            ['Nama', fn (Unit $e) => $e->name],
            ['Dipakai produk', fn (Unit $e) => $e->productCount().' produk'],
            ['Status', fn (Unit $e) => $e->is_active ? 'Aktif' : 'Nonaktif'],
        ];
    }

    /** Produk menyimpan nama satuan sebagai teks, jadi ganti nama harus ikut memperbarui produk. */
    public function update(int $id): RedirectResponse
    {
        $unit = Unit::findOrFail($id);
        $data = app(UnitRequest::class)->validated();
        $old = $unit->name;

        $unit->update($data);

        if ($old !== $unit->name) {
            Product::where('unit', $old)->update(['unit' => $unit->name]);
            Product::where('pack_unit', $old)->update(['pack_unit' => $unit->name]);
        }

        return redirect()->route($this->routeBase().'.index')->with('success', 'Satuan berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $unit = Unit::findOrFail($id);

        if (($count = $unit->productCount()) > 0) {
            return back()->with('error', "Satuan \"{$unit->name}\" dipakai {$count} produk dan tidak bisa dihapus. Nonaktifkan saja lewat tombol ubah.");
        }

        $unit->delete();

        return redirect()->route($this->routeBase().'.index')->with('success', "Satuan \"{$unit->name}\" dihapus.");
    }
}
