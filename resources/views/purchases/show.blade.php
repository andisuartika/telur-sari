@extends('layouts.app')

@section('title', 'Pembelian '.$purchase->purchased_at->format('d/m/Y'))
@section('heading', '')

@section('content')
@use('App\Support\Format')
@php
    $card = 'rounded-xl bg-white border border-gray-100 shadow-sm';
    $voided = (bool) $purchase->voided_at;
    $supplier = $purchase->supplier;

    [$stateLabel, $stateTone, $stateIcon] = match (true) {
        $voided => ['Dibatalkan', 'bg-rose-50 text-rose-600', 'ri-close-circle-line'],
        $untouched => ['Utuh', 'bg-emerald-50 text-emerald-600', 'ri-checkbox-circle-line'],
        default => ['Sebagian terpakai', 'bg-amber-50 text-amber-600', 'ri-error-warning-line'],
    };

    $credit = $purchase->isCredit();
    $payStatus = $purchase->paymentStatus();
    $hasPayments = $purchase->payments->whereNull('voided_at')->isNotEmpty();
    $paidPct = $purchase->total > 0 ? min(100, round($purchase->paid_amount / $purchase->total * 100)) : 0;

    [$payTitle, $payHint, $payIcon, $payTone] = match ($payStatus) {
        'voided' => ['Dibatalkan', 'Tidak ada hutang', 'ri-close-circle-line', 'bg-rose-50 text-rose-600'],
        'paid' => ['Lunas', $credit ? 'Hutang sudah dilunasi' : 'Dibayar '.mb_strtolower($purchase->method()->short()).' saat membeli', 'ri-checkbox-circle-line', 'bg-emerald-50 text-emerald-600'],
        'overdue' => ['Lewat tempo', 'Sisa '.Format::rupiah($purchase->remaining()).', jatuh tempo '.$purchase->due_at->format('d/m/Y'), 'ri-alarm-warning-line', 'bg-rose-50 text-rose-600'],
        default => ['Belum lunas', 'Sisa '.Format::rupiah($purchase->remaining()).', jatuh tempo '.$purchase->due_at?->format('d/m/Y'), 'ri-time-line', 'bg-amber-50 text-amber-600'],
    };

    $stats = [
        ['Total pembelian', Format::rupiah($purchase->total), $purchase->method()->label(), 'ri-money-dollar-circle-line', 'bg-indigo-50 text-primary', $voided ? 'line-through text-slate-400' : ''],
        ['Pembayaran', $payTitle, $payHint, $payIcon, $payTone, $payStatus === 'overdue' ? 'text-rose-600' : ''],
        ['Barang', $purchase->batches->count().' jenis', $purchase->batches->map(fn ($b) => $b->product->name)->implode(', '), 'ri-stack-line', 'bg-amber-50 text-amber-600', ''],
        ['Kondisi stok', $stateLabel, $voided ? 'Stok sudah dikosongkan' : ($untouched ? 'Belum ada yang terjual' : 'Sebagian sudah terjual atau disesuaikan'), $stateIcon, $stateTone, ''],
    ];
@endphp

{{-- Judul halaman --}}
<div class="flex flex-wrap items-start justify-between gap-4 mb-6">
    <div>
        <nav class="text-sm text-slate-400 mb-2">
            <a href="{{ route('purchases.index') }}" class="hover:text-primary">Pembelian</a>
            <i class="ri-arrow-right-s-line align-middle"></i>
            <span class="text-slate-500">Detail</span>
        </nav>
        <div class="flex flex-wrap items-center gap-3">
            <h4 class="text-2xl font-bold m-0">Pembelian {{ $purchase->invoice_no ? '#'.$purchase->invoice_no : 'tanpa nomor nota' }}</h4>
            <span class="inline-flex items-center gap-1 text-xs font-semibold rounded-full px-3 py-1 {{ $voided ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600' }}">
                <i class="{{ $voided ? 'ri-close-circle-line' : 'ri-checkbox-circle-line' }}"></i>{{ $voided ? 'Dibatalkan' : 'Aktif' }}
            </span>
        </div>
        <p class="text-slate-500 mt-1 mb-0"><i class="ri-calendar-line me-1"></i>{{ $purchase->purchased_at->translatedFormat('l, d F Y') }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('purchases.index') }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-arrow-left-line"></i>Kembali</a>
        @if (! $voided)
            @can('purchases.edit')
                <a href="{{ route('purchases.edit', $purchase->id) }}" data-modal-url="{{ route('purchases.edit', $purchase->id) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-white border border-gray-200 text-slate-600 hover:bg-gray-50"><i class="ri-edit-line"></i>Ubah</a>
            @endcan
        @endif
        @can('purchases.create')
            <a href="{{ route('purchases.create', ['supplier_id' => $supplier->id]) }}" data-modal-url="{{ route('purchases.create', ['supplier_id' => $supplier->id]) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-add-line text-lg"></i>Catat pembelian lagi</a>
        @endcan
    </div>
</div>

@if ($voided)
    <div class="flex items-start gap-3 rounded-xl border border-rose-100 bg-rose-50 text-rose-700 px-4 py-3 mb-6">
        <i class="ri-close-circle-line text-xl leading-none mt-0.5"></i>
        <p class="m-0">
            <span class="font-semibold">Dibatalkan pada {{ $purchase->voided_at->format('d/m/Y H:i') }}.</span>
            Alasan: {{ $purchase->void_reason }}. Stok dari pembelian ini sudah dikosongkan.
        </p>
    </div>
@endif

{{-- Ringkasan --}}
<div class="grid xl:grid-cols-4 sm:grid-cols-2 grid-cols-1 gap-5 mb-6">
    @foreach ($stats as [$label, $value, $hint, $icon, $tone, $valueTone])
        <div class="{{ $card }} p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-slate-500 text-sm font-medium m-0">{{ $label }}</p>
                    <h4 class="text-2xl font-bold mt-2 mb-0 truncate {{ $valueTone }}">{{ $value }}</h4>
                </div>
                <span class="shrink-0 size-11 rounded-xl inline-flex items-center justify-center text-2xl {{ $tone }}"><i class="{{ $icon }}"></i></span>
            </div>
            <p class="text-slate-400 text-xs mt-3 mb-0 truncate" title="{{ $hint }}">{{ $hint }}</p>
        </div>
    @endforeach
</div>

<div class="grid xl:grid-cols-3 gap-6 items-start">
    <div class="xl:col-span-2 space-y-6">
    {{-- Barang --}}
    <div class="{{ $card }} overflow-hidden">
        <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
            <h6 class="font-bold text-lg m-0">Barang dibeli</h6>
            <span class="text-sm text-slate-400">{{ $purchase->batches->count() }} baris, tiap baris menjadi satu batch stok</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                        <th class="text-start font-semibold py-3 ps-6 pe-4">Produk</th>
                        <th class="text-start font-semibold py-3 px-4">Jumlah masuk</th>
                        <th class="text-end font-semibold py-3 px-4">Harga beli</th>
                        <th class="text-end font-semibold py-3 px-4">Subtotal</th>
                        <th class="text-start font-semibold py-3 pe-6 ps-4 min-w-44">Sisa stok</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purchase->batches as $b)
                        @php
                            $p = $b->product;
                            $pct = $b->qty_in > 0 ? round($b->qty_remaining / $b->qty_in * 100) : 0;
                            [$barTone, $badge] = match (true) {
                                $voided => ['bg-gray-300', ['Dikosongkan', 'bg-gray-100 text-slate-500']],
                                $b->qty_remaining === $b->qty_in => ['bg-emerald-500', ['Utuh', 'bg-emerald-50 text-emerald-600']],
                                $b->qty_remaining === 0 => ['bg-gray-300', ['Habis', 'bg-gray-100 text-slate-500']],
                                default => ['bg-amber-500', ['Terpakai', 'bg-amber-50 text-amber-600']],
                            };
                        @endphp
                        <tr class="border-t border-gray-100 hover:bg-gray-50/60">
                            <td class="py-4 ps-6 pe-4">
                                <div class="flex items-center gap-3">
                                    <span class="size-10 rounded-xl bg-amber-50 text-amber-600 font-bold inline-flex items-center justify-center shrink-0">{{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}</span>
                                    <div class="min-w-0">
                                        <p class="font-semibold m-0">{{ $p->name }}</p>
                                        <p class="text-xs text-slate-400 m-0">{{ $b->units_per_pack > 1 ? "1 {$p->pack_unit} = {$b->units_per_pack} {$p->unit}" : 'Satuan: '.$p->unit }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap font-medium">{{ $p->format($b->qty_in, $b->units_per_pack) }}</td>
                            <td class="py-4 px-4 text-end whitespace-nowrap">
                                {{ Format::rupiah($b->price_per_pack) }}<span class="text-slate-400"> / {{ $b->units_per_pack > 1 ? $p->pack_unit : $p->unit }}</span>
                                @if ($b->suggested_price_per_pack)
                                    <p class="text-xs text-slate-400 m-0">Saran jual {{ Format::rupiah($b->suggested_price_per_pack) }}</p>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-end whitespace-nowrap font-semibold {{ $voided ? 'line-through text-slate-400' : '' }}">{{ Format::rupiah($b->total_cost) }}</td>
                            <td class="py-4 pe-6 ps-4">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <span class="font-medium whitespace-nowrap">{{ $p->format($b->qty_remaining, $b->units_per_pack) }}</span>
                                    <span class="text-xs font-semibold rounded-full px-2 py-0.5 {{ $badge[1] }}">{{ $badge[0] }}</span>
                                </div>
                                <div class="h-1.5 rounded-full bg-gray-100 overflow-hidden" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="h-full rounded-full {{ $barTone }}" style="width: {{ $pct }}%"></div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t border-gray-200 bg-gray-50/70">
                        <td colspan="3" class="py-4 ps-6 pe-4 text-end text-slate-500 font-medium">Total pembelian</td>
                        <td class="py-4 px-4 text-end text-lg font-extrabold whitespace-nowrap {{ $voided ? 'line-through text-slate-400' : '' }}">{{ Format::rupiah($purchase->total) }}</td>
                        <td class="pe-6"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Pembayaran --}}
    <div class="{{ $card }} overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
            <div class="flex items-center gap-3">
                <h6 class="font-bold text-lg m-0">Pembayaran</h6>
                <span class="text-xs font-semibold rounded-full px-3 py-1 bg-gray-100 text-slate-600">{{ $purchase->method()->short() }}</span>
            </div>
            @if ($credit && ! $voided && $purchase->remaining() > 0)
                @can('purchases.pay')
                    <a href="{{ route('purchases.pay.form', $purchase->id) }}" data-modal-url="{{ route('purchases.pay.form', $purchase->id) }}" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-primary hover:bg-primary-700 text-white"><i class="ri-hand-coin-line text-lg"></i>Bayar hutang</a>
                @endcan
            @endif
        </div>

        @if (! $credit)
            <div class="px-6 py-5 text-sm text-slate-600 flex items-center gap-3">
                <span class="size-10 rounded-xl bg-emerald-50 text-emerald-600 inline-flex items-center justify-center text-xl shrink-0"><i class="ri-checkbox-circle-line"></i></span>
                Dibayar {{ mb_strtolower($purchase->method()->short()) }} sebesar <strong class="mx-1">{{ Format::rupiah($purchase->total) }}</strong> pada {{ $purchase->purchased_at->format('d/m/Y') }}.
            </div>
        @else
            <div class="px-6 py-5">
                <div class="grid sm:grid-cols-4 gap-4 text-sm mb-4">
                    <div><p class="text-slate-400 m-0">Total</p><p class="font-bold m-0">{{ Format::rupiah($purchase->total) }}</p></div>
                    <div><p class="text-slate-400 m-0">Sudah dibayar</p><p class="font-bold text-emerald-600 m-0">{{ Format::rupiah($purchase->paid_amount) }}</p></div>
                    <div><p class="text-slate-400 m-0">Sisa hutang</p><p class="font-bold m-0 {{ $purchase->remaining() > 0 ? 'text-rose-600' : '' }}">{{ Format::rupiah($purchase->remaining()) }}</p></div>
                    <div><p class="text-slate-400 m-0">Jatuh tempo</p><p class="font-bold m-0 {{ $payStatus === 'overdue' ? 'text-rose-600' : '' }}">{{ $purchase->due_at?->format('d/m/Y') ?? '-' }}</p></div>
                </div>
                <div class="h-2 rounded-full bg-gray-100 overflow-hidden" role="progressbar" aria-valuenow="{{ $paidPct }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full {{ $payStatus === 'paid' ? 'bg-emerald-500' : 'bg-primary' }}" style="width: {{ $paidPct }}%"></div>
                </div>
            </div>

            @if ($purchase->payments->isEmpty())
                <p class="px-6 pb-6 m-0 text-sm text-slate-400">Belum ada pembayaran.</p>
            @else
                <div class="overflow-x-auto border-t border-gray-100">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 text-slate-500 text-xs uppercase tracking-wide">
                                <th class="text-start font-semibold py-3 ps-6 pe-4">Tanggal</th>
                                <th class="text-start font-semibold py-3 px-4">Cara</th>
                                <th class="text-end font-semibold py-3 px-4">Jumlah</th>
                                <th class="text-start font-semibold py-3 px-4">Catatan</th>
                                <th class="text-end font-semibold py-3 pe-6 ps-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($purchase->payments as $pay)
                                <tr class="border-t border-gray-100 {{ $pay->voided_at ? 'text-slate-400' : '' }}">
                                    <td class="py-3 ps-6 pe-4 whitespace-nowrap">{{ $pay->paid_at->format('d/m/Y') }}</td>
                                    <td class="py-3 px-4">{{ $pay->method === 'transfer' ? 'Transfer' : 'Tunai' }}</td>
                                    <td class="py-3 px-4 text-end font-semibold whitespace-nowrap {{ $pay->voided_at ? 'line-through' : '' }}">{{ Format::rupiah($pay->amount) }}</td>
                                    <td class="py-3 px-4">{{ $pay->voided_at ? 'Dibatalkan: '.$pay->void_reason : ($pay->note ?: '-') }}</td>
                                    <td class="py-3 pe-6 ps-4 text-end">
                                        @if (! $pay->voided_at)
                                            @can('purchases.pay')
                                                <form method="POST" action="{{ route('purchases.pay.void', [$purchase->id, $pay->id]) }}" data-confirm="Batalkan pembayaran ini? Sisa hutang akan dihitung ulang." data-confirm-label="Batalkan pembayaran" class="inline">
                                                    @csrf
                                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold bg-rose-50 text-rose-600 hover:bg-rose-100"><i class="ri-close-circle-line"></i>Batalkan</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </div>
    </div>

    {{-- Samping: informasi dan pembatalan --}}
    <div class="space-y-6">
        <div class="{{ $card }} p-6">
            <h6 class="font-bold text-lg mb-4">Informasi</h6>
            <dl class="space-y-4 text-sm m-0">
                @foreach ([
                    ['ri-file-list-3-line', 'Nomor nota supplier', $purchase->invoice_no ?: '-'],
                    ['ri-calendar-event-line', 'Tanggal beli', $purchase->purchased_at->format('d/m/Y')],
                    ['ri-sticky-note-line', 'Catatan', $purchase->note ?: '-'],
                    ['ri-time-line', 'Dicatat pada', $purchase->created_at->format('d/m/Y H:i')],
                ] as [$icon, $label, $value])
                    <div class="flex items-start gap-3">
                        <span class="size-9 rounded-lg bg-gray-50 text-slate-400 inline-flex items-center justify-center shrink-0 text-lg"><i class="{{ $icon }}"></i></span>
                        <div class="min-w-0">
                            <dt class="text-slate-400 text-xs">{{ $label }}</dt>
                            <dd class="m-0 font-semibold break-words">{{ $value }}</dd>
                        </div>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="{{ $card }} p-6">
            <div class="flex items-center justify-between gap-3 mb-4">
                <h6 class="font-bold text-lg m-0">Supplier</h6>
                <a href="{{ route('master.suppliers.show', $supplier->id) }}" class="text-sm font-semibold text-primary hover:underline">Lihat detail</a>
            </div>
            <div class="flex items-center gap-3">
                <span class="size-11 rounded-full bg-indigo-50 text-primary font-bold inline-flex items-center justify-center shrink-0 text-lg">{{ mb_strtoupper(mb_substr($supplier->name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <p class="font-semibold m-0 truncate">{{ $supplier->name }}</p>
                    <p class="text-slate-400 text-sm m-0 truncate">{{ $supplier->contact_name ?: ($supplier->phone ?: 'Kontak belum diisi') }}</p>
                </div>
            </div>
            @if ($supplier->whatsappUrl())
                <a href="{{ $supplier->whatsappUrl() }}" target="_blank" rel="noopener" class="mt-4 inline-flex w-full items-center justify-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-emerald-50 text-emerald-600 hover:bg-emerald-100"><i class="ri-whatsapp-line text-lg"></i>Chat {{ $supplier->whatsapp }}</a>
            @endif
        </div>

        @can('purchases.void')
            @unless ($voided)
                <div class="rounded-xl bg-white border border-rose-100 shadow-sm p-6">
                    <h6 class="font-bold text-lg mb-1 text-rose-600">Batalkan pembelian</h6>
                    @if ($untouched)
                        <p class="text-slate-500 text-sm">Pembelian dibatalkan, bukan dihapus: riwayatnya tetap ada dan stoknya dikosongkan. Hanya bisa selama stoknya belum terjual atau disesuaikan.</p>
                        <form method="POST" action="{{ route('purchases.void', $purchase->id) }}" data-confirm="Batalkan pembelian ini? Stok dari pembelian ini akan dikosongkan." data-confirm-label="Batalkan pembelian" class="space-y-3">
                            @csrf
                            <div>
                                <input type="text" name="reason" value="{{ old('reason') }}" placeholder="Alasan pembatalan (mis. salah input)" class="form-input w-full py-2 px-3 bg-white rounded-lg outline-none border border-gray-200 focus:border-rose-400 focus:ring-0">
                                @error('reason')<p class="mt-2 text-sm text-rose-600 m-0">{{ $message }}</p>@enderror
                            </div>
                            <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg px-5 py-2 font-semibold bg-rose-600 hover:bg-rose-700 text-white"><i class="ri-close-circle-line"></i>Batalkan pembelian</button>
                        </form>
                    @else
                        <p class="text-slate-500 text-sm m-0"><i class="ri-lock-line me-1"></i>Tidak bisa dibatalkan karena sebagian stoknya sudah terpakai. Kalau ada barang rusak atau selisih, gunakan penyesuaian stok.</p>
                    @endif
                </div>
            @endunless
        @endcan
    </div>
</div>
@endsection
