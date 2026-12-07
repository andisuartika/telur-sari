@extends(auth()->check() ? 'layouts.app' : 'layouts.base')

@section('title', 'Tidak punya akses')
@section('heading', '')

@section(auth()->check() ? 'content' : 'body')
<div class="rounded-xl bg-white border border-gray-100 shadow-sm p-12 text-center max-w-xl mx-auto mt-6">
    <i class="ri-lock-2-line text-5xl text-amber-500"></i>
    <h4 class="text-xl font-bold mt-3">Anda tidak punya akses ke halaman ini</h4>
    <p class="text-slate-500 mt-2">{{ $exception->getMessage() ?: 'Hubungi pemilik usaha bila Anda merasa seharusnya bisa membukanya.' }}</p>
    @auth
        <form method="POST" action="{{ route('logout') }}" class="mt-5">
            @csrf
            <a href="{{ route('dashboard') }}" class="inline-flex rounded-lg px-5 py-2 font-semibold bg-primary hover:bg-primary-700 text-white">Ke halaman awal</a>
        </form>
    @endauth
</div>
@endsection
