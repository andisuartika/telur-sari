@php
    [$payLabel, $payTone, $dotTone] = match ($__p->paymentStatus()) {
        'voided' => ['Dibatalkan', 'bg-gray-100 text-slate-500', 'bg-slate-400'],
        'paid' => ['Lunas', 'bg-emerald-50 text-emerald-700', 'bg-emerald-500'],
        'overdue' => ['Lewat tempo', 'bg-rose-50 text-rose-700', 'bg-rose-500'],
        default => ['Belum lunas', 'bg-amber-50 text-amber-700', 'bg-amber-500'],
    };
@endphp
<span class="inline-flex items-center justify-center gap-1.5 min-w-24 text-xs font-semibold rounded-full ps-2.5 pe-3 py-1 {{ $payTone }}"><span class="size-1.5 rounded-full {{ $dotTone }}"></span>{{ $payLabel }}</span>
