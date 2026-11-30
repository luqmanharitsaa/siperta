<?php

namespace App\Support;

use App\Models\Peminjaman;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderName;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\BorderWidth;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Properties;
use OpenSpout\Writer\XLSX\Writer;

/** Menulis laporan UC-11 ke file .xlsx (OpenSpout, streaming per baris agar hemat memori). */
final class LaporanExcel
{
    /** Kolom sheet Transaksi: [judul, lebar]. */
    private const KOLOM = [
        ['No', 6],
        ['Kode Booking', 20],
        ['Tanggal Pinjam', 15],
        ['Tanggal Kembali', 15],
        ['Waktu', 14],
        ['Jenis', 10],
        ['Fasilitas', 34],
        ['Jumlah', 9],
        ['Peminjam', 26],
        ['NIM / NIP', 16],
        ['Prodi / Organisasi', 36],
        ['Kategori Kegiatan', 30],
        ['Keperluan', 44],
        ['Status', 20],
        ['Diverifikasi Oleh', 24],
        ['Terlambat', 11],
        ['Alasan Penolakan / Catatan', 44],
    ];

    public function __construct(private readonly LaporanFilter $filter) {}

    public function simpan(string $path): void
    {
        $writer = new Writer(new Options(properties: new Properties(
            title: 'Laporan Peminjaman '.$this->filter->labelPeriode(),
            application: 'SIPERTA FT UNJ',
            creator: 'SIPERTA FT UNJ',
            lastModifiedBy: 'SIPERTA FT UNJ',
            language: 'id-ID',
        )));
        $writer->openToFile($path);

        $judul = (new Style)->withFontBold(true)->withFontSize(14);
        $tebal = (new Style)->withFontBold(true);
        $header = (new Style)
            ->withFontBold(true)
            ->withFontColor('FFFFFF')
            ->withBackgroundColor('2563EB')
            ->withCellAlignment(CellAlignment::CENTER)
            ->withShouldWrapText(true)
            ->withBorder(new Border(new BorderPart(BorderName::BOTTOM, '1E40AF', BorderWidth::THIN)));
        $wrap = (new Style)->withShouldWrapText(true);

        // ===== Sheet 1: Transaksi =====
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Transaksi');
        foreach (self::KOLOM as $i => [, $lebar]) {
            $sheet->setColumnWidth($lebar, $i + 1);
        }

        $writer->addRow(Row::fromValuesWithStyle(['Laporan Rekapitulasi Peminjaman Sarana & Prasarana Laboratorium FT UNJ'], $judul));
        foreach ($this->filter->label() as $label => $nilai) {
            $writer->addRow(Row::fromValuesWithStyles([$label, $nilai], [$tebal]));
        }
        $writer->addRow(Row::fromValues(['Dibuat', now()->translatedFormat('d F Y, H:i').' WIB']));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(array_column(self::KOLOM, 0), $header, 30));

        $no = 0;
        foreach ($this->filter->transaksi()->lazy(500) as $p) {
            $writer->addRow(Row::fromValuesWithStyle($this->baris(++$no, $p), $wrap));
        }

        // ===== Sheet 2: Ringkasan =====
        $r = $this->filter->ringkasan();
        $ringkasan = $writer->addNewSheetAndMakeItCurrent();
        $ringkasan->setName('Ringkasan');
        foreach ([1 => 38, 2 => 18, 3 => 34, 4 => 14, 5 => 14] as $kolom => $lebar) {
            $ringkasan->setColumnWidth($lebar, $kolom);
        }

        $writer->addRow(Row::fromValuesWithStyle(['Ringkasan Statistik'], $judul));
        $writer->addRow(Row::fromValuesWithStyles(['Periode', $this->filter->labelPeriode()], [$tebal]));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(['Metrik', 'Nilai'], $header));
        foreach ([
            'Total peminjaman' => $r['total'],
            'Peminjaman ruangan' => $r['ruangan'],
            'Peminjaman alat' => $r['alat'],
            'Lolos verifikasi (Disetujui s.d. selesai)' => $r['lolos'],
            'Ditolak' => $r['ditolak'],
            'Menunggu verifikasi' => $r['menunggu'],
            'Bermasalah (rusak / hilang)' => $r['bermasalah'],
            'Terlambat dikembalikan' => $r['terlambat'],
            'Tingkat persetujuan (%)' => $r['persenLolos'],
        ] as $label => $nilai) {
            $writer->addRow(Row::fromValues([$label, $nilai]));
        }

        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(['Rekap per Prodi / Organisasi', 'Frekuensi', 'Fasilitas paling digunakan', 'Disetujui', 'Ditolak'], $header));
        foreach ($r['perUnit'] as $u) {
            $writer->addRow(Row::fromValues([$u['unit'], $u['total'], $u['fasilitas'], $u['disetujui'], $u['ditolak']]));
        }

        $writer->close();
    }

    /** @return array<int, string|int> */
    private function baris(int $no, Peminjaman $p): array
    {
        $waktu = $p->isAlat() ? 'Seharian' : substr((string) $p->jam_mulai, 0, 5).'–'.substr((string) $p->jam_selesai, 0, 5);

        return [
            $no,
            $p->kode_booking,
            $p->tanggal_pinjam->format('d/m/Y'),
            $p->tanggal_kembali?->format('d/m/Y') ?? '-',
            $waktu,
            $p->isAlat() ? 'Alat' : 'Ruangan',
            $p->namaFasilitasSingkat(),
            $p->jumlah_pinjam ?? '-',
            $p->user?->nama ?? '-',
            (string) ($p->user?->nim_nip ?? '-'), // teks agar NIM tidak berubah jadi notasi ilmiah
            $p->user?->prodi_organisasi ?? '-',
            $p->labelKategori(),
            $p->keperluan,
            $p->status,
            $p->verifikator?->nama ?? '-',
            $p->is_terlambat ? 'Ya' : 'Tidak',
            $p->alasan_penolakan ?? $p->catatan_pengembalian ?? '',
        ];
    }
}
