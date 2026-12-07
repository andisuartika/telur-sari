<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;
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

    /** @return list<array{0:string,1:callable(Model):string,2?:string}> [judul kolom, penghasil teks, kolom pengurut (opsional)] */
    abstract protected function columns(): array;

    /** Tambahan agregat (withCount/withSum) agar kolom tidak N+1. */
    protected function decorate(Builder $query): Builder
    {
        return $query;
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $sortable = collect($this->columns())->pluck(2)->filter()->values()->all();
        $sort = in_array($request->query('sort'), $sortable, true) ? $request->query('sort') : 'name';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';
        $perPage = in_array((int) $request->query('per_page'), [10, 25, 50, 100], true) ? (int) $request->query('per_page') : 10;

        $rows = $this->decorate($this->model()::query())
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => collect($this->searchColumns())->each(fn ($col) => $w->orWhere($col, 'like', "%{$search}%"))))
            ->orderBy($sort, $dir)
            ->when($sort !== 'name', fn (Builder $q) => $q->orderBy('name'))
            ->paginate($perPage)
            ->withQueryString();

        return view('master.index', $this->viewData() + compact('rows', 'search', 'sort', 'dir', 'perPage'));
    }

    /** Sel "Kontak": nama PIC (atau telepon) dan nomor WhatsApp sebagai tautan chat. */
    protected function contactCell(Model $m): HtmlString
    {
        $wa = $m->whatsappUrl()
            ? ' <a href="'.e($m->whatsappUrl()).'" target="_blank" rel="noopener" class="text-emerald-600 hover:underline"><i class="ri-whatsapp-line"></i>'.e($m->whatsapp).'</a>'
            : '';
        $text = e($m->contact_name ?: ($m->phone ?: ($wa ? '' : '-')));

        return new HtmlString(trim($text.$wa));
    }

    /** Sel "Lokasi": tautan ke peta bila titiknya ada, kalau tidak alamat teks. */
    protected function locationCell(Model $m): HtmlString|string
    {
        return $m->mapUrl()
            ? new HtmlString('<a href="'.e($m->mapUrl()).'" target="_blank" rel="noopener" class="text-primary hover:underline"><i class="ri-map-pin-line"></i>Lihat peta</a>')
            : ($m->address ?: '-');
    }

    /** Kolom yang dicari oleh kotak pencarian. @return list<string> */
    protected function searchColumns(): array
    {
        return ['name'];
    }

    protected function modalSize(): string
    {
        return 'md';
    }

    /** Nilai awal form tambah. */
    protected function defaults(): array
    {
        return ['is_active' => true];
    }

    /** Form tampil sebagai halaman penuh, atau potongan untuk modal bila diminta lewat AJAX. */
    private function form(Model $item): View
    {
        return view(request()->ajax() ? 'master._form' : 'master.form', $this->viewData() + ['item' => $item, 'modal' => request()->ajax()]);
    }

    public function create(): View
    {
        return $this->form(new ($this->model())($this->defaults()));
    }

    public function store(): RedirectResponse|JsonResponse
    {
        $this->model()::create(app($this->requestClass())->validated());

        return $this->done("{$this->singular()} berhasil ditambahkan.");
    }

    public function edit(int $id): View
    {
        return $this->form($this->model()::findOrFail($id));
    }

    public function update(int $id): RedirectResponse|JsonResponse
    {
        $this->model()::findOrFail($id)->update(app($this->requestClass())->validated());

        return $this->done("{$this->singular()} berhasil diperbarui.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $item = $this->model()::findOrFail($id);

        if ($error = $this->deleteItem($item)) {
            return back()->with('error', $error);
        }

        return redirect()->route($this->routeBase().'.index')->with('success', "{$this->singular()} \"{$item->name}\" dihapus.");
    }

    /** Hapus banyak sekaligus. Yang dipakai transaksi dilewati dan dilaporkan. */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = array_filter((array) $request->input('ids'), 'is_numeric');
        $deleted = 0;
        $blocked = [];

        foreach ($this->model()::whereKey($ids)->get() as $item) {
            $this->deleteItem($item) === null ? $deleted++ : $blocked[] = $item->name;
        }

        $redirect = redirect()->route($this->routeBase().'.index');

        if ($blocked !== []) {
            $redirect->with('error', count($blocked).' '.strtolower($this->singular()).' tidak bisa dihapus karena sudah dipakai: '.implode(', ', $blocked).'.'.$this->deleteHint());
        }

        return $deleted > 0 ? $redirect->with('success', "{$deleted} ".strtolower($this->singular()).' dihapus.') : $redirect;
    }

    /** @return ?string pesan kegagalan, atau null bila terhapus */
    protected function deleteItem(Model $item): ?string
    {
        try {
            $item->delete();
        } catch (QueryException) {
            // Transaksi tidak boleh kehilangan induknya (restrictOnDelete).
            return "{$this->singular()} \"{$item->name}\" sudah dipakai transaksi dan tidak bisa dihapus.".$this->deleteHint();
        }

        return null;
    }

    protected function deleteHint(): string
    {
        return '';
    }

    /** Setelah simpan: modal (AJAX) menerima alamat tujuan, halaman biasa dialihkan. */
    protected function done(string $message): RedirectResponse|JsonResponse
    {
        $url = route($this->routeBase().'.index');
        session()->flash('success', $message);

        return request()->expectsJson() ? response()->json(['redirect' => $url]) : redirect($url);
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
            'modalSize' => $this->modalSize(),
        ];
    }
}
