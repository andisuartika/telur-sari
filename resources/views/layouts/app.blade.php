@extends('layouts.base')

@section('body')
<div class="page-wrapper toggled">
    @include('partials.sidebar')

    <main class="page-content bg-gray-50">
        @include('partials.navbar')

        <div class="container-fluid relative px-3">
            <div class="layout-specing">
                @if (trim($__env->yieldContent('heading', $__env->yieldContent('title'))) !== '')
                    <h5 class="text-lg font-semibold">@yield('heading', View::yieldContent('title'))</h5>
                @endif

                @if (session('success'))
                    <div class="mt-4 rounded-md bg-green-50 text-green-700 px-4 py-3">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="mt-4 rounded-md bg-red-50 text-red-700 px-4 py-3">{{ session('error') }}</div>
                @endif

                <div class="mt-6">
                    @yield('content')
                </div>
            </div>
        </div>

        <footer class="shadow-sm bg-white px-6 py-4">
            <p class="mb-0 text-slate-400 sm:text-start text-center">© {{ date('Y') }} Telur Sari</p>
        </footer>
    </main>
</div>

@include('partials.modal')
@push('scripts')
    <script src="{{ asset('assets/js/combobox.js') }}?v={{ filemtime(public_path('assets/js/combobox.js')) }}"></script>
    <script src="{{ asset('assets/js/number-format.js') }}?v={{ filemtime(public_path('assets/js/number-format.js')) }}"></script>
    <script src="{{ asset('assets/js/purchase-form.js') }}?v={{ filemtime(public_path('assets/js/purchase-form.js')) }}"></script>
    <script src="{{ asset('assets/js/sale-form.js') }}?v={{ filemtime(public_path('assets/js/sale-form.js')) }}"></script>
    <script src="{{ asset('assets/js/payment-form.js') }}?v={{ filemtime(public_path('assets/js/payment-form.js')) }}"></script>
    <script src="{{ asset('assets/js/stock-form.js') }}?v={{ filemtime(public_path('assets/js/stock-form.js')) }}"></script>
    <script src="{{ asset('assets/js/table.js') }}?v={{ filemtime(public_path('assets/js/table.js')) }}"></script>
@endpush
@endsection
