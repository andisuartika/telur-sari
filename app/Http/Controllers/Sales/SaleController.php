<?php

namespace App\Http\Controllers\Sales;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Enums\SaleUnit;
use App\Enums\TrayType;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\StoreSaleRequest;
use App\Http\Requests\Sales\UpdateSaleRequest;
use App\Http\Requests\Sales\VoidSaleRequest;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(private SaleService $sales) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), ['unpaid', 'partial', 'paid', 'overdue', 'void'], true) ? $request->query('status') : 'all';
        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));
        $sort = in_array($request->query('sort'), ['sold_at', 'number', 'customer', 'total', 'status'], true) ? $request->query('sort') : 'sold_at';
        $dir = $request->query('dir') === 'asc' || ($request->query('dir') === null && $sort !== 'sold_at') ? 'asc' : 'desc';
        $perPage = in_array((int) $request->query('per_page'), [10, 25, 50, 100], true) ? (int) $request->query('per_page') : 10;

        $filtered = Sale::query()
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('number', 'like', "%{$search}%")
                ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', "%{$search}%"))))
            ->when($status === 'overdue', fn (Builder $q) => $q->open()->whereDate('due_at', '<', today()->toDateString()))
            ->when(in_array($status, ['unpaid', 'partial', 'paid', 'void'], true), fn (Builder $q) => $q->where('status', $status))
            ->when($from, fn (Builder $q) => $q->whereDate('sold_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('sold_at', '<=', $to));

        $live = fn () => (clone $filtered)->where('status', '!=', SaleStatus::Void->value);
        $summary = [
            'count' => $live()->count(),
            'revenue' => (int) $live()->sum('total'),
            'receivable' => (int) $live()->open()->sum(DB::raw('total - paid_amount')),
            'overdue' => $live()->open()->whereDate('due_at', '<', today()->toDateString())->count(),
        ];

        $sales = $filtered->with(['customer', 'items.product'])
            ->when($sort === 'customer',
                fn (Builder $q) => $q->orderBy(Customer::select('name')->whereColumn('customers.id', 'sales.customer_id'), $dir),
                fn (Builder $q) => $q->orderBy($sort, $dir))
            ->orderByDesc('sold_at')->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('sales.index', compact('sales', 'search', 'status', 'from', 'to', 'sort', 'dir', 'perPage', 'summary'));
    }

    public function create(Request $request): View
    {
        return view($request->ajax() ? 'sales._form' : 'sales.create', $this->formData() + ['modal' => $request->ajax(), 'sale' => null]);
    }

    public function store(StoreSaleRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $customer = Customer::findOrFail($data['customer_id']);

        // Jatuh tempo bawaan: tempo pelanggan, kalau kosong ikut pengaturan umum.
        $due = $data['due_at'] ?? Carbon::parse($data['sold_at'])
            ->addDays($customer->payment_term_days ?? config('telur.default_due_days'))->toDateString();

        $lines = $this->lines($data);

        $paid = (int) ($data['paid_amount'] ?? 0);
        $payment = $paid > 0 ? ['amount' => $paid, 'method' => PaymentMethod::from($data['payment_method'])] : null;

        $trays = $this->trays($data);

        try {
            $sale = $this->sales->record(
                ['customer_id' => $customer->id, 'sold_at' => $data['sold_at'], 'due_at' => $due, 'note' => $data['note'] ?? null],
                $lines,
                $payment,
                $trays,
            );
        } catch (BusinessRuleException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withInput()->with('error', $e->getMessage());
        }

        $url = route('sales.show', $sale->id);
        session()->flash('success', 'Nota '.$sale->number.' dicatat.');

        return $request->expectsJson() ? response()->json(['redirect' => $url]) : redirect($url);
    }

    public function edit(Request $request, int $id): View|RedirectResponse
    {
        $sale = Sale::with(['items', 'trayMovements', 'customer'])->findOrFail($id);
        if ($sale->status === SaleStatus::Void) {
            return redirect()->route('sales.show', $id)->with('error', 'Nota yang sudah dibatalkan tidak bisa diubah.');
        }

        return view($request->ajax() ? 'sales._form' : 'sales.edit', $this->formData($sale) + ['modal' => $request->ajax(), 'sale' => $sale]);
    }

    public function update(UpdateSaleRequest $request, int $id): RedirectResponse|JsonResponse
    {
        $sale = Sale::findOrFail($id);
        $data = $request->validated();

        try {
            $sale = $this->sales->update(
                $sale,
                ['customer_id' => (int) $data['customer_id'], 'sold_at' => $data['sold_at'], 'due_at' => $data['due_at'] ?? null, 'note' => $data['note'] ?? null],
                $this->lines($data),
                $this->trays($data),
            );
        } catch (BusinessRuleException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withInput()->with('error', $e->getMessage());
        }

        $url = route('sales.show', $sale->id);
        session()->flash('success', 'Nota '.$sale->number.' diperbarui.');

        return $request->expectsJson() ? response()->json(['redirect' => $url]) : redirect($url);
    }

    public function show(int $id): View
    {
        $sale = Sale::with(['customer', 'items.product', 'items.batch.purchase.supplier', 'allocations.payment', 'trayMovements'])->findOrFail($id);

        $cost = (int) $sale->items->sum('cost');
        $profit = $sale->total - $cost;

        return view('sales.show', compact('sale', 'cost', 'profit'));
    }

    /** Invoice siap cetak (A4) untuk diberikan ke pelanggan. Tanpa modal dan laba. */
    public function invoice(int $id): View
    {
        $sale = Sale::with(['customer', 'items.product', 'allocations.payment', 'trayMovements'])->findOrFail($id);

        return view('sales.invoice', ['sale' => $sale, 'business' => config('telur.business')]);
    }

    public function void(VoidSaleRequest $request, int $id): RedirectResponse
    {
        try {
            $this->sales->void(Sale::findOrFail($id), $request->validated('reason'));
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('sales.show', $id)->with('success', 'Nota dibatalkan. Stok sudah dikembalikan.');
    }

    /**
     * Data form. Saat mengubah nota, angka pelanggan dan batch dihitung seolah nota ini belum ada:
     * stok yang diambil nota ini dianggap tersedia lagi, piutang dan krat nota ini tidak ikut dihitung.
     *
     * @return array<string,mixed>
     */
    private function formData(?Sale $sale = null): array
    {
        $customers = Customer::where(fn (Builder $q) => $q->where('is_active', true)->when($sale, fn ($w) => $w->orWhere('id', $sale->customer_id)))
            ->orderBy('name')
            ->withSum(['sales as open_total' => fn ($q) => $q->open()->when($sale, fn ($w) => $w->whereKeyNot($sale->id))], 'total')
            ->withSum(['sales as open_paid' => fn ($q) => $q->open()->when($sale, fn ($w) => $w->whereKeyNot($sale->id))], 'paid_amount')
            ->withTrayBalances()
            ->get();

        $usedIds = $sale ? $sale->items->pluck('batch_id')->all() : [];

        // Batch yang masih punya stok (plus batch nota ini), produk berurutan nama lalu yang paling lama masuk dulu.
        $batches = Batch::with('product')->where(fn (Builder $q) => $q->where('qty_remaining', '>', 0)->orWhereIn('id', $usedIds))
            ->orderBy('received_at')->orderBy('id')->get()
            ->sortBy(fn (Batch $b) => mb_strtolower($b->product->name), SORT_NATURAL)->values();

        if ($sale) {
            foreach ($batches as $b) {
                $mine = $sale->items->where('batch_id', $b->id);
                $b->qty_remaining += (int) $mine->sum('total_units');
                $b->cost_remaining += (int) $mine->sum('cost');
            }

            $own = $customers->firstWhere('id', $sale->customer_id);
            foreach ($sale->trayMovements as $m) {
                $key = $m->tray_type === TrayType::Paper ? 'paper_trays' : 'plastic_trays';
                $own->{$key} = (int) $own->{$key} - $m->qty_out + $m->qty_in;
            }
        }

        return [
            'customers' => $customers,
            'batches' => $batches,
            'defaultDueDays' => config('telur.default_due_days'),
        ];
    }

    /** @return list<array{batch_id:int, quantity:int, unit:SaleUnit, unit_price:int}> */
    private function lines(array $data): array
    {
        return array_map(fn ($l) => [
            'batch_id' => (int) $l['batch_id'],
            'quantity' => (int) $l['quantity'],
            'unit' => SaleUnit::from($l['unit']),
            'unit_price' => (int) $l['unit_price'],
        ], $data['lines']);
    }

    /** @return list<array{type:TrayType, qty_out:int, qty_in:int}> */
    private function trays(array $data): array
    {
        return array_map(fn (TrayType $type) => [
            'type' => $type,
            'qty_out' => (int) ($data['trays'][$type->value]['out'] ?? 0),
            'qty_in' => (int) ($data['trays'][$type->value]['in'] ?? 0),
        ], TrayType::cases());
    }

    private function date(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
