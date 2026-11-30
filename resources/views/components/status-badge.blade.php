@props(['status'])
@php
    use App\Models\Peminjaman;

    $style = match ($status) {
        Peminjaman::STATUS_MENUNGGU => 'bg-amber-50 text-amber-700',
        Peminjaman::STATUS_DISETUJUI => 'bg-emerald-50 text-emerald-700',
        Peminjaman::STATUS_DITOLAK => 'bg-red-50 text-red-700',
        Peminjaman::STATUS_DIPINJAM => 'bg-admin-50 text-admin-700',
        Peminjaman::STATUS_DIKEMBALIKAN => 'bg-slate-100 text-slate-700',
        Peminjaman::STATUS_BERMASALAH => 'bg-rose-100 text-rose-800',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap $style"]) }}>
    <span class="size-1.5 rounded-full bg-current"></span>
    {{ $status }}
</span>
