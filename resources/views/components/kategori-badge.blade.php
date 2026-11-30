@props(['peminjaman'])
@php
    use App\Models\Peminjaman;

    $tone = match ($peminjaman->kategori_kegiatan) {
        Peminjaman::KATEGORI_KELAS => 'bg-sky-50 text-sky-700 ring-sky-200',
        Peminjaman::KATEGORI_ACARA_LAIN => 'bg-violet-50 text-violet-700 ring-violet-200',
        default => 'bg-slate-50 text-slate-500 ring-slate-200',
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset whitespace-nowrap $tone"]) }}>
    {{ $peminjaman->labelKategori() }}
</span>
