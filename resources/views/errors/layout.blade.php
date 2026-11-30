{{-- Halaman error sederhana. Pesan dari abort(404, '...') ditampilkan jika ada. --}}
@php
    $user = auth()->user();
    $home = $user ? $user->homeRoute() : route('login');
    $pesan = isset($exception) ? trim($exception->getMessage()) : '';
    // Pesan bawaan framework (bahasa Inggris) diganti teks default halaman.
    $pesan = in_array($pesan, ['', 'This action is unauthorized.', 'Not Found', 'Forbidden'], true) ? null : $pesan;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · @yield('title') · SIPERTA</title>
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 px-4 font-sans text-slate-900 antialiased">
    <main class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-[0_20px_40px_rgba(15,23,42,0.06)]">
        <span class="rounded-lg bg-brand-500 px-3 py-1.5 text-sm font-extrabold text-white">FT UNJ</span>
        <p class="mt-6 text-5xl font-extrabold text-slate-300">@yield('code')</p>
        <h1 class="mt-2 text-xl font-bold">@yield('title')</h1>
        <p class="mt-2 text-sm text-slate-500">{{ $pesan ?? trim($__env->yieldContent('message')) }}</p>
        <div class="mt-6 flex justify-center gap-3">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : $home }}" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Kembali</a>
            <a href="{{ $home }}" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-600">{{ $user ? 'Ke Beranda' : 'Ke Halaman Login' }}</a>
        </div>
    </main>
</body>
</html>
