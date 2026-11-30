{{--
    Layout area peminjam. Acuan Figma: BERANDA (2003:6427) dan TATA CARA (2003:8300).
    @section('nav', 'beranda|ruangan|alat|status|panduan') menandai menu aktif.
    @section('navVariant', 'dark') membuat header gelap (dipakai di Beranda). Default: terang.
--}}
@php
    use Illuminate\Support\Facades\Route;

    $user = auth()->user();
    $variant = trim($__env->yieldContent('navVariant')) ?: 'light';
    $dark = $variant === 'dark';
    $active = trim($__env->yieldContent('nav'));
    $link = fn (string $route, string $fallback) => Route::has($route) ? route($route) : $fallback;

    $menus = [
        'beranda' => ['label' => 'Beranda', 'href' => route('dashboard')],
        'ruangan' => ['label' => 'Daftar Ruangan', 'href' => $link('katalog.ruangan', route('dashboard').'#status-fasilitas')],
        'alat' => ['label' => 'Daftar Alat', 'href' => $link('katalog.alat', route('dashboard').'#status-fasilitas')],
        'status' => ['label' => 'Status Peminjaman', 'href' => $link('peminjaman.index', route('dashboard').'#ringkasan')],
        'panduan' => ['label' => 'Tata Cara', 'href' => route('panduan')],
    ];

    $initials = collect(preg_split('/\s+/', trim($user->nama)))->filter()->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $idLabel = $user->isAdmin() ? 'NIP' : 'NIM';
    $tautan = config('siperta.tautan');
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') · SIPERTA FT UNJ</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">

{{-- ============ HEADER ============ --}}
<header @class([
    'relative z-30 border-b border-slate-200',
    'bg-slate-900 text-white' => $dark,
    'bg-white text-slate-900' => ! $dark,
])>
    <div class="mx-auto flex max-w-[1440px] items-center justify-between gap-6 px-5 py-4 sm:px-10 lg:px-20 lg:py-6">
        {{-- Brand --}}
        <a href="{{ route('dashboard') }}" class="flex items-center gap-4">
            <span class="flex h-12 w-14 items-center justify-center rounded-lg lg:h-16 lg:w-[76px]">
                <img src="{{ asset('images/logo-unj.png') }}" alt="Logo Universitas Negeri Jakarta" class="size-10 lg:size-12" width="48" height="48">
            </span>
            <span class="flex flex-col gap-0.5">
                <span class="text-base leading-[19px] font-bold">Fakultas Teknik</span>
                <span class="text-xs leading-[15px] text-slate-500">Universitas Negeri Jakarta</span>
            </span>
        </a>

        {{-- Menu desktop --}}
        <nav class="hidden items-center gap-8 lg:flex" aria-label="Menu utama">
            @foreach ($menus as $key => $menu)
                @php $isActive = $active === $key; @endphp
                <a href="{{ $menu['href'] }}" @if ($isActive) aria-current="page" @endif
                   @class([
                       'flex flex-col items-center gap-1.5 transition',
                       'text-sm font-semibold' => $isActive,
                       'text-[15px] font-medium' => ! $isActive,
                       'text-slate-300 hover:text-white' => $dark && ! $isActive,
                       'text-slate-500 hover:text-slate-900' => ! $dark && ! $isActive,
                   ])>
                    <span class="leading-[18px]">{{ $menu['label'] }}</span>
                    @if ($isActive)
                        <span @class(['h-0.5 w-6 rounded-full', 'bg-white' => $dark, 'bg-slate-900' => ! $dark])></span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="flex items-center gap-3">
            {{-- Profil + menu akun --}}
            <details class="group relative">
                <summary class="flex cursor-pointer list-none items-center gap-3 rounded-lg p-1 [&::-webkit-details-marker]:hidden">
                    <span class="flex size-9 items-center justify-center rounded-full border border-slate-200 bg-brand-500 text-xs font-bold text-white">{{ $initials }}</span>
                    <span class="hidden flex-col gap-0.5 text-left sm:flex">
                        <span class="text-sm leading-[17px] font-semibold">{{ $user->nama }}</span>
                        <span class="text-xs leading-[15px] text-slate-400">{{ $idLabel }}: {{ $user->nim_nip }}</span>
                    </span>
                </summary>
                <div class="absolute right-0 mt-2 w-60 rounded-xl border border-slate-200 bg-white p-2 text-slate-700 shadow-lg">
                    <div class="border-b border-slate-100 px-3 py-2">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $user->nama }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $user->prodi_organisasi ?? $user->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="mt-1">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                            <x-icon name="log-out" class="size-4" />
                            Keluar
                        </button>
                    </form>
                </div>
            </details>

            {{-- Toggle menu mobile --}}
            <button type="button" data-toggle-target="#mobile-nav" aria-controls="mobile-nav" aria-expanded="false"
                    @class(['rounded-lg p-2 lg:hidden', 'hover:bg-slate-800' => $dark, 'hover:bg-slate-100' => ! $dark])
                    aria-label="Buka menu">
                <x-icon name="menu" class="size-6" />
            </button>
        </div>
    </div>

    {{-- Menu mobile --}}
    <nav id="mobile-nav" class="hidden border-t px-5 pb-4 sm:px-10 lg:hidden {{ $dark ? 'border-slate-800' : 'border-slate-100' }}" aria-label="Menu utama (mobile)">
        @foreach ($menus as $key => $menu)
            <a href="{{ $menu['href'] }}" @class([
                'block rounded-lg px-3 py-2.5 text-sm',
                'font-semibold' => $active === $key,
                'bg-slate-800' => $dark && $active === $key,
                'bg-slate-100' => ! $dark && $active === $key,
                'text-slate-300' => $dark && $active !== $key,
                'text-slate-600' => ! $dark && $active !== $key,
            ])>{{ $menu['label'] }}</a>
        @endforeach
    </nav>
</header>

<main>
    @if (session('success') || session('error'))
        <div class="mx-auto max-w-[1440px] px-5 pt-6 sm:px-10 lg:px-20">
            @if (session('success'))
                <div class="flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                    <x-icon name="circle-check" class="mt-0.5 size-4 shrink-0" /> <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    <x-icon name="circle-alert" class="mt-0.5 size-4 shrink-0" /> <span>{{ session('error') }}</span>
                </div>
            @endif
        </div>
    @endif

    @yield('content')
</main>

{{-- ============ FOOTER ============ --}}
<footer class="bg-slate-900 text-white">
    <div class="mx-auto max-w-[1440px] px-5 pt-16 pb-8 sm:px-10 lg:px-20">
        <div class="flex flex-col gap-10 lg:flex-row lg:justify-between">
            <div class="flex max-w-[880px] flex-col gap-4">
                <span class="w-fit rounded-lg bg-brand-500 px-3 py-2 text-lg leading-[22px] font-extrabold">FT UNJ</span>
                <p class="text-xl leading-[29px] font-bold sm:text-2xl">Fakultas Teknik - Universitas Negeri Jakarta</p>
                <p class="text-sm leading-[21px] text-slate-400">{{ config('siperta.kontak.alamat') }}</p>
            </div>

            <div class="flex gap-16">
                <div class="flex flex-col gap-4">
                    <p class="text-base font-bold">Layanan</p>
                    <a href="{{ $menus['ruangan']['href'] }}" class="text-sm text-slate-400 hover:text-white">Peminjaman Ruangan</a>
                    <a href="{{ $menus['alat']['href'] }}" class="text-sm text-slate-400 hover:text-white">Peminjaman Alat</a>
                    <a href="{{ $menus['status']['href'] }}" class="text-sm text-slate-400 hover:text-white">Status Peminjaman</a>
                </div>
                <div class="flex flex-col gap-4">
                    <p class="text-base font-bold">Institusi</p>
                    @if ($tautan['website'])
                        <a href="{{ $tautan['website'] }}" target="_blank" rel="noopener" class="text-sm text-slate-400 hover:text-white">Tentang FT UNJ</a>
                    @endif
                    <a href="{{ route('panduan') }}#bantuan" class="text-sm text-slate-400 hover:text-white">Kontak</a>
                    <a href="{{ route('panduan') }}#faq" class="text-sm text-slate-400 hover:text-white">FAQ</a>
                </div>
            </div>
        </div>

        <div class="mt-8 flex flex-col gap-4 border-t border-slate-800 pt-8 text-sm text-slate-400 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} Sistem Peminjaman Fasilitas FT UNJ. All rights reserved.</p>
            <div class="flex gap-6">
                @foreach (['instagram' => 'Instagram', 'youtube' => 'YouTube', 'website' => 'Website Resmi'] as $key => $label)
                    @if ($tautan[$key])
                        <a href="{{ $tautan[$key] }}" target="_blank" rel="noopener" class="hover:text-white">{{ $label }}</a>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
</footer>
</body>
</html>
