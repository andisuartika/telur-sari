@extends('layouts.app')

@section('title', $customer->name)
@section('heading', '')

@section('content')
@use('App\Support\Format')
@php
    $card = 'rounded-xl bg-white border border-gray-100 shadow-sm';
    $limit = $customer->credit_limit;
    $usedPct = $limit ? min(100, round($stats['receivable'] / $limit * 100)) : 0;
    $stats = [
        ['Jumlah nota', number_format($stats['count'], 0, ',', '.'), $stats['last'] ? 'Terakhir '.\Illuminate\Support\Carbon::parse($stats['last'])->format('d/m/Y') : 'Belum ada nota', 'ri-file-list-3-line', 'bg-indigo-50 text-primary'],
        ['Total belanja', Format::rupiah($stats['total']), 'Dari seluruh nota aktif', 'ri-money-dollar-circle-line', 'bg-emerald-50 text-emerald-600'],
        ['Piutang', Format::rupiah($stats['receivable']), $limit ? 'Batas '.Format::rupiah($limit).' ('.$usedPct.'% terpakai)' : 'Tanpa batas piutang', 'ri-hand-coin-line', $limit && $stats['receivable'] > $limit ? 'bg-rose-50 text-rose-600' : 'bg-sky-50 text-sky-600'],
        ['Lewat tempo', Format::rupiah($stats['overdue']), $stats['overdue_count'] > 0 ? $stats['overdue_count'].' nota perlu ditagih' : 'Tidak ada yang telat', 'ri-alarm-warning-line', $stats['overdue_count'] > 0 ? 'bg-rose-50 text-rose-600' : 'bg-gray-100 text-slate-400'],
    ];
@endphp

{{-- Judul halaman --}}
<div class="flex flex-wrap items-start justify-between gap-4 mb-6">
    <div>
        <nav class="text-sm text-slate-400 mb-2">
            <a href="{{ route('master.customers.index') }}" class="hover:text-primary">Pelanggan</a>
            <i class="ri-arrow-right-s-line align-middle"></i>
            <span class="text-slate-500">Detail</span>
        </nav>
        <div class="flex items-center gap-4">
            <span class="size-14 rounded-2xl bg-indigo-50 text-primary font-bold text-2xl inline-flex items-center justify-center shrink-0">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h4 class="text-2xl font-bold m-0">{{ $customer->name }}</h4>
                    <span class="text-xs font-semibold rounded-full px-3 py-1 {{ $customer->is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-gray-100 text-slate-500' }}">{{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
                <p class="text-slate-500 mt-1 mb-0"><i class="ri-map-pin-line me-1"></i>{{ $customer->address ?: 'Alamat belum diisi' }}</p>
            </div>
        </div>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('master.customers.index') }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-arrow-left-line"></i>Kembali</a>
        @can('master.manage')
            <a href="{{ route('master.customers.edit', $customer->id) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-edit-line"></i>Ubah data</a>
        @endcan
        @can('payments.create')
            <a href="{{ route('payments.create', ['customer_id' => $customer->id]) }}" data-modal-url="{{ route('payments.create', ['customer_id' => $customer->id, 'return_to' => route('master.customers.show', $customer->id, false)]) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-emerald-600 hover:bg-emerald-700 text-white"><i class="ri-hand-coin-line text-lg"></i>Terima pembayaran</a>
        @endcan
        @can('payments.remind')
            @if ($reminder['url'])
                <a href="{{ $reminder['url'] }}" target="_blank" rel="noopener" data-remind="{{ route('receivables.remind', $customer->id) }}"
                   title="{{ $reminder['last'] ? 'Terakhir diingatkan '.$reminder['last']->created_at->diffForHumans() : 'Belum pernah diingatkan' }}"
                   class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-emerald-200 text-emerald-700 hover:bg-emerald-50"><i class="ri-whatsapp-line text-lg"></i>Ingatkan tagihan</a>
            @endif
        @endcan
        @can('sales.create')
            @if ($customer->is_active)
                <a href="{{ route('sales.create', ['customer_id' => $customer->id]) }}" data-modal-url="{{ route('sales.create', ['customer_id' => $customer->id]) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Buat penjualan</a>
            @endif
        @endcan
    </div>
</div>

{{-- Ringkasan --}}
<div class="grid xl:grid-cols-4 sm:grid-cols-2 grid-cols-1 gap-5 mb-6">
    @foreach ($stats as [$label, $value, $hint, $icon, $tone])
        <div class="{{ $card }} p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-slate-500 text-sm font-medium m-0">{{ $label }}</p>
                    <h4 class="text-2xl font-bold mt-2 mb-0 truncate">{{ $value }}</h4>
                </div>
                <span class="shrink-0 size-11 rounded-xl inline-flex items-center justify-center text-2xl {{ $tone }}"><i class="{{ $icon }}"></i></span>
            </div>
            <p class="text-slate-400 text-xs mt-3 mb-0">{{ $hint }}</p>
        </div>
    @endforeach
</div>

<div class="grid xl:grid-cols-3 gap-6 items-start">
    <div class="xl:col-span-2 space-y-6">
    {{-- Riwayat penjualan --}}
    <div class="{{ $card }} overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
            <h6 class="font-bold text-lg m-0">Riwayat penjualan</h6>
            <span class="text-sm text-slate-400">{{ number_format($sales->total(), 0, ',', '.') }} nota</span>
        </div>

        @if ($sales->isEmpty())
            <div class="text-center text-slate-400 py-14">
                <i class="ri-inbox-line text-4xl"></i>
                <p class="mt-2 mb-0">Belum ada penjualan ke pelanggan ini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm [&_td]:align-middle">
                    <thead>
                        <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                            <th class="text-start font-semibold py-3 ps-6 pe-4">Nota</th>
                            <th class="text-start font-semibold py-3 px-4">Barang</th>
                            <th class="text-end font-semibold py-3 px-4">Total</th>
                            <th class="text-start font-semibold py-3 pe-4 ps-8">Status</th>
                            <th class="text-end font-semibold py-3 pe-6 ps-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sales as $s)
                            @php
                                $voided = $s->status === \App\Enums\SaleStatus::Void;
                                $items = $s->items->map(fn ($i) => $i->product->name.' '.$i->product->format($i->total_units, $i->units_per_pack))->implode(', ');
                            @endphp
                            <tr class="border-t border-gray-100 hover:bg-gray-50/60 {{ $voided ? 'text-slate-400' : '' }}">
                                <td class="py-3.5 ps-6 pe-4 whitespace-nowrap">
                                    <a href="{{ route('sales.show', $s->id) }}" class="font-semibold hover:text-primary">{{ $s->number }}</a>
                                    <p class="text-xs text-slate-400 m-0">{{ $s->sold_at->format('d/m/Y') }}</p>
                                </td>
                                <td class="py-3.5 px-4 max-w-xs"><span class="block truncate" title="{{ $items }}">{{ $items }}</span></td>
                                <td class="py-3.5 px-4 text-end font-bold whitespace-nowrap {{ $voided ? 'line-through font-semibold' : '' }}">{{ Format::rupiah($s->total) }}</td>
                                <td class="py-3.5 pe-4 ps-8 whitespace-nowrap">
                                    @include('sales._badge', ['__s' => $s])
                                    @if (! $voided && $s->remaining() > 0)<p class="text-xs m-0 mt-1.5 {{ $s->paymentStatus() === 'overdue' ? 'text-rose-600 font-semibold' : 'text-slate-400' }}">sisa {{ Format::rupiah($s->remaining()) }} · tempo {{ $s->due_at?->format('d/m') }}</p>@endif
                                </td>
                                <td class="py-3.5 pe-6 ps-4 text-end">
                                    @can('sales.view')
                                        <a href="{{ route('sales.show', $s->id) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-eye-line"></i>Detail</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($sales->hasPages())
                <div class="p-4 border-t border-gray-100">{{ $sales->links() }}</div>
            @endif
        @endif
    </div>

    {{-- Riwayat pembayaran --}}
    <div class="{{ $card }} overflow-hidden">
        <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
            <h6 class="font-bold text-lg m-0">Pembayaran terakhir</h6>
            <span class="text-sm text-slate-400">10 terbaru</span>
        </div>
        @if ($payments->isEmpty())
            <p class="px-6 py-8 m-0 text-sm text-slate-400 text-center">Belum ada pembayaran dari pelanggan ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <tbody>
                        @foreach ($payments as $pay)
                            <tr class="border-t first:border-t-0 border-gray-100 {{ $pay->voided_at ? 'text-slate-400' : '' }}">
                                <td class="py-3 ps-6 pe-4 whitespace-nowrap">{{ $pay->paid_at->format('d/m/Y') }}</td>
                                <td class="py-3 px-4">{{ $pay->method->label() }}</td>
                                <td class="py-3 px-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($pay->allocations as $al)
                                            <a href="{{ route('sales.show', $al->sale_id) }}" class="rounded-full bg-gray-100 text-slate-600 hover:text-primary text-xs font-semibold px-2.5 py-1">{{ $al->sale->number }}</a>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="py-3 pe-6 ps-4 text-end font-semibold whitespace-nowrap {{ $pay->voided_at ? 'line-through' : '' }}">{{ Format::rupiah($pay->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    </div>

    {{-- Samping: krat, profil, dan lokasi --}}
    <div class="space-y-6">
        <div class="{{ $card }} p-6">
            <div class="flex items-center justify-between gap-3 mb-4">
                <h6 class="font-bold text-lg m-0">Krat di pelanggan</h6>
                @can('stock.trays')
                    <a href="{{ route('trays.create', ['customer_id' => $customer->id]) }}" data-modal-url="{{ route('trays.create', ['customer_id' => $customer->id, 'return_to' => route('master.customers.show', $customer->id, false)]) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-add-line"></i>Catat krat</a>
                @endcan
            </div>
            <div class="grid grid-cols-2 gap-3">
                @foreach ([['Kertas', $trays['paper'], 'bg-amber-50 text-amber-600'], ['Plastik', $trays['plastic'], 'bg-sky-50 text-sky-600']] as [$label, $qty, $tone])
                    <div class="rounded-xl border border-gray-100 p-4 flex items-center gap-3">
                        <span class="size-10 rounded-lg inline-flex items-center justify-center text-xl {{ $tone }}"><i class="ri-inbox-archive-line"></i></span>
                        <div>
                            <p class="text-xs text-slate-400 m-0">{{ $label }}</p>
                            <p class="text-xl font-bold m-0">{{ number_format($qty, 0, ',', '.') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($trays['recent']->isNotEmpty())
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 mt-5 mb-2">Gerak terakhir</p>
                <ul class="divide-y divide-gray-100 text-sm m-0 p-0 list-none">
                    @foreach ($trays['recent'] as $m)
                        <li class="py-2 flex items-center justify-between gap-3">
                            <span class="min-w-0">
                                <span class="font-semibold">{{ $m->tray_type === \App\Enums\TrayType::Paper ? 'Kertas' : 'Plastik' }}</span>
                                <span class="block text-xs text-slate-400 truncate">{{ $m->moved_at->format('d/m/Y') }} · {{ $m->sale ? $m->sale->number : ($m->note ?: 'Dicatat manual') }}</span>
                            </span>
                            <span class="whitespace-nowrap text-end text-xs">
                                @if ($m->qty_out)<span class="text-rose-600 font-semibold">+{{ $m->qty_out }} keluar</span>@endif
                                @if ($m->qty_in)<span class="text-emerald-600 font-semibold ms-1">−{{ $m->qty_in }} kembali</span>@endif
                            </span>
                        </li>
                    @endforeach
                </ul>
                @can('stock.view')
                    <a href="{{ route('trays.index', ['tab' => 'riwayat', 'q' => $customer->name]) }}" class="mt-3 inline-block text-sm font-semibold text-primary hover:underline">Semua riwayat krat</a>
                @endcan
            @else
                <p class="text-sm text-slate-400 mt-4 mb-0">Belum ada catatan krat.</p>
            @endif
        </div>

        <div class="{{ $card }} p-6">
            <h6 class="font-bold text-lg mb-4">Profil</h6>
            <dl class="space-y-4 text-sm m-0">
                <div class="flex items-start gap-3">
                    <span class="size-9 rounded-lg bg-gray-50 text-slate-400 inline-flex items-center justify-center shrink-0 text-lg"><i class="ri-user-3-line"></i></span>
                    <div class="min-w-0"><dt class="text-slate-400 text-xs">Kontak (PIC)</dt><dd class="m-0 font-semibold">{{ $customer->contact_name ?: '-' }}</dd></div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="size-9 rounded-lg bg-emerald-50 text-emerald-600 inline-flex items-center justify-center shrink-0 text-lg"><i class="ri-whatsapp-line"></i></span>
                    <div class="min-w-0">
                        <dt class="text-slate-400 text-xs">WhatsApp</dt>
                        <dd class="m-0 font-semibold">
                            @if ($customer->whatsappUrl())
                                <a href="{{ $customer->whatsappUrl() }}" target="_blank" rel="noopener" class="text-emerald-600 hover:underline">{{ $customer->whatsapp }}</a>
                            @else - @endif
                        </dd>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="size-9 rounded-lg bg-gray-50 text-slate-400 inline-flex items-center justify-center shrink-0 text-lg"><i class="ri-phone-line"></i></span>
                    <div class="min-w-0"><dt class="text-slate-400 text-xs">Telepon</dt><dd class="m-0 font-semibold">{{ $customer->phone ?: '-' }}</dd></div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="size-9 rounded-lg bg-gray-50 text-slate-400 inline-flex items-center justify-center shrink-0 text-lg"><i class="ri-price-tag-3-line"></i></span>
                    <div class="min-w-0"><dt class="text-slate-400 text-xs">Jenis pelanggan</dt><dd class="m-0 font-semibold">{{ $customer->customer_type ?: '-' }}</dd></div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="size-9 rounded-lg bg-gray-50 text-slate-400 inline-flex items-center justify-center shrink-0 text-lg"><i class="ri-time-line"></i></span>
                    <div class="min-w-0"><dt class="text-slate-400 text-xs">Tempo bayar</dt><dd class="m-0 font-semibold">{{ ($customer->payment_term_days ?? config('telur.default_due_days')).' hari' }}@if ($customer->payment_term_days === null) <span class="font-normal text-slate-400">(bawaan)</span>@endif</dd></div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="size-9 rounded-lg bg-gray-50 text-slate-400 inline-flex items-center justify-center shrink-0 text-lg"><i class="ri-shield-check-line"></i></span>
                    <div class="min-w-0"><dt class="text-slate-400 text-xs">Batas piutang</dt><dd class="m-0 font-semibold">{{ $customer->credit_limit ? Format::rupiah($customer->credit_limit) : 'Tanpa batas' }}</dd></div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="size-9 rounded-lg bg-gray-50 text-slate-400 inline-flex items-center justify-center shrink-0 text-lg"><i class="ri-sticky-note-line"></i></span>
                    <div class="min-w-0"><dt class="text-slate-400 text-xs">Catatan</dt><dd class="m-0 break-words">{{ $customer->notes ?: '-' }}</dd></div>
                </div>
            </dl>
        </div>

        <div class="{{ $card }} p-6">
            <div class="flex items-center justify-between gap-3 mb-4">
                <h6 class="font-bold text-lg m-0">Lokasi</h6>
                @if ($customer->mapUrl())
                    <a href="{{ $customer->mapUrl() }}" target="_blank" rel="noopener" class="text-sm font-semibold text-primary hover:underline"><i class="ri-external-link-line"></i>Google Maps</a>
                @endif
            </div>
            @if ($customer->hasLocation())
                <div data-map-view data-lat="{{ $customer->latitude }}" data-lng="{{ $customer->longitude }}" data-images="{{ asset('assets/libs/leaflet/images') }}" class="h-64 rounded-lg border border-gray-200 overflow-hidden relative z-0 bg-gray-100"></div>
                <p class="text-xs text-slate-400 mt-2 mb-0">{{ $customer->latitude }}, {{ $customer->longitude }} · Peta: © OpenStreetMap</p>
            @else
                <div class="h-40 rounded-lg border border-dashed border-gray-200 flex flex-col items-center justify-center gap-1 text-slate-400 text-sm">
                    <i class="ri-map-pin-line text-2xl"></i>Titik lokasi belum diisi.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@if ($customer->hasLocation())
    @push('styles')
        <link rel="stylesheet" href="{{ asset('assets/libs/leaflet/leaflet.css') }}">
    @endpush
    @push('scripts')
        <script src="{{ asset('assets/libs/leaflet/leaflet.js') }}"></script>
        <script>
            document.querySelectorAll('[data-map-view]').forEach((el) => {
                L.Icon.Default.imagePath = el.dataset.images + '/';
                const pos = [parseFloat(el.dataset.lat), parseFloat(el.dataset.lng)];
                const map = L.map(el, { scrollWheelZoom: false }).setView(pos, 15);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
                L.marker(pos).addTo(map);
            });
        </script>
    @endpush
@endif
