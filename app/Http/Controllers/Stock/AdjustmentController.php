<?php

namespace App\Http\Controllers\Stock;

use App\Enums\AdjustmentReason;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\StoreAdjustmentRequest;
use App\Models\Batch;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Telur retak/pecah, busuk, dan selisih hitung fisik. Stok berubah lewat StockService. */
class AdjustmentController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $reason = $this->oneOf($request->query('reason'), ['all', ...array_column(AdjustmentReason::cases(), 'value')], 'all');
        $from = $this->dateQuery($request->query('from'));
        $to = $this->dateQuery($request->query('to'));
        $sort = $this->oneOf($request->query('sort'), ['adjusted_at', 'product', 'cost'], 'adjusted_at');
        $dir = $request->query('dir') === 'asc' || ($request->query('dir') === null && $sort === 'product') ? 'asc' : 'desc';
        $perPage = $this->perPage($request->query('per_page'));

        $filtered = StockAdjustment::query()
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('note', 'like', "%{$search}%")
                ->orWhereHas('batch.product', fn (Builder $p) => $p->where('name', 'like', "%{$search}%"))))
            ->when($reason !== 'all', fn (Builder $q) => $q->where('reason', $reason))
            ->when($from, fn (Builder $q) => $q->whereDate('adjusted_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('adjusted_at', '<=', $to));

        $summary = [
            'count' => (clone $filtered)->count(),
            'loss' => -(int) (clone $filtered)->sum('cost'),
            'cracked' => (clone $filtered)->where('reason', AdjustmentReason::Cracked->value)->count(),
            'rotten' => (clone $filtered)->where('reason', AdjustmentReason::Rotten->value)->count(),
        ];

        $adjustments = $filtered->with(['batch.product', 'batch.purchase.supplier'])
            ->when($sort === 'product',
                fn (Builder $q) => $q->orderBy(Product::select('name')->join('batches', 'batches.product_id', '=', 'products.id')->whereColumn('batches.id', 'stock_adjustments.batch_id'), $dir),
                fn (Builder $q) => $q->orderBy($sort, $dir))
            ->orderByDesc('adjusted_at')->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('stock.adjustments.index', compact('adjustments', 'summary', 'search', 'reason', 'from', 'to', 'sort', 'dir', 'perPage'));
    }

    public function create(Request $request): View
    {
        // Batch yang masih ada stoknya, ditambah batch 90 hari terakhir (untuk selisih hitung yang menambah).
        $batches = Batch::with(['product', 'purchase.supplier'])
            ->where(fn (Builder $q) => $q->whereNull('purchase_id')->orWhereHas('purchase', fn (Builder $p) => $p->whereNull('voided_at')))
            ->where(fn (Builder $q) => $q->available()
                ->orWhere('received_at', '>=', today()->subDays(90)->toDateString())
                ->orWhere('id', (int) $request->query('batch_id')))
            ->orderBy('received_at')->orderBy('id')->get()
            ->sortBy(fn (Batch $b) => mb_strtolower($b->product->name), SORT_NATURAL)->values();

        return view($request->ajax() ? 'stock.adjustments._form' : 'stock.adjustments.create', [
            'batches' => $batches,
            'batchId' => $request->query('batch_id'),
            'returnTo' => $this->returnPath($request->query('return_to')),
            'modal' => $request->ajax(),
        ]);
    }

    public function store(StoreAdjustmentRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $batch = Batch::findOrFail($data['batch_id']);
        $reason = AdjustmentReason::from($data['reason']);

        $units = (int) $data['quantity'] * ($data['unit'] === 'pack' ? $batch->units_per_pack : 1);
        $qty = $reason === AdjustmentReason::Opname && $data['direction'] === 'plus' ? $units : -$units;

        try {
            $this->stock->adjust($batch, $qty, $reason, $data['adjusted_at'], $data['note'] ?? null);
        } catch (BusinessRuleException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withInput()->with('error', $e->getMessage());
        }

        $url = $this->returnPath($data['return_to'] ?? null) ?? route('stock.adjustments.index');
        session()->flash('success', 'Penyesuaian stok '.$batch->product->name.' dicatat.');

        return $request->expectsJson() ? response()->json(['redirect' => url($url)]) : redirect($url);
    }
}
