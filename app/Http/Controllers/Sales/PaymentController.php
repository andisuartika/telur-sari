<?php

namespace App\Http\Controllers\Sales;

use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\StorePaymentRequest;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use App\Services\PaymentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), ['active', 'voided'], true) ? $request->query('status') : 'all';
        $method = in_array($request->query('method'), ['cash', 'transfer'], true) ? $request->query('method') : 'all';
        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));
        $sort = in_array($request->query('sort'), ['paid_at', 'customer', 'amount', 'method'], true) ? $request->query('sort') : 'paid_at';
        $dir = $request->query('dir') === 'asc' || ($request->query('dir') === null && $sort !== 'paid_at') ? 'asc' : 'desc';
        $perPage = in_array((int) $request->query('per_page'), [10, 25, 50, 100], true) ? (int) $request->query('per_page') : 10;

        $filtered = Payment::query()
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->whereHas('customer', fn (Builder $c) => $c->where('name', 'like', "%{$search}%"))
                ->orWhereHas('allocations.sale', fn (Builder $s) => $s->where('number', 'like', "%{$search}%"))))
            ->when($status === 'active', fn (Builder $q) => $q->whereNull('voided_at'))
            ->when($status === 'voided', fn (Builder $q) => $q->whereNotNull('voided_at'))
            ->when($method !== 'all', fn (Builder $q) => $q->where('method', $method))
            ->when($from, fn (Builder $q) => $q->whereDate('paid_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('paid_at', '<=', $to));

        $summary = [
            'count' => (clone $filtered)->whereNull('voided_at')->count(),
            'total' => (int) (clone $filtered)->whereNull('voided_at')->sum('amount'),
            'cash' => (int) (clone $filtered)->whereNull('voided_at')->where('method', 'cash')->sum('amount'),
            'transfer' => (int) (clone $filtered)->whereNull('voided_at')->where('method', 'transfer')->sum('amount'),
            'receivable' => (int) Sale::open()->sum(DB::raw('total - paid_amount')),
        ];

        $payments = $filtered->with(['customer', 'allocations.sale'])
            ->when($sort === 'customer',
                fn (Builder $q) => $q->orderBy(Customer::select('name')->whereColumn('customers.id', 'payments.customer_id'), $dir),
                fn (Builder $q) => $q->orderBy($sort, $dir))
            ->orderByDesc('paid_at')->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('payments.index', compact('payments', 'search', 'status', 'method', 'from', 'to', 'sort', 'dir', 'perPage', 'summary'));
    }

    /** Form terima pembayaran (modal). `customer_id` dan `sale_id` mengisi awal; `return_to` menentukan halaman setelah simpan. */
    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->ajax()) {
            return redirect()->route('payments.index');
        }

        $sale = $request->filled('sale_id') ? Sale::open()->find($request->query('sale_id')) : null;
        $customerId = $sale?->customer_id ?? $request->query('customer_id');

        return view('payments._form', [
            'customers' => Customer::where('is_active', true)->orWhereHas('sales', fn ($q) => $q->open())->orderBy('name')->get(['id', 'name']),
            'customerId' => $customerId,
            'sale' => $sale,
            'invoices' => $customerId ? $this->openInvoices((int) $customerId) : [],
            'returnTo' => $this->returnTo($request->query('return_to')),
        ]);
    }

    public function store(StorePaymentRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $allocations = null;

        if (! empty($data['sale_id'])) {
            $sale = Sale::open()->where('customer_id', $data['customer_id'])->find($data['sale_id']);

            if (! $sale) {
                return $this->fail($request, 'Nota tidak ditemukan atau sudah lunas.');
            }

            $allocations = [$sale->id => (int) $data['amount']];
        }

        try {
            $this->payments->receive(
                (int) $data['customer_id'], (int) $data['amount'], PaymentMethod::from($data['method']),
                $data['paid_at'], $allocations, $data['note'] ?? null,
            );
        } catch (BusinessRuleException $e) {
            return $this->fail($request, $e->getMessage());
        }

        $url = $this->returnTo($data['return_to'] ?? null) ?? (isset($sale) ? route('sales.show', $sale->id) : route('payments.index'));
        session()->flash('success', 'Pembayaran dicatat.');

        return $request->expectsJson() ? response()->json(['redirect' => $url]) : redirect($url);
    }

    /** Tagihan terbuka satu pelanggan, untuk form pembayaran. */
    public function invoices(int $customerId): JsonResponse
    {
        $list = $this->openInvoices($customerId);

        return response()->json(['total' => array_sum(array_column($list, 'remaining')), 'sales' => $list]);
    }

    public function void(Request $request, int $id): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:200']])['reason'] ?? null;

        try {
            $this->payments->void(Payment::findOrFail($id), $reason ?: 'Dibatalkan pengguna');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pembayaran dibatalkan, tagihan dihitung ulang.');
    }

    /** @return list<array{id:int,number:string,sold_at:string,due_at:?string,remaining:int,overdue:bool}> */
    private function openInvoices(int $customerId): array
    {
        return Sale::open()->where('customer_id', $customerId)->orderBy('sold_at')->orderBy('id')->get()
            ->map(fn (Sale $s) => [
                'id' => $s->id,
                'number' => (string) $s->number,
                'sold_at' => $s->sold_at->format('d/m/Y'),
                'due_at' => $s->due_at?->format('d/m/Y'),
                'remaining' => $s->remaining(),
                'overdue' => $s->paymentStatus() === 'overdue',
            ])->all();
    }

    private function fail(Request $request, string $message): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message], 422)
            : back()->withInput()->with('error', $message);
    }

    /** Hanya alamat di aplikasi ini (diawali satu garis miring). */
    private function returnTo(mixed $value): ?string
    {
        return is_string($value) && preg_match('#^/(?!/)[\w\-/?=&%]*$#', $value) ? url($value) : null;
    }

    private function date(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
