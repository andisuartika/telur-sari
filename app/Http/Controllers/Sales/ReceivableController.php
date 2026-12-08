<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\PaymentReminder;
use App\Models\Sale;
use App\Support\Receivables;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

/** Tagihan per pelanggan, umur piutang, dan pengingat lewat WhatsApp. */
class ReceivableController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = $this->oneOf($request->query('status'), ['all', 'overdue', 'soon', 'current'], 'all');
        $sort = $this->oneOf($request->query('sort'), ['overdue', 'total', 'days_late', 'name', 'last_reminder'], 'overdue');
        $dir = $request->query('dir') === 'asc' || ($request->query('dir') === null && $sort === 'name') ? 'asc' : 'desc';
        $perPage = $this->perPage($request->query('per_page'));

        $all = Receivables::byCustomer();

        $summary = [
            'total' => (int) $all->sum('total'),
            'overdue' => (int) $all->sum('overdue'),
            'overdue_customers' => $all->where('overdue', '>', 0)->count(),
            'customers' => $all->count(),
            'soon' => (int) $all->sum(fn ($r) => $r['sales']->filter(fn (Sale $s) => $s->due_at && $s->due_at->between(today(), today()->addDays(7)))->sum(fn (Sale $s) => $s->remaining())),
            'buckets' => collect(array_keys(Receivables::BUCKETS))->mapWithKeys(fn ($k) => [$k => (int) $all->sum(fn ($r) => $r['buckets'][$k])])->all(),
        ];

        $rows = $all
            ->when($search !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower($r['customer']->name), mb_strtolower($search))))
            ->when($status === 'overdue', fn ($c) => $c->where('overdue', '>', 0))
            ->when($status === 'current', fn ($c) => $c->where('overdue', 0))
            ->when($status === 'soon', fn ($c) => $c->filter(fn ($r) => $r['next_due'] && $r['next_due']->lte(today()->addDays(7))));

        $key = fn ($r) => match ($sort) {
            'name' => mb_strtolower($r['customer']->name),
            'last_reminder' => $r['last_reminder']?->created_at?->timestamp ?? 0,
            default => $r[$sort],
        };
        // Urutan kedua: tagihan terbesar dulu.
        $rows = $rows->sort(fn ($a, $b) => ($dir === 'asc' ? $key($a) <=> $key($b) : $key($b) <=> $key($a)) ?: $b['total'] <=> $a['total'])->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $receivables = new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        return view('receivables.index', compact('receivables', 'summary', 'search', 'status', 'sort', 'dir', 'perPage'));
    }

    /**
     * Catat bahwa pengingat dikirim. Tombol di halaman langsung membuka WhatsApp,
     * permintaan ini hanya mencatat; tanpa JavaScript pengguna dialihkan ke WhatsApp dari sini.
     */
    public function remind(Request $request, int $customerId): JsonResponse|RedirectResponse
    {
        $customer = Customer::findOrFail($customerId);
        $sales = Sale::open()->where('customer_id', $customer->id)->orderBy('due_at')->orderBy('sold_at')->get();
        $url = Receivables::whatsappUrl($customer, $sales);

        if ($sales->isEmpty() || ! $url) {
            $message = $sales->isEmpty() ? 'Pelanggan ini tidak punya tagihan.' : 'Nomor WhatsApp '.$customer->name.' belum diisi.';

            return $request->expectsJson() ? response()->json(['message' => $message], 422) : back()->with('error', $message);
        }

        PaymentReminder::create([
            'customer_id' => $customer->id,
            'user_id' => $request->user()->id,
            'amount' => (int) $sales->sum(fn (Sale $s) => $s->remaining()),
            'sale_count' => $sales->count(),
        ]);

        return $request->expectsJson() ? response()->json(['url' => $url]) : redirect()->away($url);
    }
}
