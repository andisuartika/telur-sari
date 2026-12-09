@extends('layouts.app')

@section('title', 'Tagihan')
@section('heading', '')

@section('content')
@use('App\Support\Format')
@use('App\Support\Receivables')
@php
    $card = 'rounded-xl bg-white border border-gray-100 shadow-sm';
    $filtered = $search !== '' || $status !== 'all';
    $cards = [
        ['Total piutang', Format::rupiah($summary['total']), $summary['customers'].' pelanggan punya tagihan', 'ri-hand-coin-line', 'bg-indigo-50 text-primary', ''],
        ['Lewat jatuh tempo', Format::rupiah($summary['overdue']), $summary['overdue_customers'] ? $summary['overdue_customers'].' pelanggan menunggak' : 'Tidak ada yang telat', 'ri-alarm-warning-line', $summary['overdue'] ? 'bg-rose-50 text-rose-600' : 'bg-gray-100 text-slate-400', $summary['overdue'] ? 'text-rose-600' : ''],
        ['Jatuh tempo 7 hari', Format::rupiah($summary['soon']), 'Sampai '.today()->addDays(7)->format('d/m/Y'), 'ri-calendar-event-line', 'bg-amber-50 text-amber-600', ''],
        ['Belum jatuh tempo', Format::rupiah($summary['buckets']['current']), 'Tagihan yang masih berjalan', 'ri-time-line', 'bg-emerald-50 text-emerald-600', ''],
    ];
    $tones = ['current' => 'bg-emerald-500', 'd7' => 'bg-amber-400', 'd30' => 'bg-orange-500', 'older' => 'bg-rose-600'];
@endphp
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h4 class="text-2xl font-bold m-0">Tagihan</h4>
        <p class="text-slate-500 mt-1 mb-0">Piutang per pelanggan, umur tagihan, dan pengingat lewat WhatsApp.</p>
    </div>
</div>

<div class="grid xl:grid-cols-4 sm:grid-cols-2 gap-5 mb-6">
    @foreach ($cards as [$label, $value, $hint, $icon, $tone, $valueTone])
        <div class="{{ $card }} p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-slate-500 text-sm font-medium m-0">{{ $label }}</p>
                    <h4 class="text-2xl font-bold mt-2 mb-0 truncate {{ $valueTone }}">{{ $value }}</h4>
                </div>
                <span class="shrink-0 size-11 rounded-xl inline-flex items-center justify-center text-2xl {{ $tone }}"><i class="{{ $icon }}"></i></span>
            </div>
            <p class="text-slate-400 text-xs mt-3 mb-0">{{ $hint }}</p>
        </div>
    @endforeach
</div>

@if ($summary['total'] > 0)
    <div class="{{ $card }} p-5 mb-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h6 class="font-bold m-0">Umur piutang</h6>
            <span class="text-xs text-slate-400">Dihitung dari tanggal jatuh tempo tiap nota</span>
        </div>
        <div class="flex h-3 rounded-full overflow-hidden bg-gray-100" role="img" aria-label="Umur piutang">
            @foreach (Receivables::BUCKETS as $key => $label)
                @if ($summary['buckets'][$key] > 0)
                    <div class="{{ $tones[$key] }}" style="width: {{ round($summary['buckets'][$key] / $summary['total'] * 100, 2) }}%" title="{{ $label }}: {{ Format::rupiah($summary['buckets'][$key]) }}"></div>
                @endif
            @endforeach
        </div>
        <div class="grid sm:grid-cols-4 gap-3 mt-4">
            @foreach (Receivables::BUCKETS as $key => $label)
                <div class="flex items-start gap-2">
                    <span class="mt-1.5 size-2.5 rounded-full shrink-0 {{ $tones[$key] }}"></span>
                    <div>
                        <p class="text-xs text-slate-500 m-0">{{ $label }}</p>
                        <p class="font-bold m-0">{{ Format::rupiah($summary['buckets'][$key]) }} <span class="text-xs font-normal text-slate-400">{{ round($summary['buckets'][$key] / $summary['total'] * 100) }}%</span></p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

<div class="{{ $card }}">
    @include('partials.table-toolbar', ['placeholder' => 'Cari pelanggan...', 'filtersView' => 'receivables._filters'])

    @if ($receivables->isEmpty())
        <div class="text-center text-slate-400 py-16">
            <i class="ri-checkbox-circle-line text-5xl"></i>
            <p class="mt-2 mb-0">{{ $filtered ? 'Tidak ada tagihan yang cocok dengan filter.' : 'Semua tagihan sudah lunas.' }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm [&_td]:align-middle">
                <thead>
                    <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                        @include('partials.sort-th', ['label' => 'Pelanggan', 'key' => 'name', 'thClass' => 'ps-6'])
                        <th class="text-start font-semibold py-3 px-4">Nota belum lunas</th>
                        @include('partials.sort-th', ['label' => 'Umur', 'key' => 'days_late'])
                        @include('partials.sort-th', ['label' => 'Lewat tempo', 'key' => 'overdue', 'align' => 'end'])
                        @include('partials.sort-th', ['label' => 'Total tagihan', 'key' => 'total', 'align' => 'end'])
                        @include('partials.sort-th', ['label' => 'Diingatkan', 'key' => 'last_reminder'])
                        <th class="text-end font-semibold py-3 pe-6 ps-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($receivables as $r)
                        @php
                            $c = $r['customer'];
                            $waUrl = Receivables::whatsappUrl($c, $r['sales']);
                            $shown = $r['sales']->take(3);
                        @endphp
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60">
                            <td class="py-3.5 ps-6 pe-4">
                                <a href="{{ route('master.customers.show', $c->id) }}" class="flex items-center gap-3 hover:text-primary">
                                    <span class="size-9 rounded-full {{ $r['overdue'] ? 'bg-rose-50 text-rose-600' : 'bg-indigo-50 text-primary' }} font-bold inline-flex items-center justify-center shrink-0">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                                    <span class="min-w-0">
                                        <span class="block font-semibold">{{ $c->name }}</span>
                                        @if ($c->whatsapp)
                                            <span class="block text-xs text-slate-400"><i class="ri-whatsapp-line text-emerald-600"></i> {{ $c->whatsapp }}</span>
                                        @else
                                            <span class="block text-xs text-amber-600">Nomor WA belum diisi</span>
                                        @endif
                                    </span>
                                </a>
                            </td>
                            <td class="py-3.5 px-4 max-w-xs">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($shown as $s)
                                        @php $late = Receivables::daysLate($s); @endphp
                                        <a href="{{ route('sales.show', $s->id) }}" title="Sisa {{ Format::rupiah($s->remaining()) }} · jatuh tempo {{ $s->due_at?->format('d/m/Y') ?? '-' }}"
                                           class="rounded-full text-xs font-semibold px-2.5 py-1 {{ $late ? 'bg-rose-50 text-rose-600 hover:bg-rose-100' : 'bg-gray-100 text-slate-600 hover:text-primary' }}">{{ $s->number }}</a>
                                    @endforeach
                                    @if ($r['sales']->count() > 3)
                                        <a href="{{ route('master.customers.show', $c->id) }}" class="rounded-full bg-gray-100 text-slate-500 text-xs font-semibold px-2.5 py-1 hover:text-primary">+{{ $r['sales']->count() - 3 }} lagi</a>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if ($r['days_late'] > 30)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold rounded-full ps-2.5 pe-3 py-1 bg-rose-50 text-rose-700"><span class="size-1.5 rounded-full bg-rose-600"></span>Telat {{ $r['days_late'] }} hari</span>
                                @elseif ($r['days_late'] > 0)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold rounded-full ps-2.5 pe-3 py-1 {{ $r['days_late'] > 7 ? 'bg-orange-50 text-orange-700' : 'bg-amber-50 text-amber-700' }}"><span class="size-1.5 rounded-full {{ $r['days_late'] > 7 ? 'bg-orange-500' : 'bg-amber-400' }}"></span>Telat {{ $r['days_late'] }} hari</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold rounded-full ps-2.5 pe-3 py-1 bg-emerald-50 text-emerald-700"><span class="size-1.5 rounded-full bg-emerald-500"></span>Belum jatuh tempo</span>
                                @endif
                                @if ($r['next_due'])
                                    <p class="text-xs text-slate-400 mt-1 mb-0">{{ $r['next_due']->isToday() ? 'Jatuh tempo hari ini' : 'Berikutnya '.$r['next_due']->format('d/m/Y') }}</p>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap font-semibold {{ $r['overdue'] ? 'text-rose-600' : 'text-slate-400' }}">{{ $r['overdue'] ? Format::rupiah($r['overdue']) : '-' }}</td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap">
                                <p class="font-bold m-0">{{ Format::rupiah($r['total']) }}</p>
                                <p class="text-xs text-slate-400 m-0">{{ $r['sales']->count() }} nota</p>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if ($rem = $r['last_reminder'])
                                    <p class="m-0" title="{{ $rem->created_at->format('d/m/Y H:i') }}">{{ $rem->created_at->diffForHumans() }}</p>
                                    <p class="text-xs text-slate-400 m-0">{{ $rem->user?->name ?? 'Pengguna dihapus' }}</p>
                                @else
                                    <span class="text-slate-400">Belum pernah</span>
                                @endif
                            </td>
                            <td class="py-3.5 pe-6 ps-4 text-end whitespace-nowrap">
                                @can('payments.create')
                                    <a href="{{ route('payments.create', ['customer_id' => $c->id, 'return_to' => route('receivables.index', absolute: false)]) }}" data-modal-url="{{ route('payments.create', ['customer_id' => $c->id, 'return_to' => route('receivables.index', absolute: false)]) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-hand-coin-line"></i>Terima</a>
                                @endcan
                                @can('payments.remind')
                                    @if ($waUrl)
                                        <a href="{{ $waUrl }}" target="_blank" rel="noopener" data-remind="{{ route('receivables.remind', $c->id) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700"><i class="ri-whatsapp-line"></i>Ingatkan</a>
                                    @else
                                        <a href="{{ route('master.customers.index', ['q' => $c->name]) }}" title="Isi nomor WhatsApp pelanggan dulu" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-gray-100 text-slate-400 hover:text-slate-600"><i class="ri-whatsapp-line"></i>Isi nomor</a>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-t border-gray-100 text-sm text-slate-500">
            <span>Menampilkan {{ $receivables->firstItem() }}–{{ $receivables->lastItem() }} dari {{ number_format($receivables->total(), 0, ',', '.') }} pelanggan</span>
            @if ($receivables->hasPages())
                <div>{{ $receivables->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
