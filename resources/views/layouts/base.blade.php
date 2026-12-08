<!DOCTYPE html>
<html lang="id" class="light scroll-smooth" dir="ltr">
    <head>
        <meta charset="UTF-8">
        <title>@yield('title', 'Telur Sari') - Telur Sari</title>
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon-64.png') }}">
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

        <link href="{{ asset('assets/libs/simplebar/simplebar.min.css') }}" rel="stylesheet">
        <link href="{{ asset('assets/libs/remixicon/fonts/remixicon.css') }}" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('assets/css/tailwind.css') }}?v={{ filemtime(public_path('assets/css/tailwind.css')) }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
    </head>

    <body class="font-nunito text-base text-slate-900 bg-white">
        @yield('body')

        @php
            $flashMessages = collect(['success' => 'success', 'status' => 'success', 'error' => 'error', 'warning' => 'warning', 'info' => 'info'])
                ->filter(fn ($icon, $key) => is_string(session($key)) && session($key) !== '')
                ->map(fn ($icon, $key) => [$icon, session($key)])->values();
        @endphp
        @if ($flashMessages->isNotEmpty())
            <script type="application/json" id="flash-messages">@json($flashMessages)</script>
        @endif

        <script src="{{ asset('assets/libs/simplebar/simplebar.min.js') }}"></script>
        <script src="{{ asset('assets/js/plugins.init.js') }}?v={{ filemtime(public_path('assets/js/plugins.init.js')) }}"></script>
        <script src="{{ asset('assets/js/app.js') }}?v={{ filemtime(public_path('assets/js/app.js')) }}"></script>
        @stack('scripts')
    </body>
</html>
