{{-- Logo Telur Sari. $tone: 'light' (teks putih, untuk latar gelap) atau 'dark'. $size: tinggi ikon (px). --}}
@php($textColor = ($tone ?? 'dark') === 'light' ? 'text-white' : 'text-slate-900')
<span class="inline-flex items-center gap-2.5 {{ $textColor }}">
    <img src="{{ asset('favicon.svg') }}" height="{{ $size ?? 30 }}" width="{{ $size ?? 30 }}" alt="">
    <span class="font-extrabold tracking-tight leading-none" style="font-size: {{ ($size ?? 30) * 0.72 }}px">Telur Sari</span>
</span>
