{{--
    Layout Admin Portal. Acuan Figma: Admin Portal - FT UNJ (2003:8961 / 2003:9290).
    Section yang tersedia:
      - title       : judul tab browser
      - nav         : key menu aktif (overview|verifikasi|pengembalian|fasilitas|jadwal|laporan|pengguna)
      - breadcrumb  : teks breadcrumb setelah "Admin Portal"
      - content     : isi halaman
--}}
@php
    use App\Models\Peminjaman;
    use Illuminate\Support\Facades\Route;

    $user = auth()->user();
    $active = trim($__env->yieldContent('nav'));
    $link = fn (string $route) => Route::has($route) ? route($route) : null;
    $menungguCount = Peminjaman::where('status', Peminjaman::STATUS_MENUNGGU)->count();
    $dipinjamCount = Peminjaman::where('jenis', Peminjaman::JENIS_ALAT)->where('status', Peminjaman::STATUS_DIPINJAM)->count();

    $menus = [
        'overview' => ['label' => 'Overview / Stat Dashboard', 'icon' => 'layout-grid', 'href' => route('admin.dashboard')],
        'verifikasi' => ['label' => 'Verifikasi Peminjaman', 'icon' => 'clipboard-check', 'href' => $link('admin.verifikasi.index'), 'badge' => $menungguCount],
        'pengembalian' => ['label' => 'Pengembalian Alat', 'icon' => 'package-check', 'href' => $link('admin.pengembalian.index'), 'badge' => $dipinjamCount, 'badgeTone' => 'slate'],
        'fasilitas' => ['label' => 'Manajemen Ruangan & Alat', 'icon' => 'building', 'href' => $link('admin.fasilitas.index')],
        'jadwal' => ['label' => 'Jadwal & Kalender Penggunaan', 'icon' => 'calendar-days', 'href' => $link('admin.kalender.index')],
        'laporan' => ['label' => 'Laporan & Rekapitulasi', 'icon' => 'file-chart', 'href' => $link('admin.laporan.index')],
        'pengguna' => ['label' => 'Kelola Pengguna', 'icon' => 'users', 'href' => route('admin.users.index')],
    ];

    $initials = collect(preg_split('/\s+/', trim($user->nama)))->filter()->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin Portal') · Admin Portal FT UNJ</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">

{{-- Overlay sidebar (mobile) --}}
<div id="sidebar-backdrop" data-toggle-target="#admin-sidebar,#sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-slate-900/40 lg:hidden"></div>

{{-- ============ SIDEBAR ============ --}}
<aside id="admin-sidebar" data-toggle-class="max-lg:-translate-x-full"
       class="fixed inset-y-0 left-0 z-40 flex w-[280px] flex-col overflow-y-auto border-r border-slate-200 bg-white px-5 py-8 transition-transform max-lg:-translate-x-full" aria-label="Navigasi admin">
    <div class="flex items-center gap-2">
        <img src="{{ asset('images/logo-unj.png') }}" alt="Logo UNJ" class="size-12" width="48" height="48">
        <div>
            <p class="text-base leading-tight font-bold">Admin Portal - FT UNJ</p>
            <p class="mt-1 text-[10px] font-medium tracking-[0.12em] text-slate-500 uppercase">Fakultas Teknik</p>
        </div>
    </div>

    <p class="mt-10 text-[11px] font-medium tracking-wide text-slate-500 uppercase">Menu Utama</p>
    <nav class="mt-2 flex flex-col gap-2">
        @foreach ($menus as $key => $menu)
            @php $isActive = $active === $key; @endphp
            @if ($menu['href'])
                <a href="{{ $menu['href'] }}" @if ($isActive) aria-current="page" @endif
                   @class([
                       'flex items-center gap-3 rounded-lg px-3 py-4 text-[13px] transition',
                       'bg-admin-600 font-semibold text-white shadow-sm' => $isActive,
                       'text-slate-700 hover:bg-slate-100' => ! $isActive,
                   ])>
                    <x-icon :name="$menu['icon']" class="size-[18px] shrink-0" />
                    <span class="flex-1">{{ $menu['label'] }}</span>
                    @if (! empty($menu['badge']))
                        <span @class([
                            'rounded-md px-1.5 py-0.5 text-[11px] font-semibold',
                            'bg-white/20 text-white' => $isActive,
                            'bg-amber-50 text-amber-600' => ! $isActive && ($menu['badgeTone'] ?? 'amber') === 'amber',
                            'bg-slate-100 text-slate-600' => ! $isActive && ($menu['badgeTone'] ?? 'amber') === 'slate',
                        ])>{{ $menu['badge'] }}</span>
                    @endif
                </a>
            @else
                {{-- Modul belum dibuat: tampil non-aktif --}}
                <span class="flex cursor-not-allowed items-center gap-3 rounded-lg px-3 py-4 text-[13px] text-slate-400" title="Segera hadir">
                    <x-icon :name="$menu['icon']" class="size-[18px] shrink-0" />
                    <span class="flex-1">{{ $menu['label'] }}</span>
                    @if (! empty($menu['badge']))
                        <span class="rounded-md bg-amber-50 px-1.5 py-0.5 text-[11px] font-semibold text-amber-600">{{ $menu['badge'] }}</span>
                    @endif
                </span>
            @endif
        @endforeach
    </nav>

    <div class="mt-auto space-y-5 pt-6">
        <div class="rounded-xl bg-admin-50 p-4">
            <p class="text-[13px] font-semibold text-admin-700">Semua berawal dari verifikasi.</p>
            <p class="mt-2 text-xs leading-[18px] text-slate-600">Tinjau pengajuan agar kegiatan praktikum berjalan tepat waktu.</p>
            @if ($menus['verifikasi']['href'])
                <a href="{{ $menus['verifikasi']['href'] }}" class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-admin-700 hover:underline">
                    Lihat pengajuan <x-icon name="arrow-right" class="size-3.5" />
                </a>
            @endif
        </div>

        <div class="flex items-center gap-3">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-admin-100 text-[13px] font-bold text-admin-700">{{ $initials }}</span>
            <div class="min-w-0">
                <p class="truncate text-[13px] font-semibold">{{ $user->nama }}</p>
                <p class="truncate text-[11px] text-slate-500">{{ $user->prodi_organisasi ?? 'Administrator' }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg border border-slate-200 py-2.5 text-[13px] font-medium text-slate-700 hover:bg-slate-50">
                <x-icon name="log-out" class="size-4" /> Keluar
            </button>
        </form>
    </div>
</aside>

{{-- ============ KONTEN ============ --}}
<div class="flex min-h-screen flex-col lg:pl-[280px]">
    {{-- Topbar --}}
    <header class="flex items-center gap-4 px-5 pt-6 sm:px-8">
        <button type="button" data-toggle-target="#admin-sidebar,#sidebar-backdrop" class="rounded-lg border border-slate-200 bg-white p-2 lg:hidden" aria-label="Buka menu">
            <x-icon name="menu" class="size-5" />
        </button>

        <nav class="flex min-w-0 items-center gap-2 text-[13px]" aria-label="Breadcrumb">
            <x-icon name="layout-grid" class="size-4 shrink-0 text-slate-400" />
            <a href="{{ route('admin.dashboard') }}" class="text-slate-500 hover:text-slate-900">Admin Portal</a>
            <span class="text-slate-300">/</span>
            <span class="truncate font-medium">@yield('breadcrumb', 'Overview')</span>
        </nav>

        <div class="ml-auto flex items-center gap-3">
            <form method="GET" action="{{ route('admin.users.index') }}" class="relative hidden md:block" role="search">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" placeholder="Cari nama atau NIM/NIP pengguna..."
                       class="h-10 w-[350px] rounded-lg border border-slate-200 bg-white pr-4 pl-10 text-xs outline-none placeholder:text-slate-400 focus:border-admin-600 focus:ring-4 focus:ring-admin-100">
            </form>
            <button type="button" class="relative flex size-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50" aria-label="Notifikasi">
                <x-icon name="bell" class="size-5" />
                @if ($menungguCount > 0)
                    <span class="absolute top-2 right-2 size-2 rounded-full border-2 border-white bg-admin-600"></span>
                @endif
            </button>
        </div>
    </header>

    <main class="flex-1 px-5 pt-6 pb-8 sm:px-8">
        @if (session('success'))
            <div class="mb-6 flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                <x-icon name="circle-check" class="mt-0.5 size-4 shrink-0" /> <span>{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div class="mb-6 flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                <x-icon name="circle-alert" class="mt-0.5 size-4 shrink-0" /> <span>{{ session('error') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-6 flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                <x-icon name="circle-alert" class="mt-0.5 size-4 shrink-0" />
                {{-- Error 'aksi' = penolakan aturan bisnis (stok habis, bentrok, dll.), tampilkan pesannya langsung. --}}
                <span>{{ $errors->first('aksi') ?: 'Data belum tersimpan. Periksa kembali '.$errors->count().' isian yang ditandai merah.' }}</span>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="flex flex-col gap-1 px-5 pb-6 text-[11px] text-slate-400 sm:flex-row sm:justify-between sm:px-8">
        <p>&copy; {{ date('Y') }} Fakultas Teknik · Universitas Negeri Jakarta</p>
        <p>Terakhir diperbarui: {{ now()->format('H.i') }} WIB</p>
    </footer>
</div>
</body>
</html>
