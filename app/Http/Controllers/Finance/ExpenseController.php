<?php

namespace App\Http\Controllers\Finance;

use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\ExpenseRequest;
use App\Models\Expense;
use App\Services\ExpenseService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pengeluaran operasional (bensin, gaji, listrik, ...). Masuk laporan laba dan arus kas. */
class ExpenseController extends Controller
{
    public function __construct(private ExpenseService $expenses) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $category = trim((string) $request->query('category'));
        $status = $this->oneOf($request->query('status'), ['active', 'void', 'all'], 'active');
        $from = $this->dateQuery($request->query('from'));
        $to = $this->dateQuery($request->query('to'));
        $sort = $this->oneOf($request->query('sort'), ['spent_at', 'category', 'amount'], 'spent_at');
        $dir = $request->query('dir') === 'asc' || ($request->query('dir') === null && $sort === 'category') ? 'asc' : 'desc';
        $perPage = $this->perPage($request->query('per_page'));

        $filtered = Expense::query()
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w->where('note', 'like', "%{$search}%")->orWhere('category', 'like', "%{$search}%")))
            ->when($category !== '', fn (Builder $q) => $q->where('category', $category))
            ->when($from, fn (Builder $q) => $q->whereDate('spent_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('spent_at', '<=', $to));

        $active = fn () => (clone $filtered)->active();
        $top = $active()->groupBy('category')->selectRaw('category, sum(amount) as amount')->orderByDesc('amount')->first();
        $summary = [
            'total' => (int) $active()->sum('amount'),
            'count' => $active()->count(),
            'top' => $top ? ['category' => $top->category, 'amount' => (int) $top->amount] : null,
            'month' => (int) Expense::active()->whereDate('spent_at', '>=', today()->startOfMonth()->toDateString())->whereDate('spent_at', '<=', today()->toDateString())->sum('amount'),
        ];

        $expenses = $filtered
            ->when($status === 'active', fn (Builder $q) => $q->active())
            ->when($status === 'void', fn (Builder $q) => $q->whereNotNull('voided_at'))
            ->orderBy($sort, $dir)->orderByDesc('spent_at')->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $categories = Expense::categories();

        return view('expenses.index', compact('expenses', 'summary', 'categories', 'search', 'category', 'status', 'from', 'to', 'sort', 'dir', 'perPage'));
    }

    public function create(Request $request): View
    {
        return $this->form($request, null);
    }

    public function store(ExpenseRequest $request): RedirectResponse|JsonResponse
    {
        return $this->save($request, fn (array $data) => $this->expenses->record($data), 'Pengeluaran dicatat.');
    }

    public function edit(Request $request, int $id): View
    {
        $expense = Expense::findOrFail($id);
        abort_if($expense->voided_at !== null, 404);

        return $this->form($request, $expense);
    }

    public function update(ExpenseRequest $request, int $id): RedirectResponse|JsonResponse
    {
        $expense = Expense::findOrFail($id);

        return $this->save($request, fn (array $data) => $this->expenses->update($expense, $data), 'Pengeluaran diperbarui.');
    }

    public function void(Request $request, int $id): RedirectResponse
    {
        $reason = trim((string) $request->input('reason')) ?: 'Dibatalkan pengguna';

        try {
            $this->expenses->void(Expense::findOrFail($id), mb_substr($reason, 0, 255));
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengeluaran dibatalkan.');
    }

    private function form(Request $request, ?Expense $expense): View
    {
        return view($request->ajax() ? 'expenses._form' : 'expenses.create', [
            'expense' => $expense,
            'categories' => Expense::categories(),
            'modal' => $request->ajax(),
        ]);
    }

    private function save(ExpenseRequest $request, callable $action, string $message): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $data['amount'] = (int) $data['amount'];
        $data['method'] = PaymentMethod::from($data['method']);

        try {
            $action($data);
        } catch (BusinessRuleException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withInput()->with('error', $e->getMessage());
        }

        $url = route('expenses.index');
        session()->flash('success', $message);

        return $request->expectsJson() ? response()->json(['redirect' => $url]) : redirect($url);
    }
}
