<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · SIPERTA</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
{{-- Ornamen latar (Figma: bg-pattern) --}}
<div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
    <div class="absolute -left-[100px] -top-[100px] size-[400px] rounded-full bg-[#DC2626]/10"></div>
    <div class="absolute -top-[50px] right-[40px] size-[200px] rounded-full bg-[#DC2626]/5"></div>
    <div class="absolute -bottom-[76px] right-[40px] size-[300px] rounded-full bg-[#0F172A]/5"></div>
</div>

<main class="relative flex min-h-screen items-center justify-center px-4 py-10">
    <div class="w-full max-w-[480px] rounded-2xl bg-white px-6 py-10 shadow-[0_4px_6px_rgba(0,0,0,0.05),0_20px_40px_rgba(0,0,0,0.10)] sm:p-12">
        {{-- Branding --}}
        <div class="flex flex-col items-center text-center">
            <span class="rounded-lg bg-brand-500 px-4 py-2 text-lg leading-[22px] font-extrabold text-white">FT UNJ</span>
            <p class="mt-4 text-sm leading-[21px] font-medium">Fakultas Teknik - Universitas Negeri Jakarta</p>
        </div>

        {{-- Header --}}
        <div class="mt-8">
            <h1 class="text-2xl leading-[29px] font-bold">Masuk ke Akun Anda</h1>
            <p class="mt-2 text-sm leading-[21px] text-slate-500">Gunakan Nomor Induk Mahasiswa (NIM)/Nomor Induk Pegawai (NIP) dan Kata Sandi (Password).</p>
        </div>

        @if (session('status'))
            <div class="mt-6 flex items-start gap-2 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800" role="status">
                {{-- Lucide: circle-check --}}
                <svg xmlns="http://www.w3.org/2000/svg" class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-6 flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                {{-- Lucide: circle-alert --}}
                <svg xmlns="http://www.w3.org/2000/svg" class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                <ul class="space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-6" novalidate>
            @csrf

            <div class="space-y-5">
                {{-- NIM / NIP --}}
                <div>
                    <label for="nim_nip" class="mb-2 block text-sm leading-[17px] font-medium">NIM / NIP</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-slate-500">
                            {{-- Lucide: user --}}
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </span>
                        <input id="nim_nip" name="nim_nip" type="text" inputmode="numeric" autocomplete="username" autofocus required
                               value="{{ old('nim_nip') }}" placeholder="Contoh: 1519625067"
                               @class([
                                   'block h-11 w-full rounded-xl border bg-slate-50 pl-12 pr-4 text-sm outline-none transition placeholder:text-slate-400 focus:bg-white focus:ring-4',
                                   'border-red-400 focus:border-red-500 focus:ring-red-100' => $errors->has('nim_nip'),
                                   'border-slate-200 focus:border-brand-500 focus:ring-brand-100' => ! $errors->has('nim_nip'),
                               ])>
                    </div>
                </div>

                {{-- Password --}}
                <div>
                    <label for="password" class="mb-2 block text-sm leading-[17px] font-medium">Kata Sandi (Password)</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-slate-500">
                            {{-- Lucide: lock --}}
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </span>
                        <input id="password" name="password" type="password" autocomplete="current-password" required
                               placeholder="Masukkan kata sandi Anda"
                               @class([
                                   'block h-11 w-full rounded-xl border bg-slate-50 pl-12 pr-12 text-sm outline-none transition placeholder:text-slate-400 focus:bg-white focus:ring-4',
                                   'border-red-400 focus:border-red-500 focus:ring-red-100' => $errors->has('password'),
                                   'border-slate-200 focus:border-brand-500 focus:ring-brand-100' => ! $errors->has('password'),
                               ])>
                        <button type="button" data-toggle-password="password"
                                class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-500 hover:text-slate-700"
                                aria-label="Tampilkan password">
                            {{-- Lucide: eye / eye-off --}}
                            <svg data-icon="show" xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg data-icon="hide" xmlns="http://www.w3.org/2000/svg" class="hidden size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Helper row --}}
            <div class="mt-6 flex items-center justify-between gap-4">
                <label class="flex cursor-pointer items-center gap-2 text-sm leading-[17px]">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                           class="size-[18px] cursor-pointer rounded border-slate-200 accent-brand-500">
                    Ingat Saya di Perangkat Ini
                </label>
                <a href="#bantuan" class="shrink-0 text-sm leading-[17px] font-semibold text-brand-500 underline underline-offset-2 hover:text-brand-700">Lupa Password?</a>
            </div>

            <button type="submit"
                    class="mt-6 flex w-full items-center justify-center rounded-xl bg-brand-500 px-4 py-3.5 text-base leading-[19px] font-semibold text-white transition hover:bg-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-200">
                Masuk / Login
            </button>
        </form>

        <p id="bantuan" class="mx-auto mt-8 max-w-[340px] text-center text-[13px] leading-[19.5px] text-slate-500">
            Belum punya akun atau masalah login? Hubungi Subag Akademik FT UNJ
        </p>
    </div>
</main>
</body>
</html>
