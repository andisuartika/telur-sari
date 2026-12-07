<?php

namespace App\Http\Controllers\Purchases;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchases\StoreOpeningBalanceRequest;
use App\Models\Batch;
use App\Models\Product;
use App\Services\PurchaseService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Saldo awal: stok yang sudah ada saat sistem mulai dipakai. Bukan pembelian, tidak masuk laporan pembelian. */
class OpeningBalanceController extends Controller
{
    public function __construct(private PurchaseService $purchases) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $sort = in_array($request->query('sort'), ['received_at', 'product', 'qty_in', 'total_cost', 'qty_remaining'], true) ? $request->query('sort') : 'received_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $perPage = in_array((int) $request->query('per_page'), [10, 25, 50, 100], true) ? (int) $request->query('per_page') : 10;

        $batches = Batch::whereNull('purchase_id')->with('product')
            ->when($search !== '', fn (Builder $q) => $q->whereHas('product', fn (Builder $p) => $p->where('name', 'like', "%{$search}%")))
            ->when($sort === 'product',
                fn (Builder $q) => $q->orderBy(Product::select('name')->whereColumn('products.id', 'batches.product_id'), $dir),
                fn (Builder $q) => $q->orderBy($sort, $dir))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('opening.index', compact('batches', 'search', 'sort', 'dir', 'perPage'));
    }

    public function create(Request $request): View
    {
        return view($request->ajax() ? 'opening._form' : 'opening.create', [
            'products' => PurchaseController::productsForForm(),
            'modal' => $request->ajax(),
        ]);
    }

    public function store(StoreOpeningBalanceRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        try {
            $this->purchases->openingBalance(collect($data)->except('received_at')->all(), $data['received_at']);
        } catch (BusinessRuleException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withInput()->with('error', $e->getMessage());
        }

        $url = route('opening.index');
        session()->flash('success', 'Saldo awal dicatat sebagai stok batch baru.');

        return $request->expectsJson() ? response()->json(['redirect' => $url]) : redirect($url);
    }
}
