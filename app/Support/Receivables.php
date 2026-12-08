<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\PaymentReminder;
use App\Models\Sale;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Piutang per pelanggan dan umur piutangnya, plus teks pengingat WhatsApp.
 * Umur dihitung dari jatuh tempo: belum jatuh tempo, telat 1–7 hari, 8–30 hari, lebih dari 30 hari.
 */
class Receivables
{
    public const BUCKETS = [
        'current' => 'Belum jatuh tempo',
        'd7' => 'Telat 1–7 hari',
        'd30' => 'Telat 8–30 hari',
        'older' => 'Telat > 30 hari',
    ];

    /** Hari telat dari jatuh tempo (0 bila belum jatuh tempo atau tanpa jatuh tempo). */
    public static function daysLate(Sale $sale, ?Carbon $today = null): int
    {
        $today ??= today();

        return $sale->due_at && $sale->due_at->lt($today) ? (int) $sale->due_at->diffInDays($today) : 0;
    }

    public static function bucket(Sale $sale): string
    {
        $late = self::daysLate($sale);

        return match (true) {
            $late === 0 => 'current',
            $late <= 7 => 'd7',
            $late <= 30 => 'd30',
            default => 'older',
        };
    }

    /**
     * Satu baris per pelanggan yang masih punya tagihan.
     *
     * @return Collection<int, array{customer:Customer, sales:Collection<int,Sale>, total:int, overdue:int, buckets:array<string,int>, days_late:int, next_due:?Carbon, last_reminder:?PaymentReminder}>
     */
    public static function byCustomer(): Collection
    {
        $sales = Sale::open()->with('customer')->orderBy('due_at')->orderBy('sold_at')->get();
        $last = PaymentReminder::whereIn('customer_id', $sales->pluck('customer_id')->unique())
            ->with('user')->latest('created_at')->latest('id')->get()->unique('customer_id')->keyBy('customer_id');

        return $sales->groupBy('customer_id')->map(function (Collection $open) use ($last) {
            $buckets = array_fill_keys(array_keys(self::BUCKETS), 0);
            foreach ($open as $s) {
                $buckets[self::bucket($s)] += $s->remaining();
            }
            $customer = $open->first()->customer;

            return [
                'customer' => $customer,
                'sales' => $open->values(),
                'total' => (int) $open->sum(fn (Sale $s) => $s->remaining()),
                'overdue' => $buckets['d7'] + $buckets['d30'] + $buckets['older'],
                'buckets' => $buckets,
                'days_late' => (int) $open->max(fn (Sale $s) => self::daysLate($s)),
                'next_due' => $open->filter(fn (Sale $s) => $s->due_at && $s->due_at->gte(today()))->min('due_at'),
                'last_reminder' => $last->get($customer->id),
            ];
        })->values();
    }

    /** Teks pengingat tagihan untuk dikirim lewat WhatsApp. */
    public static function message(Customer $customer, Collection $sales): string
    {
        $business = config('telur.business');
        $lines = $sales->values()->map(function (Sale $s, int $i) {
            $late = self::daysLate($s);
            $due = match (true) {
                ! $s->due_at => '',
                $late > 0 => ', lewat jatuh tempo '.$late.' hari',
                $s->due_at->isToday() => ', jatuh tempo hari ini',
                default => ', jatuh tempo '.$s->due_at->format('d/m/Y'),
            };

            return ($i + 1).'. '.$s->number.' ('.$s->sold_at->format('d/m/Y').') sisa '.Format::rupiah($s->remaining()).$due;
        });

        $total = (int) $sales->sum(fn (Sale $s) => $s->remaining());

        return "Halo {$customer->name},\n"
            ."kami dari {$business['name']} ingin mengingatkan tagihan yang belum lunas:\n\n"
            .$lines->implode("\n")
            ."\n\nTotal tagihan: ".Format::rupiah($total)
            .($business['bank'] ? "\nPembayaran transfer ke: ".$business['bank'] : '')
            ."\n\nMohon abaikan pesan ini bila sudah dibayar. Terima kasih.";
    }

    public static function whatsappUrl(Customer $customer, Collection $sales): ?string
    {
        $base = $customer->whatsappUrl();

        return $base ? $base.'?text='.rawurlencode(self::message($customer, $sales)) : null;
    }
}
