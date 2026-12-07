@php
    $menu = [
        ['Dashboard', 'ri-dashboard-line', 'dashboard', null],
        ['Master', 'ri-database-2-line', null, [
            ['Jenis Telur', 'master.egg-types.index'],
            ['Supplier', 'master.suppliers.index'],
            ['Pelanggan', 'master.customers.index'],
        ]],
        ['Pembelian', 'ri-shopping-basket-line', 'purchases.index', null],
        ['Penjualan', 'ri-shopping-cart-line', 'sales.index', null],
        ['Pembayaran', 'ri-money-dollar-circle-line', 'payments.index', null],
        ['Stok & Krat', 'ri-archive-line', 'stock.index', null],
        ['Pengeluaran', 'ri-wallet-3-line', 'expenses.index', null],
        ['Laporan', 'ri-bar-chart-box-line', 'reports.index', null],
    ];
@endphp

<nav id="sidebar" class="sidebar-wrapper sidebar-dark">
    <div class="sidebar-content">
        <div class="sidebar-brand">
            <a href="{{ route('dashboard') }}"><img src="{{ asset('assets/images/logo-light.png') }}" height="24" alt="Telur Sari"></a>
        </div>

        <ul class="sidebar-menu border-t border-white/10" data-simplebar style="height: calc(100% - 70px);">
            @foreach ($menu as [$label, $icon, $route, $children])
                @if ($children)
                    <li class="sidebar-dropdown">
                        <a href="javascript:void(0)"><i class="{{ $icon }} font-normal me-2"></i>{{ $label }}</a>
                        <div class="sidebar-submenu">
                            <ul>
                                @foreach ($children as [$childLabel, $childRoute])
                                    <li><a href="{{ Route::has($childRoute) ? route($childRoute) : '#' }}">{{ $childLabel }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </li>
                @else
                    <li class="{{ Route::is($route) ? 'active' : '' }}">
                        <a href="{{ Route::has($route) ? route($route) : '#' }}"><i class="{{ $icon }} font-normal me-2"></i>{{ $label }}</a>
                    </li>
                @endif
            @endforeach
        </ul>
    </div>
</nav>
