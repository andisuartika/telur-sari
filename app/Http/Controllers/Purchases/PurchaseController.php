<?php

namespace App\Http\Controllers\Purchases;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchases\PayPurchaseRequest;
use App\Http\Requests\Purchases\StorePurchaseRequest;
use App\Http\Requests\Purchases\UpdatePurchaseRequest;
use App\Http\Requests\Purchases\VoidPurchaseRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function __construct(private PurchaseService $purchases) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), ['active', 'voided'], true) ? $request->query('status') : 'all';
        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));
        $sort = in_array($request->query('sort'), ['purchased_at', 'invoice_no', 'supplier', 'total', 'status'], true) ? $request->query('sort') : 'purchased_at';
        $dir = $request->query('dir') === 'asc' || ($request->query('dir') === null && $sort !== 'purchased_at') ? 'asc' : 'desc';
        $payment = in_array($request->query('payment'), ['paid', 'unpaid', 'overdue'], true) ? $request->query('payment') : 'all';
        $perPage = in_array((int) $request->query('per_page'), [10, 25, 50, 100], true) ? (int) $request->query('per_page') : 10;

        $filtered = Purchase::query()
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('invoice_no', 'like', "%{$search}%")
                ->orWhereHas('supplier', fn (Builder $s) => $s->where('name', 'like', "%{$search}%"))))
            ->when($status === 'active', fn (Builder $q) => $q->whereNull('voided_at'))
            ->when($status === 'voided', fn (Builder $q) => $q->whereNotNull('voided_at'))
            ->when($from, fn (Builder $q) => $q->whereDate('purchased_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('purchased_at', '<=', $to))
            ->when($payment === 'paid', fn (Builder $q) => $q->whereNull('voided_at')->whereColumn('paid_amount', '>=', 'total'))
            ->when(in_array($payment, ['unpaid', 'overdue'], true), fn (Builder $q) => $q->whereNull('voided_at')->whereColumn('paid_amount', '<', 'total'))
            ->when($payment === 'overdue', fn (Builder $q) => $q->whereDate('due_at', '<', today()->toDateString()));

        $summary = [
            'count' => (clone $filtered)->whereNull('voided_at')->count(),
            'total' => (int) (clone $filtered)->whereNull('voided_at')->sum('total'),
            'debt' => (int) (clone $filtered)->whereNull('voided_at')->where('payment_method', 'credit')->sum(DB::raw('total - paid_amount')),
        ];

        $purchases = $filtered->with(['supplier', 'batches.product'])
            ->when($sort === 'supplier',
                fn (Builder $q) => $q->orderBy(Supplier::select('name')->whereColumn('suppliers.id', 'purchases.supplier_id'), $dir),
                fn (Builder $q) => $sort === 'status' ? $q->orderByRaw('(voided_at is not null) '.$dir) : $q->orderBy($sort, $dir))
            ->orderByDesc('purchased_at')->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('purchases.index', compact('purchases', 'search', 'status', 'payment', 'from', 'to', 'sort', 'dir', 'perPage', 'summary'));
    }

    public function create(Request $request): View
    {
        return view($request->ajax() ? 'purchases._form' : 'purchases.create', $this->formData() + ['modal' => $request->ajax()]);
    }

    public function store(StorePurchaseRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        try {
            $purchase = $this->purchases->record(
                collect($data)->only(['supplier_id', 'purchased_at', 'invoice_no', 'note', 'payment_method', 'due_at'])->all(),
                $data['lines'],
            );
        } catch (BusinessRuleException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withInput()->with('error', $e->getMessage());
        }

        $url = route('purchases.show', $purchase->id);
        session()->flash('success', 'Pembelian dicatat. Stoknya sudah masuk sebagai batch baru.');

        return $request->expectsJson() ? response()->json(['redirect' => $url]) : redirect($url);
    }

    public function edit(Request $request, int $id): View
    {
        $purchase = Purchase::with('batches')->findOrFail($id);
        abort_if($purchase->voided_at, 403, 'Pembelian yang sudah dibatalkan tidak bisa diubah.');

        $lines = $purchase->batches->map(fn ($b) => [
            'batch_id' => $b->id,
            'product_id' => $b->product_id,
            'packs' => intdiv($b->qty_in, max(1, $b->units_per_pack)),
            'loose_units' => $b->qty_in % max(1, $b->units_per_pack),
            'price_per_pack' => $b->price_per_pack,
            'suggested_price_per_pack' => $b->suggested_price_per_pack,
        ])->all();

        return view($request->ajax() ? 'purchases._form' : 'purchases.create', array_merge($this->formData($purchase), [
            'modal' => $request->ajax(),
            'purchase' => $purchase,
            'locked' => ! $this->purchases->isUntouched($purchase),
            'initialLines' => $lines,
        ]));
    }

    public function update(UpdatePurchaseRequest $request, int $id): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        try {
            $this->purchases->update(
                $request->purchase(),
                collect($data)->only(['supplier_id', 'purchased_at', 'invoice_no', 'note', 'payment_method', 'due_at'])->all(),
                $request->linesEditable() ? $data['lines'] : null,
            );
        } catch (BusinessRuleException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withInput()->with('error', $e->getMessage());
        }

        $url = route('purchases.show', $id);
        session()->flash('success', 'Pembelian diperbarui.');

        return $request->expectsJson() ? response()->json(['redirect' => $url]) : redirect($url);
    }

    public function show(int $id): View
    {
        $purchase = Purchase::with(['supplier', 'batches.product', 'payments'])->findOrFail($id);

        // Boleh dibatalkan hanya bila belum ada batch yang tersentuh (terjual atau disesuaikan).
        $untouched = $purchase->batches->every(fn ($b) => $b->qty_remaining === $b->qty_in);

        return view('purchases.show', compact('purchase', 'untouched'));
    }

    public function payForm(Request $request, int $id): View|RedirectResponse
    {
        $purchase = Purchase::findOrFail($id);

        if (! $request->ajax()) {
            return redirect()->route('purchases.show', $id);
        }

        abort_unless($purchase->isCredit() && $purchase->remaining() > 0, 403, 'Tidak ada hutang yang perlu dibayar.');

        return view('purchases._pay_form', compact('purchase'));
    }

    public function pay(PayPurchaseRequest $request, int $id): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        try {
            $this->purchases->pay(Purchase::findOrFail($id), $data['amount'], $data['method'], $data['paid_at'], $data['note'] ?? null);
        } catch (BusinessRuleException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withInput()->with('error', $e->getMessage());
        }

        $url = route('purchases.show', $id);
        session()->flash('success', 'Pembayaran dicatat.');

        return $request->expectsJson() ? response()->json(['redirect' => $url]) : redirect($url);
    }

    public function voidPayment(Request $request, int $id, int $paymentId): RedirectResponse
    {
        $payment = PurchasePayment::where('purchase_id', $id)->findOrFail($paymentId);
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:200']])['reason'] ?? null;

        try {
            $this->purchases->voidPayment($payment, $reason ?: 'Dibatalkan pengguna');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('purchases.show', $id)->with('success', 'Pembayaran dibatalkan, sisa hutang dihitung ulang.');
    }

    public function void(VoidPurchaseRequest $request, int $id): RedirectResponse
    {
        try {
            $this->purchases->void(Purchase::findOrFail($id), $request->validated('reason'));
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('purchases.show', $id)->with('success', 'Pembelian dibatalkan dan stoknya dikosongkan.');
    }

    /** @return array<string,mixed> */
    private function formData(?Purchase $purchase = null): array
    {
        return [
            'suppliers' => Supplier::where('is_active', true)->when($purchase, fn ($q) => $q->orWhere('id', $purchase->supplier_id))->orderBy('name')->get(['id', 'name', 'payment_term_days']),
            'products' => $this->productsForForm($purchase?->batches->pluck('product_id')->all() ?? []),
            'purchase' => null,
            'locked' => false,
            'initialLines' => [[]],
        ];
    }

    /** Produk aktif + harga beli terakhir (petunjuk di form). */
    public static function productsForForm(array $alsoIds = [])
    {
        return Product::where('is_active', true)->orWhereIn('id', $alsoIds)->orderBy('name')->get()->each(function (Product $p) {
            $p->last_price = $p->batches()->latest('received_at')->latest('id')->value('price_per_pack');
        });
    }

    private function date(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
