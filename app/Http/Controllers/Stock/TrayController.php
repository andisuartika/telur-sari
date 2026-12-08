<?php

namespace App\Http\Controllers\Stock;

use App\Enums\TrayType;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\StoreTrayRequest;
use App\Models\Customer;
use App\Models\TrayMovement;
use App\Services\TrayService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Krat di pelanggan: saldo per pelanggan dan riwayat keluar/kembali. */
class TrayController extends Controller
{
    public function __construct(private TrayService $trays) {}

    public function index(Request $request): View
    {
        $tab = $this->oneOf($request->query('tab'), ['saldo', 'riwayat'], 'saldo');
        $search = trim((string) $request->query('q'));
        $perPage = $this->perPage($request->query('per_page'));

        $balances = TrayMovement::query()
            ->selectRaw('tray_type, coalesce(sum(qty_out), 0) - coalesce(sum(qty_in), 0) as balance')
            ->groupBy('tray_type')->pluck('balance', 'tray_type');
        $summary = [
            'paper' => (int) ($balances[TrayType::Paper->value] ?? 0),
            'plastic' => (int) ($balances[TrayType::Plastic->value] ?? 0),
            'holders' => $this->holders()->count(),
            'month' => TrayMovement::whereDate('moved_at', '>=', today()->startOfMonth()->toDateString())->whereDate('moved_at', '<=', today()->toDateString())->count(),
        ];

        $common = compact('tab', 'search', 'perPage', 'summary');

        if ($tab === 'riwayat') {
            $type = $this->oneOf($request->query('type'), ['all', 'paper', 'plastic'], 'all');
            $source = $this->oneOf($request->query('source'), ['all', 'sale', 'manual'], 'all');
            $from = $this->dateQuery($request->query('from'));
            $to = $this->dateQuery($request->query('to'));
            $sort = $this->oneOf($request->query('sort'), ['moved_at', 'customer'], 'moved_at');
            $dir = $request->query('dir') === 'asc' || ($request->query('dir') === null && $sort === 'customer') ? 'asc' : 'desc';

            $movements = TrayMovement::with(['customer', 'sale'])
                ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                    ->where('note', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('sale', fn (Builder $s) => $s->where('number', 'like', "%{$search}%"))))
                ->when($type !== 'all', fn (Builder $q) => $q->where('tray_type', $type))
                ->when($source === 'sale', fn (Builder $q) => $q->whereNotNull('sale_id'))
                ->when($source === 'manual', fn (Builder $q) => $q->whereNull('sale_id'))
                ->when($from, fn (Builder $q) => $q->whereDate('moved_at', '>=', $from))
                ->when($to, fn (Builder $q) => $q->whereDate('moved_at', '<=', $to))
                ->when($sort === 'customer',
                    fn (Builder $q) => $q->orderBy(Customer::select('name')->whereColumn('customers.id', 'tray_movements.customer_id'), $dir),
                    fn (Builder $q) => $q->orderBy('moved_at', $dir))
                ->orderByDesc('moved_at')->orderByDesc('id')
                ->paginate($perPage)
                ->withQueryString();

            return view('stock.trays.index', $common + compact('movements', 'type', 'source', 'from', 'to', 'sort', 'dir'));
        }

        $show = $this->oneOf($request->query('show'), ['holding', 'all'], 'holding');
        $sort = $this->oneOf($request->query('sort'), ['name', 'paper', 'plastic', 'last'], 'name');
        $dir = $request->query('dir') === 'desc' || ($request->query('dir') === null && $sort !== 'name') ? 'desc' : 'asc';

        $customers = ($show === 'holding' ? $this->holders() : Customer::query()->fromSub($this->withBalances(), 'customers'))
            ->when($search !== '', fn (Builder $q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy(['name' => 'name', 'paper' => 'paper_trays', 'plastic' => 'plastic_trays', 'last' => 'last_moved_at'][$sort], $dir)
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return view('stock.trays.index', $common + compact('customers', 'show', 'sort', 'dir'));
    }

    public function create(Request $request): View
    {
        $customers = Customer::query()->withTrayBalances()->orderByDesc('is_active')->orderBy('name')->get();

        return view($request->ajax() ? 'stock.trays._form' : 'stock.trays.create', [
            'customers' => $customers,
            'customerId' => $request->query('customer_id'),
            'returnTo' => $this->returnPath($request->query('return_to')),
            'modal' => $request->ajax(),
        ]);
    }

    public function store(StoreTrayRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        try {
            $this->trays->record(
                (int) $data['customer_id'],
                TrayType::from($data['tray_type']),
                (int) ($data['qty_out'] ?? 0),
                (int) ($data['qty_in'] ?? 0),
                $data['moved_at'],
                $data['note'] ?? null,
            );
        } catch (BusinessRuleException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withInput()->with('error', $e->getMessage());
        }

        $url = $this->returnPath($data['return_to'] ?? null) ?? route('trays.index');
        session()->flash('success', 'Catatan krat disimpan.');

        return $request->expectsJson() ? response()->json(['redirect' => url($url)]) : redirect($url);
    }

    /** Pelanggan dengan kolom saldo krat dan tanggal gerak terakhir. */
    private function withBalances(): Builder
    {
        return Customer::query()->select('customers.*')->withTrayBalances()->addSelect([
            'last_moved_at' => TrayMovement::selectRaw('max(moved_at)')->whereColumn('tray_movements.customer_id', 'customers.id'),
        ]);
    }

    /** Hanya pelanggan yang masih memegang krat. */
    private function holders(): Builder
    {
        return Customer::query()->fromSub($this->withBalances(), 'customers')
            ->where(fn (Builder $q) => $q->where('paper_trays', '>', 0)->orWhere('plastic_trays', '>', 0));
    }
}
