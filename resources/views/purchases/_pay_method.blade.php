@php
    $mIcon = match ($__p->payment_method) {
        'transfer' => 'ri-bank-line',
        'credit' => 'ri-calendar-schedule-line',
        default => 'ri-money-dollar-circle-line',
    };
    $mOverdue = $__p->paymentStatus() === 'overdue';
@endphp
<span class="inline-flex items-center gap-1.5 text-xs {{ $mOverdue ? 'text-rose-600 font-semibold' : 'text-slate-500' }}">
    <i class="{{ $mIcon }} text-sm {{ $mOverdue ? '' : 'text-slate-400' }}"></i>{{ $__p->method()->short() }}@if ($__p->isCredit() && ! $__p->voided_at && $__p->remaining() > 0)<span class="text-slate-300">·</span>sisa {{ \App\Support\Format::rupiah($__p->remaining()) }}<span class="text-slate-300">·</span>tempo {{ $__p->due_at?->format('d/m') }}@endif
</span>
