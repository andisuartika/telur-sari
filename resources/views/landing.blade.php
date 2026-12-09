@php
    $name = $business['name'];
    $perPack = $products->first()?->units_per_pack ?? 30;
    $packUnit = $products->first()?->pack_unit ?? 'kerat';
    $orderUrl = $whatsapp ?? '#kontak';

    // Ukuran gambar telur dan saran pemakaian, ditebak dari nama produk.
    $sizeOf = fn (string $n) => match (true) {
        str_contains(strtolower($n), 'besar') => [1.0, 'Kuning telurnya besar. Pas untuk sarapan hotel dan menu telur utuh.'],
        str_contains(strtolower($n), 'kecil') => [0.74, 'Lebih hemat per butir. Pas untuk adonan kue dan masakan campuran.'],
        str_contains(strtolower($n), 'tanggung'), str_contains(strtolower($n), 'sedang') => [0.86, 'Ukuran yang paling sering dipesan warung dan rumah makan.'],
        default => [0.86, null],
    };
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $name }} · {{ $business['tagline'] }}</title>
    <meta name="description" content="{{ $name }} memasok telur ayam segar per {{ $packUnit }} untuk hotel, rumah makan, warung, dan katering. Pesan lewat WhatsApp.">
    <meta property="og:title" content="{{ $name }}: {{ $business['tagline'] }}">
    <meta property="og:description" content="Telur ayam segar, diantar per {{ $packUnit }}. Pesan lewat WhatsApp.">
    <meta property="og:image" content="{{ asset('images/logo.png') }}">
    <meta name="theme-color" content="#fbf6ec">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon-64.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    @fonts
    @vite('resources/css/app.css')
    <style>
        .tray { background: #d8c19c; box-shadow: inset 0 2px 0 #e9d7b6, 0 30px 60px -25px rgb(59 35 20 / .45), 0 8px 18px -8px rgb(59 35 20 / .3); }
        .cup { background: radial-gradient(circle at 50% 42%, #b99a6e 0 38%, #d3b98f 62%, #e4d0ac 100%); border-radius: 50%; display: grid; place-items: center; aspect-ratio: 1; }
        .egg { width: 74%; aspect-ratio: 4 / 5; border-radius: 50% 50% 50% 50% / 60% 60% 42% 42%; background: radial-gradient(circle at 34% 28%, #fff4e2 0 6%, var(--shell, #e7b98c) 34%, var(--shade, #b9773f) 100%); box-shadow: 0 3px 4px -1px rgb(59 35 20 / .35); }
        .grain { background-image: radial-gradient(rgb(59 35 20 / .05) 1px, transparent 1px); background-size: 4px 4px; }
        .display { font-variation-settings: 'SOFT' 100, 'WONK' 1; }
    </style>
</head>
<body class="bg-shell font-body text-cocoa antialiased selection:bg-yolk/40">

    {{-- Kepala halaman --}}
    <header class="mx-auto flex max-w-6xl items-center justify-between px-5 py-4 sm:px-8">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <img src="{{ asset('images/logo.png') }}" alt="" class="h-12 w-auto">
            <span class="font-display display text-xl font-semibold tracking-tight">{{ $name }}</span>
        </a>
        <nav class="flex items-center gap-1 text-sm font-medium sm:gap-2">
            <a href="#ukuran" class="hidden rounded-full px-3 py-2 hover:bg-straw/60 sm:block">Ukuran telur</a>
            <a href="#cara-pesan" class="hidden rounded-full px-3 py-2 hover:bg-straw/60 sm:block">Cara pesan</a>
            <a href="#kontak" class="hidden rounded-full px-3 py-2 hover:bg-straw/60 sm:block">Kontak</a>
            <a href="{{ $orderUrl }}" class="rounded-full bg-cocoa px-4 py-2 text-shell hover:bg-cocoa-soft">Pesan</a>
        </nav>
    </header>

    <main>
        {{-- Pembuka --}}
        <section class="mx-auto grid max-w-6xl items-center gap-14 px-5 pb-20 pt-10 sm:px-8 lg:grid-cols-[1.05fr_1fr] lg:pt-16">
            <div>
                <p class="mb-5 inline-flex items-center gap-2 text-sm font-semibold uppercase tracking-[0.14em] text-yolk-deep">
                    <span class="h-px w-8 bg-yolk-deep"></span>{{ $business['tagline'] }}
                </p>
                <h1 class="font-display display text-[2.9rem] font-semibold leading-[1.02] tracking-tight sm:text-6xl lg:text-[4.4rem]">
                    Telur ayam segar, diantar <em class="font-medium text-yolk-deep">per {{ $packUnit }}</em>.
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-cocoa-soft">
                    Kami memasok telur untuk hotel, rumah makan, warung, dan dapur katering.
                    Kirim pesanan lewat WhatsApp, telur kami antar ke tempat Anda.
                </p>
                <div class="mt-9 flex flex-wrap items-center gap-x-6 gap-y-4">
                    <a href="{{ $orderUrl }}" @if ($whatsapp) target="_blank" rel="noopener" @endif
                       class="inline-flex items-center gap-2.5 rounded-full bg-yolk px-6 py-3.5 font-semibold text-cocoa shadow-[0_6px_0_#d98500] transition hover:translate-y-0.5 hover:shadow-[0_4px_0_#d98500]">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.9 9.9 0 0 0 4.74 1.21c5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2Zm5.8 14.03c-.24.68-1.42 1.3-1.95 1.35-.5.05-.97.23-3.27-.68-2.77-1.09-4.52-3.93-4.66-4.11-.13-.18-1.1-1.47-1.1-2.8 0-1.33.7-1.98.95-2.25.24-.27.53-.34.71-.34l.51.01c.16.01.38-.06.6.46.23.54.77 1.87.84 2 .07.14.11.29.02.47-.09.18-.14.29-.27.45l-.41.47c-.13.14-.28.29-.12.56.16.27.7 1.16 1.51 1.88 1.04.93 1.92 1.21 2.19 1.35.27.14.43.11.59-.07.16-.18.68-.79.86-1.07.18-.27.36-.23.6-.14.25.09 1.57.74 1.84.88.27.13.45.2.51.31.07.11.07.65-.17 1.33Z"/></svg>
                        {{ $whatsapp ? 'Pesan lewat WhatsApp' : 'Hubungi kami' }}
                    </a>
                    <a href="#ukuran" class="font-semibold underline decoration-yolk decoration-2 underline-offset-[6px] hover:decoration-cocoa">Lihat ukuran telur</a>
                </div>
            </div>

            {{-- Satu kerat penuh: 30 butir --}}
            <figure class="relative mx-auto mb-12 w-full max-w-md lg:max-w-none">
                <div class="tray grain rotate-[-4deg] rounded-[2rem] p-4 sm:p-5" aria-hidden="true">
                    <div class="grid grid-cols-6 gap-1.5 sm:gap-2">
                        @for ($i = 0; $i < 30; $i++)
                            @php
                                $tone = [['#e9bd90', '#b87540'], ['#e3b083', '#a9683a'], ['#efc9a0', '#c0844e'], ['#e6b688', '#b06f3d']][($i * 7 + intdiv($i, 6)) % 4];
                            @endphp
                            <div class="cup"><div class="egg" style="--shell: {{ $tone[0] }}; --shade: {{ $tone[1] }}"></div></div>
                        @endfor
                    </div>
                </div>
                <figcaption class="absolute -bottom-16 left-4 rotate-[3deg] rounded-xl bg-cocoa px-4 py-3 text-shell shadow-lg sm:left-8">
                    <span class="block font-display display text-2xl font-semibold leading-none">1 {{ $packUnit }} = {{ $perPack }} butir</span>
                    <span class="mt-1 block text-xs text-straw">Satu {{ $packUnit }} penuh, seperti yang kami antar.</span>
                </figcaption>
            </figure>
        </section>

        {{-- Ketentuan singkat --}}
        <section class="border-y border-straw bg-[#f6eedd]">
            <dl class="mx-auto grid max-w-6xl divide-y divide-straw px-5 sm:px-8 md:grid-cols-3 md:divide-x md:divide-y-0">
                <div class="py-8 md:pr-8">
                    <dt class="font-display display text-4xl font-semibold">{{ $perPack }} butir</dt>
                    <dd class="mt-2 leading-relaxed text-cocoa-soft">dalam satu {{ $packUnit }}. Pesan per {{ $packUnit }}, atau eceran per butir kalau hanya perlu sedikit.</dd>
                </div>
                <div class="py-8 md:px-8">
                    <dt class="font-display display text-4xl font-semibold">Tempo {{ $dueDays }} hari</dt>
                    <dd class="mt-2 leading-relaxed text-cocoa-soft">untuk pelanggan tetap. Setiap pengantaran disertai nota, jadi tagihan mudah dicocokkan.</dd>
                </div>
                <div class="py-8 md:pl-8">
                    <dt class="font-display display text-4xl font-semibold">Krat dipinjamkan</dt>
                    <dd class="mt-2 leading-relaxed text-cocoa-soft">Telur datang di dalam krat. Krat kosong kami ambil lagi di pengantaran berikutnya.</dd>
                </div>
            </dl>
        </section>

        {{-- Ukuran telur (dari master produk) --}}
        @if ($products->isNotEmpty())
            <section id="ukuran" class="mx-auto max-w-6xl scroll-mt-6 px-5 py-20 sm:px-8 lg:py-28">
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <h2 class="max-w-xl font-display display text-4xl font-semibold leading-tight tracking-tight sm:text-5xl">Pilih ukuran yang cocok untuk dapur Anda.</h2>
                    <p class="max-w-sm text-cocoa-soft">Harga mengikuti harga kandang dan bisa berubah tiap hari. Tanyakan harga hari ini lewat WhatsApp.</p>
                </div>

                <ul class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($products as $product)
                        @php [$scale, $hint] = $sizeOf($product->name); @endphp
                        <li class="flex gap-6 rounded-3xl border border-straw bg-white/60 p-6">
                            <div class="flex h-28 w-20 shrink-0 items-end justify-center">
                                <svg viewBox="0 0 100 124" style="width: {{ round(80 * $scale) }}px" aria-hidden="true">
                                    <defs>
                                        <radialGradient id="egg{{ $loop->index }}" cx="0.36" cy="0.3" r="0.8">
                                            <stop offset="0" stop-color="#fff4e2"/><stop offset="0.35" stop-color="#e7b98c"/><stop offset="1" stop-color="#b47240"/>
                                        </radialGradient>
                                    </defs>
                                    <path d="M50 3C78 3 96 46 96 74c0 30-20 47-46 47S4 104 4 74C4 46 22 3 50 3Z" fill="url(#egg{{ $loop->index }})"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-display display text-2xl font-semibold">{{ $product->name }}</h3>
                                <p class="mt-1 text-sm font-semibold text-yolk-deep">{{ $product->packRule() }}</p>
                                @if ($hint)
                                    <p class="mt-3 leading-relaxed text-cocoa-soft">{{ $hint }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Cara pesan --}}
        <section id="cara-pesan" class="scroll-mt-6 bg-white/50 py-20 lg:py-28">
            <div class="mx-auto grid max-w-6xl gap-12 px-5 sm:px-8 lg:grid-cols-[0.8fr_1.2fr]">
                <div>
                    <h2 class="font-display display text-4xl font-semibold leading-tight tracking-tight sm:text-5xl">Cara pesan</h2>
                    <p class="mt-4 max-w-sm text-cocoa-soft">Tidak perlu akun atau aplikasi. Cukup satu chat.</p>
                </div>
                <ol class="divide-y divide-straw border-y border-straw">
                    @foreach ([
                        ['Kirim pesan', 'Tulis ukuran telur, jumlah '.$packUnit.', dan alamat pengantaran.'],
                        ['Kami konfirmasi', 'Kami balas dengan harga hari ini dan perkiraan jam telur sampai.'],
                        ['Telur sampai', 'Bayar tunai atau transfer saat telur diterima. Pelanggan tetap bisa bayar tempo.'],
                    ] as [$title, $text])
                        <li class="grid grid-cols-[3.5rem_1fr] gap-4 py-7">
                            <span class="font-display display text-5xl font-medium italic leading-none text-yolk-deep">{{ $loop->iteration }}</span>
                            <div>
                                <h3 class="text-xl font-semibold">{{ $title }}</h3>
                                <p class="mt-1.5 leading-relaxed text-cocoa-soft">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- Kontak --}}
        <section id="kontak" class="scroll-mt-6 bg-cocoa text-shell">
            <div class="mx-auto grid max-w-6xl gap-10 px-5 py-20 sm:px-8 lg:grid-cols-[1.3fr_1fr] lg:items-end lg:py-24">
                <div>
                    <p class="font-display display text-lg italic text-yolk">Hubungi kami</p>
                    <h2 class="mt-3 font-display display text-4xl font-semibold leading-tight tracking-tight sm:text-5xl">Mau jadi pelanggan tetap? Mulai dari satu {{ $packUnit }} dulu.</h2>
                    @if ($whatsapp)
                        <a href="{{ $whatsapp }}" target="_blank" rel="noopener"
                           class="mt-9 inline-flex items-center gap-2.5 rounded-full bg-yolk px-6 py-3.5 font-semibold text-cocoa shadow-[0_6px_0_#d98500] transition hover:translate-y-0.5 hover:shadow-[0_4px_0_#d98500]">
                            Chat {{ $name }} di WhatsApp
                        </a>
                    @endif
                </div>
                <dl class="space-y-5 text-straw lg:justify-self-end">
                    @if ($business['phone'])
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.14em] text-yolk">Telepon / WhatsApp</dt>
                            <dd class="mt-1 text-lg text-shell"><a href="tel:{{ preg_replace('/[^\d+]/', '', $business['phone']) }}" class="hover:underline">{{ $business['phone'] }}</a></dd>
                        </div>
                    @endif
                    @if ($business['address'])
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.14em] text-yolk">Alamat</dt>
                            <dd class="mt-1 max-w-xs text-lg leading-snug text-shell">{{ $business['address'] }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
            <div class="border-t border-white/10">
                <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-5 py-6 text-sm text-straw/70 sm:px-8">
                    <span>&copy; {{ now()->year }} {{ $name }}</span>
                    @auth
                        <a href="{{ route('dashboard') }}" class="hover:text-shell">Buka dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="hover:text-shell">Masuk staf</a>
                    @endauth
                </div>
            </div>
        </section>
    </main>
</body>
</html>
