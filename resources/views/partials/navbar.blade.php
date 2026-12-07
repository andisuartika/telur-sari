<div class="top-header">
    <div class="header-bar flex justify-between">
        <div class="flex items-center space-x-1">
            <a href="{{ route('dashboard') }}" class="xl:hidden block me-2">@include('partials.brand', ['tone' => 'dark', 'size' => 40])</a>

            <a id="close-sidebar" class="size-8 inline-flex items-center justify-center tracking-wide align-middle duration-500 text-[20px] text-center bg-gray-50 hover:bg-gray-100 border border-gray-100 text-slate-900 rounded-full" href="javascript:void(0)">
                <i class="ri-menu-line"></i>
            </a>
        </div>

        <ul class="list-none mb-0 space-x-1">
            <li class="dropdown inline-block relative">
                <button data-dropdown-toggle="dropdown" class="dropdown-toggle items-center" type="button">
                    <span class="size-8 inline-flex items-center justify-center text-[20px] bg-gray-50 border border-gray-100 rounded-full"><i class="ri-user-line"></i></span>
                    <span class="ms-2 sm:inline-block hidden text-start leading-tight">
                        <span class="block font-semibold text-[15px]">{{ auth()->user()->name }}</span>
                        <span class="block text-xs text-slate-400">{{ auth()->user()->role?->name ?? 'Tanpa peran' }}</span>
                    </span>
                </button>
                <div class="dropdown-menu absolute inset-e-0 m-0 mt-4 z-10 w-44 rounded-md overflow-hidden bg-white shadow-sm hidden" onclick="event.stopPropagation();">
                    <ul class="py-2 text-start">
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full text-start font-medium py-1 px-4 hover:text-primary"><i class="ri-logout-circle-r-line me-2"></i>Keluar</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </li>
        </ul>
    </div>
</div>
