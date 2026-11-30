{{-- E-Tiket PDF (DomPDF). Acuan Figma: cetak tiket (2003:11920). CSS sederhana karena DomPDF tidak mendukung flex/grid. --}}
@php
    use App\Models\Peminjaman;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>E-Tiket {{ $p->kode_booking }}</title>
    <style>
        @page { margin: 22px 28px; }
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { color: #0f172a; font-size: 10.5px; margin: 0; }
        .header { border-bottom: 2px solid #0088ff; padding-bottom: 10px; }
        .header td { vertical-align: middle; }
        .brand { font-size: 13px; font-weight: bold; }
        .muted { color: #64748b; }
        .title { font-size: 17px; font-weight: bold; margin: 14px 0 2px; }
        .badge { display: inline-block; background: #d1fae5; color: #047857; font-weight: bold; font-size: 10px; padding: 3px 9px; border-radius: 10px; }
        .kode-box { border: 1.5px dashed #94a3b8; border-radius: 8px; padding: 12px; text-align: center; }
        .kode { font-size: 19px; font-weight: bold; letter-spacing: 1.5px; margin-top: 4px; }
        table.detail { width: 100%; border-collapse: collapse; }
        table.detail td { padding: 5px 0; vertical-align: top; border-bottom: 1px solid #e2e8f0; }
        table.detail td.label { width: 34%; color: #64748b; }
        table.detail td.value { font-weight: bold; }
        .note { margin-top: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 10px; color: #475569; font-size: 9.5px; }
        .footer { margin-top: 10px; font-size: 8.5px; color: #94a3b8; }
    </style>
</head>
<body>
    <table class="header" width="100%">
        <tr>
            <td width="44">@if ($logo)<img src="{{ $logo }}" width="38" height="38" alt="">@endif</td>
            <td>
                <div class="brand">SIPERTA · Fakultas Teknik UNJ</div>
                <div class="muted">Sistem Informasi Peminjaman Sarana dan Prasarana Laboratorium</div>
            </td>
            <td align="right" class="muted">Dicetak: {{ $dicetak->translatedFormat('d F Y, H:i') }} WIB</td>
        </tr>
    </table>

    <div class="title">E-Tiket Peminjaman {{ $p->isAlat() ? 'Alat' : 'Ruangan' }} <span class="badge">&#10003; {{ $p->status }}</span></div>
    <div class="muted">Tunjukkan e-tiket ini kepada petugas laboratorium saat {{ $p->isAlat() ? 'mengambil alat' : 'mengambil kunci ruangan' }}.</div>

    <table width="100%" style="margin-top: 12px;">
        <tr>
            <td width="31%" style="vertical-align: top; padding-right: 14px;">
                <div class="kode-box">
                    <div class="muted">Kode Booking</div>
                    <div class="kode">{{ $p->kode_booking }}</div>
                    <div class="muted" style="margin-top: 8px;">Status verifikasi</div>
                    <div style="font-weight: bold; color: #047857;">{{ $p->status }}</div>
                    @if ($p->verifikator)
                        <div class="muted" style="margin-top: 6px; font-size: 9px;">oleh {{ $p->verifikator->nama }}<br>{{ $p->updated_at->translatedFormat('d M Y, H:i') }} WIB</div>
                    @elseif ($p->isOtomatis())
                        <div class="muted" style="margin-top: 6px; font-size: 9px;">Disetujui Otomatis oleh Sistem<br>{{ $p->created_at->translatedFormat('d M Y, H:i') }} WIB</div>
                    @endif
                </div>
            </td>
            <td style="vertical-align: top;">
                <table class="detail">
                    <tr><td class="label">Peminjam</td><td class="value">{{ $p->user->nama }} - {{ $p->user->nim_nip }}</td></tr>
                    <tr><td class="label">Prodi / Organisasi</td><td class="value">{{ $p->user->prodi_organisasi ?? '-' }}</td></tr>
                    @if ($p->isAlat())
                        <tr><td class="label">Alat</td><td class="value">{{ $p->alat?->nama_alat }}</td></tr>
                        <tr><td class="label">Kategori</td><td class="value">{{ $p->alat?->kategori }}</td></tr>
                        <tr><td class="label">Jumlah</td><td class="value">{{ $p->jumlah_pinjam }} unit</td></tr>
                        <tr><td class="label">Tanggal pinjam</td><td class="value">{{ $p->tanggal_pinjam->translatedFormat('l, d F Y') }}</td></tr>
                        <tr><td class="label">Tanggal kembali</td><td class="value">{{ $p->tanggal_kembali?->translatedFormat('l, d F Y') }}</td></tr>
                    @else
                        <tr><td class="label">Ruangan</td><td class="value">{{ $p->ruangan?->nama_ruang }}</td></tr>
                        <tr><td class="label">Lokasi</td><td class="value">{{ $p->ruangan?->gedung }}, Lantai {{ $p->ruangan?->lantai }}</td></tr>
                        <tr><td class="label">Tanggal</td><td class="value">{{ $p->tanggal_pinjam->translatedFormat('l, d F Y') }}</td></tr>
                        <tr><td class="label">Waktu</td><td class="value">{{ substr($p->jam_mulai, 0, 5) }} – {{ substr($p->jam_selesai, 0, 5) }} WIB</td></tr>
                    @endif
                    <tr><td class="label">Kegiatan</td><td class="value">{{ $p->keperluan }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="note">
        Ketentuan: datang tepat waktu, jaga kebersihan dan kondisi fasilitas,
        {{ $p->isAlat() ? 'kembalikan alat paling lambat pada tanggal kembali.' : 'kembalikan kunci ke bagian laboratorium setelah kegiatan selesai.' }}
        Keterlambatan atau kerusakan akan dicatat di sistem.
    </div>
    <div class="footer">Dokumen ini dibuat otomatis oleh SIPERTA FT UNJ. Keaslian dapat dicek admin melalui kode booking {{ $p->kode_booking }}.</div>
</body>
</html>
