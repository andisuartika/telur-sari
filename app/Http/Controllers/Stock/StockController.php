<?php

namespace App\Http\Controllers\Stock;

use App\Enums\SaleStatus;
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Support\StockLedger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

/** Stok per batch: berapa masuk, terjual, disesuaikan, dan sisanya. */
class StockController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = $this->oneOf($request->query('status'), ['available', 'empty', 'all'], 'available');
        $productId = (int) $request->query('product') ?: null;
        $sort = $this->oneOf($request->query('sort'), ['received_at', 'product', 'remaining', 'value'], 'received_at');
        $dir = $request->query('dir') === 'desc' || ($request->query('dir') === null && $sort !== 'product') ? 'desc' : 'asc';
        $perPage = $this->perPage($request->query('per_page'));

        // Batch dari pembelian yang dibatalkan tidak dihitung sebagai stok.
        $valid = fn () => Batch::query()->where(fn (Builder $q) => $q
            ->whereNull('purchase_id')
            ->orWhereHas('purchase', fn (Builder $p) => $p->whereNull('voided_at')));

        $perProduct = $valid()->available()
            ->selectRaw('product_id, sum(qty_remaining) as qty, sum(cost_remaining) as value, count(*) as batches')
            ->groupBy('product_id')->get()->keyBy('product_id');
        $products = Product::whereIn('id', $valid()->select('product_id'))->orderBy('name')->get();

        $summary = [
            'value' => (int) $perProduct->sum('value'),
            'products' => $perProduct->count(),
            'batches' => (int) $perProduct->sum('batches'),
            'losses' => -(int) StockAdjustment::whereDate('adjusted_at', '>=', today()->startOfMonth()->toDateString())->whereDate('adjusted_at', '<=', today()->toDateString())->sum('cost'),
        ];

        $batches = $valid()
            ->with(['product', 'purchase.supplier'])
            ->withSum(['saleItems as sold_units' => fn (Builder $q) => $q->whereHas('sale', fn (Builder $s) => $s->where('status', '!=', SaleStatus::Void->value))], 'total_units')
            ->withSum('adjustments as adjusted_units', 'qty')
            ->when($status === 'available', fn (Builder $q) => $q->available())
            ->when($status === 'empty', fn (Builder $q) => $q->where('qty_remaining', 0))
            ->when($productId, fn (Builder $q) => $q->where('product_id', $productId))
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->whereHas('product', fn (Builder $p) => $p->where('name', 'like', "%{$search}%"))
                ->orWhereHas('purchase', fn (Builder $p) => $p->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn (Builder $s) => $s->where('name', 'like', "%{$search}%")))))
            ->when($sort === 'product',
                fn (Builder $q) => $q->orderBy(Product::select('name')->whereColumn('products.id', 'batches.product_id'), $dir),
                fn (Builder $q) => $q->orderBy(['received_at' => 'received_at', 'remaining' => 'qty_remaining', 'value' => 'cost_remaining'][$sort], $dir))
            ->orderByDesc('received_at')->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('stock.index', compact('batches', 'products', 'perProduct', 'summary', 'search', 'status', 'productId', 'sort', 'dir', 'perPage'));
    }

    /** Kartu stok: riwayat masuk/keluar satu produk (atau satu batch) dengan saldo berjalan. */
    public function card(Request $request): View
    {
        $products = Product::whereIn('id', Batch::select('product_id'))->orderBy('name')->get();
        $batch = Batch::find((int) $request->query('batch'));
        // Produk yang dipilih menang; batch dari produk lain diabaikan (mis. setelah ganti produk).
        $product = $products->firstWhere('id', (int) $request->query('product') ?: $batch?->product_id) ?? $products->first();
        $batch = $batch && $batch->product_id === $product?->id ? $batch : null;

        $search = trim((string) $request->query('q'));
        $type = $this->oneOf($request->query('type'), ['all', 'in', 'out', 'purchase', 'sale', 'adjustment'], 'all');
        $from = $this->dateQuery($request->query('from')) ?? today()->startOfMonth()->toDateString();
        $to = $this->dateQuery($request->query('to')) ?? today()->toDateString();
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';
        $sort = 'date';
        $perPage = $this->perPage($request->query('per_page') ?? 25);

        $all = $product ? StockLedger::entries($product, $batch?->id) : collect();
        $before = $all->filter(fn ($r) => $r['date'] < $from);
        $inRange = $all->filter(fn ($r) => $r['date'] >= $from && $r['date'] <= $to);

        $summary = [
            'opening' => (int) ($before->last()['balance'] ?? 0),
            'in' => (int) $inRange->sum('in'),
            'out' => (int) $inRange->sum('out'),
            'closing' => (int) ($all->filter(fn ($r) => $r['date'] <= $to)->last()['balance'] ?? 0),
        ];

        $rows = $inRange
            ->when($type === 'in', fn ($c) => $c->where('in', '>', 0))
            ->when($type === 'out', fn ($c) => $c->where('out', '>', 0))
            ->when($type === 'purchase', fn ($c) => $c->whereIn('type', ['purchase', 'opening']))
            ->when(in_array($type, ['sale', 'adjustment'], true), fn ($c) => $c->where('type', $type))
            ->when($search !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower($r['label'].' '.$r['detail']), mb_strtolower($search))))
            ->when($dir === 'desc', fn ($c) => $c->reverse())
            ->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $entries = new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        $batches = $product ? Batch::where('product_id', $product->id)
            ->where(fn (Builder $q) => $q->whereNull('purchase_id')->orWhereHas('purchase', fn (Builder $p) => $p->whereNull('voided_at')))
            ->with('purchase.supplier')->orderByDesc('received_at')->orderByDesc('id')->get() : collect();

        return view('stock.card', compact('products', 'product', 'batch', 'batches', 'entries', 'summary', 'search', 'type', 'from', 'to', 'sort', 'dir', 'perPage'));
    }
}
