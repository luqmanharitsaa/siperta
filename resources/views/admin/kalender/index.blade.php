@extends('layouts.admin')

{{-- Acuan Figma: Admin Portal - Jadwal & Kalender 1/2/3 (2003:10320 hari, 2003:10767 bulan, 2003:11050 minggu) --}}
@section('title', 'Jadwal & Kalender')
@section('nav', 'jadwal')
@section('breadcrumb', 'Jadwal & Kalender Penggunaan')

@php
    use App\Http\Controllers\Admin\KalenderController;
    use App\Models\Peminjaman;
    use Illuminate\Support\Carbon;

    $url = fn (array $o = []) => route('admin.kalender.index', array_filter([
        'view' => $view, 'tanggal' => $tanggal->toDateString(), 'jenis' => $jenis, ...$o,
    ]));
    $judul = match ($view) {
        'hari' => $tanggal->translatedFormat('l, d F Y'),
        'minggu' => $mulai->translatedFormat('d M').' – '.$akhir->translatedFormat('d M Y'),
        default => $tanggal->translatedFormat('F Y'),
    };
    $hariNama = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    $tone = fn (Peminjaman $e) => $e->status === Peminjaman::STATUS_DIPINJAM
        ? 'border-admin-600 bg-admin-50 text-admin-700'
        : 'border-emerald-500 bg-emerald-50 text-emerald-800';
    $jam = fn (Peminjaman $e) => $e->isAlat() ? 'Seharian' : substr($e->jam_mulai, 0, 5).'–'.substr($e->jam_selesai, 0, 5);
    $nama = fn (Peminjaman $e) => $e->isAlat() ? $e->alat?->nama_alat : $e->ruangan?->nama_ruang;
    $segmen = 'rounded-md px-4 py-1.5 text-sm font-medium transition';
@endphp

@section('content')
    <div class="flex flex-col gap-1">
        <h1 class="text-[28px] leading-9 font-bold">Jadwal &amp; Kalender Penggunaan</h1>
        <p class="text-[13px] text-slate-500">Pantau jadwal peminjaman ruangan dan peralatan yang sudah disetujui atau sedang dipakai, secara bulanan, mingguan, atau harian.</p>
    </div>

    {{-- Statistik --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Total jadwal bulan ini', $stat['totalBulan'], $tanggal->translatedFormat('F Y'), 'calendar-days', 'bg-admin-50 text-admin-600'],
            ['Disetujui', $stat['disetujui'], 'Siap digunakan', 'circle-check', 'bg-emerald-50 text-emerald-600'],
            ['Menunggu verifikasi', $stat['menunggu'], 'Perlu ditinjau', 'clock', 'bg-amber-50 text-amber-600'],
            ['Sedang berlangsung', $stat['berlangsung'], 'Aktif saat ini', 'hand', 'bg-admin-50 text-admin-600'],
        ] as [$label, $nilai, $sub, $icon, $iconTone])
            <div class="flex items-start justify-between rounded-xl border border-slate-200 bg-white p-4">
                <div>
                    <p class="text-xs text-slate-500">{{ $label }}</p>
                    <p class="mt-2 text-[28px] leading-none font-bold">{{ $nilai }} <span class="ml-1 text-[11px] font-medium text-slate-500">{{ $sub }}</span></p>
                </div>
                <span class="flex size-10 items-center justify-center rounded-lg {{ $iconTone }}"><x-icon :name="$icon" class="size-5" /></span>
            </div>
        @endforeach
    </div>

    {{-- Toolbar --}}
    <div class="mt-5 flex flex-wrap items-center gap-3">
        <div class="flex gap-1 rounded-lg border border-slate-200 bg-slate-100 p-1" role="tablist" aria-label="Tampilan kalender">
            @foreach (KalenderController::VIEWS as $key => $label)
                <a href="{{ $url(['view' => $key]) }}" role="tab" aria-selected="{{ $view === $key ? 'true' : 'false' }}"
                   @class([$segmen, 'bg-white text-admin-600 shadow-sm' => $view === $key, 'text-slate-500 hover:text-slate-900' => $view !== $key])>{{ $label }}</a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.kalender.index') }}">
            <input type="hidden" name="view" value="{{ $view }}">
            <input type="hidden" name="tanggal" value="{{ $tanggal->toDateString() }}">
            <select name="jenis" onchange="this.form.submit()" aria-label="Filter jenis"
                    class="h-10 rounded-lg border border-slate-200 bg-white px-3 text-sm outline-none focus:border-admin-600">
                <option value="">Semua ruangan &amp; alat</option>
                <option value="ruangan" @selected($jenis === 'ruangan')>Ruangan saja</option>
                <option value="alat" @selected($jenis === 'alat')>Alat saja</option>
            </select>
        </form>

        <div class="ml-auto flex items-center gap-2">
            <a href="{{ $url(['tanggal' => today()->toDateString()]) }}" class="h-10 rounded-lg border border-slate-200 bg-white px-4 text-sm leading-10 font-medium hover:bg-slate-50">Hari ini</a>
            <a href="{{ $url(['tanggal' => $prev->toDateString()]) }}" class="flex size-10 items-center justify-center rounded-lg border border-slate-200 bg-white hover:bg-slate-50" aria-label="Sebelumnya"><x-icon name="chevron-left" class="size-4" /></a>
            <p class="min-w-[180px] text-center text-lg font-bold">{{ $judul }}</p>
            <a href="{{ $url(['tanggal' => $next->toDateString()]) }}" class="flex size-10 items-center justify-center rounded-lg border border-slate-200 bg-white hover:bg-slate-50" aria-label="Berikutnya"><x-icon name="chevron-right" class="size-4" /></a>
        </div>
    </div>

    <div class="mt-4 grid gap-5 xl:grid-cols-[1fr_280px]">
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            @if ($view === 'bulan')
                {{-- ===== Bulan ===== --}}
                <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50 text-center text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                    @foreach ($hariNama as $h) <div class="py-2.5">{{ $h }}</div> @endforeach
                </div>
                <div class="grid grid-cols-7">
                    @for ($d = $mulai->copy(); $d->lte($akhir); $d->addDay())
                        @php
                            $key = $d->toDateString();
                            $list = $perHari->get($key, collect());
                            $luar = ! $d->isSameMonth($tanggal);
                            $dipilih = $d->isSameDay($tanggal);
                        @endphp
                        <div @class(['min-h-[118px] border-r border-b border-slate-100 p-2 [&:nth-child(7n)]:border-r-0', 'bg-slate-50/60' => $luar, 'bg-admin-50/50 ring-1 ring-admin-200 ring-inset' => $dipilih])>
                            <a href="{{ $url(['tanggal' => $key]) }}" aria-label="Lihat agenda {{ $d->translatedFormat('d F Y') }}" @class([
                                'inline-flex size-6 items-center justify-center rounded-md text-xs font-medium',
                                'bg-admin-600 text-white' => $d->isToday(),
                                'text-slate-400' => $luar && ! $d->isToday(),
                                'text-slate-700 hover:bg-slate-100' => ! $luar && ! $d->isToday(),
                            ])>{{ $d->day }}</a>
                            <div class="mt-1 space-y-1">
                                @foreach ($list->take(2) as $e)
                                    <a href="{{ route('admin.verifikasi.show', $e) }}" class="block truncate rounded border-l-2 px-1.5 py-1 text-[10px] leading-tight {{ $tone($e) }}" title="{{ $nama($e) }} · {{ $jam($e) }} · {{ $e->user?->nama }}">
                                        <span class="block truncate font-semibold">{{ $nama($e) }}</span>
                                        <span class="opacity-80">{{ $e->isAlat() ? 'Alat' : substr($e->jam_mulai, 0, 5) }} · {{ $e->user?->nama }}</span>
                                    </a>
                                @endforeach
                                @if ($list->count() > 2)
                                    <a href="{{ $url(['view' => 'hari', 'tanggal' => $key]) }}" class="block text-[10px] font-medium text-admin-600 hover:underline">+{{ $list->count() - 2 }} jadwal lainnya</a>
                                @endif
                            </div>
                        </div>
                    @endfor
                </div>
            @elseif ($view === 'minggu')
                {{-- ===== Minggu ===== --}}
                <div class="grid grid-cols-7 divide-x divide-slate-100">
                    @for ($d = $mulai->copy(); $d->lte($akhir); $d->addDay())
                        @php $key = $d->toDateString(); $list = $perHari->get($key, collect()); @endphp
                        <div @class(['min-h-[520px]', 'bg-admin-50/40' => $d->isSameDay($tanggal)])>
                            <a href="{{ $url(['view' => 'hari', 'tanggal' => $key]) }}" class="block border-b border-slate-200 py-3 text-center hover:bg-slate-50">
                                <span @class(['block text-[11px] font-semibold uppercase', 'text-admin-600' => $d->isToday(), 'text-slate-500' => ! $d->isToday()])>{{ $hariNama[$d->dayOfWeekIso - 1] }}</span>
                                <span @class(['mx-auto mt-1 flex size-8 items-center justify-center rounded-lg text-lg font-semibold', 'bg-admin-600 text-white' => $d->isToday(), 'text-slate-400' => $d->isWeekend() && ! $d->isToday()])>{{ $d->day }}</span>
                            </a>
                            <div class="space-y-2 p-2">
                                @forelse ($list as $e)
                                    <a href="{{ route('admin.verifikasi.show', $e) }}" class="block rounded-md border-l-[3px] p-2 text-[11px] leading-snug {{ $tone($e) }}">
                                        <span class="block font-medium">{{ $jam($e) }}</span>
                                        <span class="block font-semibold">{{ $nama($e) }}</span>
                                        <span class="block truncate opacity-80">{{ $e->user?->nama }}</span>
                                    </a>
                                @empty
                                    <p class="pt-4 text-center text-[11px] text-slate-300">—</p>
                                @endforelse
                            </div>
                        </div>
                    @endfor
                </div>
            @else
                {{-- ===== Hari ===== --}}
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <p class="text-lg font-bold">{{ $tanggal->translatedFormat('l, d F Y') }}</p>
                        <p class="text-xs text-slate-500">{{ $agenda->count() }} jadwal penggunaan · Waktu Indonesia Barat</p>
                    </div>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($agenda as $e)
                        <a href="{{ route('admin.verifikasi.show', $e) }}" class="flex gap-4 px-5 py-4 hover:bg-slate-50">
                            <div class="w-24 shrink-0 text-sm">
                                <p class="font-semibold">{{ $e->isAlat() ? 'Seharian' : substr($e->jam_mulai, 0, 5) }}</p>
                                <p class="text-xs text-slate-500">{{ $e->isAlat() ? $e->labelJadwal('d M') : substr($e->jam_selesai, 0, 5) }}</p>
                            </div>
                            <div class="flex-1 rounded-lg border-l-[3px] px-4 py-3 {{ $tone($e) }}">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <p class="text-sm font-semibold">{{ $nama($e) }} <span class="font-normal opacity-80">({{ $e->lokasiFasilitas() }})</span></p>
                                    <x-status-badge :status="$e->status" />
                                </div>
                                <p class="mt-1 text-xs">Peminjam: {{ $e->user?->nama }} · {{ $e->user?->prodi_organisasi }}</p>
                                <p class="mt-1 line-clamp-1 text-xs opacity-80">{{ $e->keperluan }}</p>
                            </div>
                        </a>
                    @empty
                        <div class="px-5 py-16 text-center">
                            <p class="text-sm font-semibold">Tidak ada jadwal pada hari ini</p>
                            <p class="mt-1 text-[13px] text-slate-500">Hanya peminjaman berstatus Disetujui dan Dipinjam yang ditampilkan.</p>
                        </div>
                    @endforelse
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-5 border-t border-slate-200 px-5 py-3 text-xs text-slate-600">
                <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-emerald-500"></span> Disetujui</span>
                <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-admin-600"></span> Dipinjam / berlangsung</span>
                <span class="ml-auto text-slate-400">Waktu Indonesia Barat (WIB)</span>
            </div>
        </section>

        {{-- Agenda harian --}}
        <aside class="h-fit rounded-xl border border-slate-200 bg-white">
            <div class="flex items-start justify-between border-b border-slate-200 p-5">
                <div>
                    <p class="text-base font-bold">Agenda harian</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $tanggal->translatedFormat('l, d F Y') }}</p>
                    <p class="text-xs text-slate-500">
                        {{ $agenda->where('jenis', 'ruangan')->count() }} ruangan · {{ $agenda->where('jenis', 'alat')->count() }} peralatan
                    </p>
                </div>
                <span class="rounded-md bg-admin-50 px-2 py-1 text-[11px] font-semibold text-admin-600">{{ $agenda->count() }} jadwal</span>
            </div>
            <div class="max-h-[560px] space-y-3 overflow-y-auto p-4">
                @forelse ($agenda as $e)
                    <a href="{{ route('admin.verifikasi.show', $e) }}" class="block rounded-lg border border-slate-200 p-3 hover:border-admin-200 hover:bg-admin-50/40">
                        <p class="text-xs font-semibold text-slate-500">{{ $jam($e) }}{{ $e->isAlat() ? '' : ' WIB' }}</p>
                        <p class="mt-1 text-sm font-semibold">{{ $nama($e) }}</p>
                        <p class="text-xs text-slate-500">{{ $e->lokasiFasilitas() }}</p>
                        <p class="mt-1 text-xs text-slate-600">Peminjam: {{ $e->user?->nama }}</p>
                        <p @class(['mt-1.5 flex items-center gap-1.5 text-[11px] font-semibold',
                            'text-admin-600' => $e->status === Peminjaman::STATUS_DIPINJAM,
                            'text-emerald-600' => $e->status !== Peminjaman::STATUS_DIPINJAM])>
                            <span class="size-1.5 rounded-full bg-current"></span>{{ $e->status }}
                        </p>
                    </a>
                @empty
                    <p class="py-8 text-center text-sm text-slate-400">Belum ada jadwal.</p>
                @endforelse
            </div>
            <div class="border-t border-slate-100 bg-slate-50 px-5 py-3 text-[11px] text-slate-500">Pilih tanggal di kalender untuk melihat agenda harian.</div>
        </aside>
    </div>
@endsection
