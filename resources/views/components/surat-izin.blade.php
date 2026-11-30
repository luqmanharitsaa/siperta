{{--
    Status / tautan surat izin. Tidak pernah menampilkan tautan jika file tidak ada.
    variant: 'compact' (tabel) atau 'full' (detail: Lihat + Unduh).
--}}
@props(['peminjaman', 'variant' => 'compact', 'accent' => 'admin'])
@php
    $btn = 'inline-flex items-center gap-1.5 rounded-md border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 whitespace-nowrap';
@endphp
@if ($peminjaman->surat_izin_path)
    <span {{ $attributes->merge(['class' => 'inline-flex flex-wrap gap-2']) }}>
        <a href="{{ route('surat-izin.show', $peminjaman) }}" target="_blank" rel="noopener" class="{{ $btn }}" title="Lihat surat izin">
            <x-icon :name="$variant === 'full' ? 'eye' : 'file-text'" class="size-3.5" /> {{ $variant === 'full' ? 'Lihat PDF' : 'Surat' }}
        </a>
        @if ($variant === 'full')
            <a href="{{ route('surat-izin.show', [$peminjaman, 'unduh' => 1]) }}" class="{{ $btn }}"><x-icon name="download" class="size-3.5" /> Unduh</a>
        @endif
    </span>
@elseif ($peminjaman->perluSuratIzin())
    {{-- Seharusnya tidak terjadi untuk data baru; jaga-jaga untuk data lama/rusak. --}}
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-1 text-[11px] font-medium text-amber-700 whitespace-nowrap']) }}>
        <x-icon name="triangle-alert" class="size-3.5" /> File surat tidak tersedia
    </span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-1 text-[11px] font-medium text-slate-500 whitespace-nowrap']) }}
          title="{{ $peminjaman->isAlat() ? 'Peminjaman alat tidak memerlukan surat izin' : 'Keperluan kelas tidak memerlukan surat izin' }}">
        <x-icon name="circle-check" class="size-3.5" /> Tidak memerlukan surat
    </span>
@endif
