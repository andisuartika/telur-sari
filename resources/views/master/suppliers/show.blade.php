@extends('layouts.app')

@section('title', $supplier->name)
@section('heading', '')

@section('content')
@use('App\Support\Format')
@php
    $card = 'rounded-xl bg-white border border-gray-100 shadow-sm';
    $stats = [
        ['Jumlah pembelian', number_format($stats['count'], 0, ',', '.'), 'Tidak termasuk yang dibatalkan', 'ri-shopping-basket-line', 'bg-indigo-50 text-primary'],
        ['Total belanja', Format::rupiah($stats['total']), 'Dari seluruh pembelian aktif', 'ri-money-dollar-circle-line', 'bg-emerald-50 text-emerald-600'],
        ['Pembelian terakhir', $stats['last'] ? \Illuminate\Support\Carbon::parse($stats['last'])->format('d/m/Y') : '-', $stats['last'] ? \Illuminate\Support\Carbon::parse($stats['last'])->diffForHumans() : 'Belum ada pembelian', 'ri-calendar-check-line', 'bg-amber-50 text-amber-600'],
        ['Hutang ke supplier', Format::rupiah($stats['debt']), $stats['overdue'] > 0 ? $stats['overdue'].' nota lewat jatuh tempo' : ($stats['debt'] > 0 ? 'Belum ada yang lewat tempo' : 'Tidak ada hutang'), 'ri-hand-coin-line', $stats['overdue'] > 0 ? 'bg-rose-50 text-rose-600' : 'bg-sky-50 text-sky-600'],
    ];
@endphp

{{-- Judul halaman --}}
<div class="flex flex-wrap items-start justify-between gap-4 mb-6">
    <div>
        <nav class="text-sm text-slate-400 mb-2">
            <a href="{{ route('master.suppliers.index') }}" class="hover:text-primary">Supplier</a>
            <i class="ri-arrow-right-s-line align-middle"></i>
            <span class="text-slate-500">Detail</span>
        </nav>
        <div class="flex items-center gap-4">
            <span class="size-14 rounded-2xl bg-indigo-50 text-primary font-bold text-2xl inline-flex items-center justify-center shrink-0">{{ mb_strtoupper(mb_substr($supplier->name, 0, 1)) }}</span>
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h4 class="text-2xl font-bold m-0">{{ $supplier->name }}</h4>
                    <span class="text-xs font-semibold rounded-full px-3 py-1 {{ $supplier->is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-gray-100 text-slate-500' }}">{{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
                <p class="text-slate-500 mt-1 mb-0"><i class="ri-map-pin-line me-1"></i>{{ $supplier->address ?: 'Alamat belum diisi' }}</p>
            </div>
        </div>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('master.suppliers.index') }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-arrow-left-line"></i>Kembali</a>
        @can('master.manage')
            <a href="{{ route('master.suppliers.edit', $supplier->id) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-edit-line"></i>Ubah data</a>
        @endcan
        @can('purchases.create')
            @if ($supplier->is_active)
                <a href="{{ route('purchases.create', ['supplier_id' => $supplier->id]) }}" data-modal-url="{{ route('purchases.create', ['supplier_id' => $supplier->id]) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Catat pembelian</a>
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
    {{-- Riwayat pembelian --}}
    <div class="{{ $card }} xl:col-span-2 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
            <h6 class="font-bold text-lg m-0">Riwayat pembelian</h6>
            <span class="text-sm text-slate-400">{{ number_format($purchases->total(), 0, ',', '.') }} transaksi</span>
        </div>

        @if ($purchases->isEmpty())
            <div class="text-center text-slate-400 py-14">
                <i class="ri-inbox-line text-4xl"></i>
                <p class="mt-2 mb-0">Belum ada pembelian dari supplier ini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                            <th class="text-start font-semibold py-3 ps-6 pe-4">Tanggal</th>
                            <th class="text-start font-semibold py-3 px-4">Barang</th>
                            <th class="text-end font-semibold py-3 px-4">Total</th>
                            <th class="text-start font-semibold py-3 px-4">Status</th>
                            <th class="text-end font-semibold py-3 pe-6 ps-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($purchases as $p)
                            @php $items = $p->batches->map(fn ($b) => $b->product->name.' '.$b->product->format($b->qty_in, $b->units_per_pack))->implode(', '); @endphp
                            <tr class="border-t border-gray-100 hover:bg-gray-50/60 {{ $p->voided_at ? 'text-slate-400' : '' }}">
                                <td class="py-4 ps-6 pe-4 whitespace-nowrap">
                                    <p class="font-semibold m-0">{{ $p->purchased_at->format('d/m/Y') }}</p>
                                    <p class="text-xs text-slate-400 m-0">{{ $p->invoice_no ? '#'.$p->invoice_no : 'Tanpa nomor nota' }}</p>
                                </td>
                                <td class="py-4 px-4 max-w-xs"><span class="block truncate" title="{{ $items }}">{{ $items }}</span></td>
                                <td class="py-4 px-4 text-end font-semibold whitespace-nowrap {{ $p->voided_at ? 'line-through' : '' }}">{{ Format::rupiah($p->total) }}</td>
                                <td class="py-4 px-4">
                                    @include('purchases._pay_badge', ['__p' => $p])
<div class="mt-1.5">@include('purchases._pay_method', ['__p' => $p])</div>
                                </td>
                                <td class="py-4 pe-6 ps-4 text-end">
                                    @can('purchases.view')
                                        <a href="{{ route('purchases.show', $p->id) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-eye-line"></i>Detail</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($purchases->hasPages())
                <div class="p-4 border-t border-gray-100">{{ $purchases->links() }}</div>
            @endif
        @endif
    </div>

    {{-- Samping: profil dan lokasi --}}
    <div class="space-y-6">
        <div class="{{ $card }} p-6">
            <h6 class="font-bold text-lg mb-4">Profil</h6>
            <dl class="space-y-4 text-sm m-0">
                <div class="flex items-start gap-3">
                    <span class="size-9 rounded-lg bg-gray-50 text-slate-400 inline-flex items-center justify-center shrink-0 text-lg"><i class="ri-user-3-line"></i></span>
                    <div class="min-w-0"><dt class="text-slate-400 text-xs">Kontak (PIC)</dt><dd class="m-0 font-semibold">{{ $supplier->contact_name ?: '-' }}</dd></div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="size-9 rounded-lg bg-emerald-50 text-emerald-600 inline-flex items-center justify-center shrink-0 text-lg"><i class="ri-whatsapp-line"></i></span>
                    <div class="min-w-0">
                        <dt class="text-slate-400 text-xs">WhatsApp</dt>
                        <dd class="m-0 font-semibold">
                            @if ($supplier->whatsappUrl())
                                <a href="{{ $supplier->whatsappUrl() }}" target="_blank" rel="noopener" class="text-emerald-600 hover:underline">{{ $supplier->whatsapp }}</a>
                            @else - @endif
                        </dd>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="size-9 rounded-lg bg-gray-50 text-slate-400 inline-flex items-center justify-center shrink-0 text-lg"><i class="ri-phone-line"></i></span>
                    <div class="min-w-0"><dt class="text-slate-400 text-xs">Telepon</dt><dd class="m-0 font-semibold">{{ $supplier->phone ?: '-' }}</dd></div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="size-9 rounded-lg bg-gray-50 text-slate-400 inline-flex items-center justify-center shrink-0 text-lg"><i class="ri-time-line"></i></span>
                    <div class="min-w-0"><dt class="text-slate-400 text-xs">Tempo bayar</dt><dd class="m-0 font-semibold">{{ $supplier->payment_term_days === null ? 'Tunai' : $supplier->payment_term_days.' hari' }}</dd></div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="size-9 rounded-lg bg-gray-50 text-slate-400 inline-flex items-center justify-center shrink-0 text-lg"><i class="ri-bank-card-line"></i></span>
                    <div class="min-w-0">
                        <dt class="text-slate-400 text-xs">Rekening</dt>
                        <dd class="m-0 font-semibold break-words">
                            @if ($supplier->bank_account_no)
                                {{ $supplier->bank_name }} {{ $supplier->bank_account_no }}
                                <span class="block font-normal text-slate-500">a.n. {{ $supplier->bank_account_name ?: '-' }}</span>
                            @else - @endif
                        </dd>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="size-9 rounded-lg bg-gray-50 text-slate-400 inline-flex items-center justify-center shrink-0 text-lg"><i class="ri-sticky-note-line"></i></span>
                    <div class="min-w-0"><dt class="text-slate-400 text-xs">Catatan</dt><dd class="m-0 break-words">{{ $supplier->notes ?: '-' }}</dd></div>
                </div>
            </dl>
        </div>

        <div class="{{ $card }} p-6">
            <div class="flex items-center justify-between gap-3 mb-4">
                <h6 class="font-bold text-lg m-0">Lokasi</h6>
                @if ($supplier->mapUrl())
                    <a href="{{ $supplier->mapUrl() }}" target="_blank" rel="noopener" class="text-sm font-semibold text-primary hover:underline"><i class="ri-external-link-line"></i>Google Maps</a>
                @endif
            </div>
            @if ($supplier->hasLocation())
                <div data-map-view data-lat="{{ $supplier->latitude }}" data-lng="{{ $supplier->longitude }}" data-images="{{ asset('assets/libs/leaflet/images') }}" class="h-64 rounded-lg border border-gray-200 overflow-hidden relative z-0 bg-gray-100"></div>
                <p class="text-xs text-slate-400 mt-2 mb-0">{{ $supplier->latitude }}, {{ $supplier->longitude }} · Peta: © OpenStreetMap</p>
            @else
                <div class="h-40 rounded-lg border border-dashed border-gray-200 flex flex-col items-center justify-center gap-1 text-slate-400 text-sm">
                    <i class="ri-map-pin-line text-2xl"></i>Titik lokasi belum diisi.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@if ($supplier->hasLocation())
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
