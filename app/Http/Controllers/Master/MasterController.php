<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** CRUD data master. Subclass hanya mendeskripsikan model, kolom, dan form. */
abstract class MasterController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** @return class-string<FormRequest> */
    abstract protected function requestClass(): string;

    /** Nama rute tanpa akhiran, mis. master.suppliers */
    abstract protected function routeBase(): string;

    abstract protected function plural(): string;

    abstract protected function singular(): string;

    /** @return list<array{0:string,1:string,2?:string}> [kolom, label, tipe: text|textarea|checkbox] */
    abstract protected function fields(): array;

    /** @return list<array{0:string,1:callable(Model):string}> [judul kolom, penghasil teks] */
    abstract protected function columns(): array;

    /** Tambahan agregat (withCount/withSum) agar kolom tidak N+1. */
    protected function decorate(Builder $query): Builder
    {
        return $query;
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $rows = $this->decorate($this->model()::query())
            ->when($search !== '', fn (Builder $q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('master.index', $this->viewData() + compact('rows', 'search'));
    }

    /** Nilai awal form tambah. */
    protected function defaults(): array
    {
        return ['is_active' => true];
    }

    public function create(): View
    {
        return view('master.form', $this->viewData() + ['item' => new ($this->model())($this->defaults())]);
    }

    public function store(): RedirectResponse
    {
        $this->model()::create(app($this->requestClass())->validated());

        return redirect()->route($this->routeBase().'.index')->with('success', "{$this->singular()} berhasil ditambahkan.");
    }

    public function edit(int $id): View
    {
        return view('master.form', $this->viewData() + ['item' => $this->model()::findOrFail($id)]);
    }

    public function update(int $id): RedirectResponse
    {
        $this->model()::findOrFail($id)->update(app($this->requestClass())->validated());

        return redirect()->route($this->routeBase().'.index')->with('success', "{$this->singular()} berhasil diperbarui.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $item = $this->model()::findOrFail($id);

        try {
            $item->delete();
        } catch (QueryException) {
            // Transaksi tidak boleh kehilangan induknya (restrictOnDelete).
            return back()->with('error', "{$this->singular()} \"{$item->name}\" sudah dipakai transaksi dan tidak bisa dihapus.".$this->deleteHint());
        }

        return redirect()->route($this->routeBase().'.index')->with('success', "{$this->singular()} \"{$item->name}\" dihapus.");
    }

    protected function deleteHint(): string
    {
        return '';
    }

    /** @return array<string,mixed> */
    private function viewData(): array
    {
        return [
            'plural' => $this->plural(),
            'singular' => $this->singular(),
            'routeBase' => $this->routeBase(),
            'fields' => $this->fields(),
            'columns' => $this->columns(),
        ];
    }
}
