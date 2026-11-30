{{-- Laporan rekapitulasi PDF (DomPDF, A4 landscape). Tanpa flex/grid: DomPDF hanya mendukung tabel & blok. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Peminjaman {{ $filter->labelPeriode() }}</title>
    <style>
        @page { margin: 78px 28px 40px 28px; }
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { color: #0f172a; font-size: 8.5px; }
        header { position: fixed; top: -62px; left: 0; right: 0; }
        footer { position: fixed; bottom: -26px; left: 0; right: 0; color: #94a3b8; font-size: 7.5px; }
        footer .halaman:after { content: "Halaman " counter(page); }
        .kop td { vertical-align: middle; }
        .kop-garis { border-bottom: 2.5px solid #0f172a; margin-top: 4px; }
        .kop-garis2 { border-bottom: 0.8px solid #0f172a; margin-top: 1.5px; }
        .univ { font-size: 11px; font-weight: bold; letter-spacing: 0.5px; }
        .fak { font-size: 13px; font-weight: bold; }
        .muted { color: #64748b; }
        h1 { font-size: 13px; text-align: center; margin: 4px 0 2px; }
        h2 { font-size: 10px; margin: 12px 0 5px; }
        table { border-collapse: collapse; }
        .meta td { padding: 1.5px 8px 1.5px 0; }
        .kartu { width: 100%; }
        .kartu td { border: 1px solid #e2e8f0; padding: 6px 8px; width: 16.6%; }
        .kartu .angka { font-size: 15px; font-weight: bold; }
        .data { width: 100%; }
        .data th { background: #1e3a8a; color: #fff; font-weight: bold; text-align: left; padding: 4px 4px; font-size: 7.8px; }
        .data td { border-bottom: 0.6px solid #e2e8f0; padding: 3.5px 4px; vertical-align: top; }
        .data tr:nth-child(even) td { background: #f8fafc; }
        .kecil { font-size: 7.3px; color: #64748b; }
        .ttd { margin-top: 18px; width: 100%; }
        .ttd td { vertical-align: top; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
<header>
    <table class="kop" width="100%">
        <tr>
            <td width="46">@if ($logo)<img src="{{ $logo }}" width="40" height="40" alt="">@endif</td>
            <td>
                <div class="univ">UNIVERSITAS NEGERI JAKARTA</div>
                <div class="fak">FAKULTAS TEKNIK</div>
                <div class="muted">Jl. Rawamangun Muka Raya No.1, Rawamangun, Pulo Gadung, Jakarta Timur 13220 · Laboratorium FT UNJ</div>
            </td>
            <td align="right" class="muted">SIPERTA<br>Dicetak {{ $dicetak->translatedFormat('d F Y, H:i') }} WIB</td>
        </tr>
    </table>
    <div class="kop-garis"></div><div class="kop-garis2"></div>
</header>
<footer>
    <table width="100%"><tr>
        <td>Laporan Rekapitulasi Peminjaman · {{ $filter->labelPeriode() }} · dibuat oleh {{ $admin->nama }}</td>
        <td align="right" class="halaman"></td>
    </tr></table>
</footer>

<h1>LAPORAN REKAPITULASI PEMINJAMAN SARANA &amp; PRASARANA LABORATORIUM</h1>

<table class="meta">
    @foreach ($filter->label() as $label => $nilai)
        <tr><td class="muted">{{ $label }}</td><td>: <strong>{{ $nilai }}</strong></td></tr>
    @endforeach
</table>

<h2>Ringkasan Statistik</h2>
<table class="kartu">
    <tr>
        <td><div class="muted">Total peminjaman</div><div class="angka">{{ $ringkasan['total'] }}</div><div class="kecil">{{ $ringkasan['ruangan'] }} ruangan · {{ $ringkasan['alat'] }} alat</div></td>
        <td><div class="muted">Lolos verifikasi</div><div class="angka">{{ $ringkasan['lolos'] }}</div><div class="kecil">{{ number_format($ringkasan['persenLolos'], 1, ',', '.') }}% dari yang diputuskan</div></td>
        <td><div class="muted">Ditolak</div><div class="angka">{{ $ringkasan['ditolak'] }}</div><div class="kecil">{{ number_format($ringkasan['persenDitolak'], 1, ',', '.') }}%</div></td>
        <td><div class="muted">Menunggu verifikasi</div><div class="angka">{{ $ringkasan['menunggu'] }}</div><div class="kecil">belum diputuskan</div></td>
        <td><div class="muted">Bermasalah</div><div class="angka">{{ $ringkasan['bermasalah'] }}</div><div class="kecil">rusak / hilang</div></td>
        <td><div class="muted">Terlambat kembali</div><div class="angka">{{ $ringkasan['terlambat'] }}</div><div class="kecil">peminjaman alat</div></td>
    </tr>
</table>

<table width="100%" style="margin-top: 4px;">
    <tr>
        <td width="58%" style="vertical-align: top; padding-right: 10px;">
            <h2>Rekapitulasi per Prodi / Organisasi</h2>
            <table class="data">
                <thead><tr><th>Prodi / Organisasi</th><th>Frekuensi</th><th>Fasilitas paling digunakan</th><th>Disetujui</th><th>Ditolak</th></tr></thead>
                <tbody>
                    @foreach ($ringkasan['perUnit'] as $u)
                        <tr><td>{{ $u['unit'] }}</td><td>{{ $u['total'] }}</td><td>{{ $u['fasilitas'] }}</td><td>{{ $u['disetujui'] }}</td><td>{{ $u['ditolak'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </td>
        <td style="vertical-align: top;">
            <h2>Fasilitas Paling Sering Dipinjam</h2>
            <table class="data">
                <thead><tr><th>Fasilitas</th><th>Jumlah</th></tr></thead>
                <tbody>
                    @foreach ($ringkasan['fasilitasTeratas'] as $nama => $jumlah)
                        <tr><td>{{ $nama }}</td><td>{{ $jumlah }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </td>
    </tr>
</table>

<h2>Daftar Transaksi ({{ $items->count() }})</h2>
<table class="data">
    <thead>
        <tr>
            <th width="3%">No</th><th width="10%">Kode Booking</th><th width="11%">Tanggal &amp; Waktu</th><th width="15%">Fasilitas</th>
            <th width="13%">Peminjam</th><th width="10%">Kategori</th><th width="18%">Keperluan</th><th width="9%">Status</th><th width="11%">Verifikator / Catatan</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($items as $i => $p)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td><strong>{{ $p->kode_booking }}</strong></td>
                <td>{{ $p->labelJadwal() }}</td>
                <td>{{ $p->namaFasilitas() }}<div class="kecil">{{ $p->isAlat() ? 'Alat' : 'Ruangan' }} · {{ $p->lokasiFasilitas() }}</div></td>
                <td>{{ $p->user?->nama }}<div class="kecil">{{ $p->user?->nim_nip }} · {{ $p->user?->prodi_organisasi ?? '-' }}</div></td>
                <td>{{ $p->labelKategori() }}</td>
                <td>{{ $p->keperluan }}</td>
                <td>{{ $p->status }}@if ($p->is_terlambat)<div class="kecil" style="color:#dc2626;">Terlambat</div>@endif</td>
                <td>{{ $p->verifikator?->nama ?? '-' }}@if ($p->alasan_penolakan || $p->catatan_pengembalian)<div class="kecil">{{ $p->alasan_penolakan ?? $p->catatan_pengembalian }}</div>@endif</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table class="ttd">
    <tr>
        <td width="65%"></td>
        <td>
            Jakarta, {{ $dicetak->translatedFormat('d F Y') }}<br>
            Admin Laboratorium FT UNJ<br><br><br><br>
            <strong>{{ $admin->nama }}</strong><br>
            NIP. {{ $admin->nim_nip }}
        </td>
    </tr>
</table>
</body>
</html>
