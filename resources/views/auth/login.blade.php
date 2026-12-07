@extends('layouts.base')

@section('title', 'Masuk')

@section('body')
<section class="relative overflow-hidden">
    <div class="absolute inset-0 bg-primary/2"></div>
    <div class="container-fluid relative">
        <div class="flex justify-center items-center min-h-screen px-4">
            <div class="w-full max-w-md bg-white shadow-sm rounded-md p-8 relative z-1">
                <div class="text-center mb-6">
                    <img src="{{ asset('favicon.svg') }}" class="mx-auto" width="64" height="64" alt="Telur Sari">
                    <h5 class="mt-4 text-2xl font-extrabold">Telur Sari</h5>
                    <p class="text-slate-400">Masuk untuk mengelola usaha</p>
                </div>

                <form method="POST" action="{{ route('login.store') }}" class="text-start">
                    @csrf

                    <div class="mb-4">
                        <label class="font-semibold" for="email">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                               class="form-input mt-3 w-full py-2 px-3 h-10 bg-transparent rounded outline-none border border-gray-200 focus:border-primary focus:ring-0">
                        @error('email')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="mb-4">
                        <label class="font-semibold" for="password">Kata sandi</label>
                        <input id="password" name="password" type="password" required
                               class="form-input mt-3 w-full py-2 px-3 h-10 bg-transparent rounded outline-none border border-gray-200 focus:border-primary focus:ring-0">
                    </div>

                    <div class="flex items-center mb-4">
                        <input id="remember" name="remember" type="checkbox" value="1" class="form-checkbox size-4 accent-primary me-2">
                        <label for="remember" class="text-slate-400">Ingat saya</label>
                    </div>

                    <button type="submit" class="py-2 px-5 inline-block tracking-wide border duration-500 text-base text-center bg-primary hover:bg-primary-700 border-primary hover:border-primary-700 text-white rounded-md w-full">Masuk</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
