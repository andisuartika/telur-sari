<nav id="sidebar" class="sidebar-wrapper sidebar-dark">
    <div class="sidebar-content">
        <div class="sidebar-brand" style="height: 104px;">
            <a href="{{ route('dashboard') }}">@include('partials.brand', ['tone' => 'light', 'size' => 84])</a>
        </div>

        <ul class="sidebar-menu border-t border-white/10" data-simplebar style="height: calc(100% - 104px);">
            {{-- Menu disaring dari izin peran pengguna (App\Support\Menu). Rute yang belum ada dinonaktifkan. --}}
            @foreach (\App\Support\Menu::visibleFor(auth()->user()) as $item)
                @if (isset($item['children']))
                    <li class="sidebar-dropdown">
                        <a href="javascript:void(0)"><i class="{{ $item['icon'] }} font-normal me-2"></i>{{ $item['label'] }}</a>
                        <div class="sidebar-submenu">
                            <ul>
                                @foreach ($item['children'] as $child)
                                    <li><a href="{{ Route::has($child['route']) ? route($child['route']) : 'javascript:void(0)' }}">{{ $child['label'] }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </li>
                @else
                    <li class="{{ Route::is($item['route']) ? 'active' : '' }}">
                        <a href="{{ Route::has($item['route']) ? route($item['route']) : 'javascript:void(0)' }}"><i class="{{ $item['icon'] }} font-normal me-2"></i>{{ $item['label'] }}</a>
                    </li>
                @endif
            @endforeach
        </ul>
    </div>
</nav>
