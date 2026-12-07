<?php

namespace App\Services;

use App\Enums\SaleStatus;
use App\Models\Batch;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Collection;

/** Hanya membaca data untuk dashboard. Tidak mengubah apa pun. */
class DashboardService
{
    public function __construct(private ReportService $reports) {}

    /**
     * Stok per produk, lengkap dengan batch yang masih ada isinya.
     *
     * @return Collection<int,array{type:Product,qty:int,cost:int,batches:Collection<int,Batch>}>
     */
    public function stockByType(): Collection
    {
        $batches = Batch::available()
            ->with(['purchase.supplier'])
            ->orderBy('received_at')
            ->orderBy('id')
            ->get()
            ->groupBy('product_id');

        return Product::where('is_active', true)->orderBy('name')->get()->map(fn (Product $type) => [
            'type' => $type,
            'qty' => (int) ($batches[$type->id] ?? collect())->sum('qty_remaining'),
            'cost' => (int) ($batches[$type->id] ?? collect())->sum('cost_remaining'),
            'batches' => $batches[$type->id] ?? collect(),
        ]);
    }

    /** Nota yang belum lunas, jatuh tempo terdekat di atas. */
    public function receivables(): Collection
    {
        return Sale::open()->with('customer')->orderByRaw('due_at is null')->orderBy('due_at')->orderBy('id')->get();
    }

    /**
     * @return array{total:int,overdue_total:int,overdue:Collection<int,Sale>,upcoming:Collection<int,Sale>}
     */
    public function receivableSummary(): array
    {
        $today = today();
        $sales = $this->receivables();
        $overdue = $sales->filter(fn (Sale $s) => $s->due_at && $s->due_at->lt($today))->values();

        return [
            'total' => (int) $sales->sum(fn (Sale $s) => $s->remaining()),
            'overdue_total' => (int) $overdue->sum(fn (Sale $s) => $s->remaining()),
            'overdue' => $overdue,
            'upcoming' => $sales->reject(fn (Sale $s) => $overdue->contains($s))->values(),
        ];
    }

    /**
     * Omzet dan laba kotor per hari untuk grafik, termasuk hari tanpa penjualan.
     *
     * @return array{labels:list<string>,revenue:list<int>,profit:list<int>}
     */
    public function trend(int $days = 14): array
    {
        $from = today()->subDays($days - 1);

        $sales = Sale::where('status', '!=', SaleStatus::Void->value)->whereDate('sold_at', '>=', $from)->get(['id', 'sold_at', 'total']);
        $costs = SaleItem::whereIn('sale_id', $sales->pluck('id'))->selectRaw('sale_id, sum(cost) as cost')->groupBy('sale_id')->pluck('cost', 'sale_id');

        $labels = $revenue = $profit = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $from->copy()->addDays($i);
            $daySales = $sales->filter(fn (Sale $s) => $s->sold_at->isSameDay($date));
            $total = (int) $daySales->sum('total');
            $labels[] = $date->format('d/m');
            $revenue[] = $total;
            $profit[] = $total - (int) $daySales->sum(fn (Sale $s) => $costs[$s->id] ?? 0);
        }

        return compact('labels', 'revenue', 'profit');
    }

    /** @return array<string,mixed> */
    public function overview(): array
    {
        $stock = $this->stockByType();

        return [
            'stock' => $stock,
            'stock_products' => $stock->filter(fn ($r) => $r['qty'] > 0)->count(),
            'stock_cost' => (int) $stock->sum('cost'),
            'receivable' => $this->receivableSummary(),
            'month' => $this->reports->summary(today()->startOfMonth()->toDateString(), today()->toDateString()),
            'trend' => $this->trend(),
            'month_label' => today()->translatedFormat('F Y'),
        ];
    }
}
