<?php

namespace App\Http\Controllers\Peminjam;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** UC-03: Daftar ruangan dengan status ketersediaan real-time (Figma 2003:6537, 2003:7007, 2003:11592). */
class KatalogRuanganController extends Controller
{
    public function index(Request $request): View
    {
        [$slot, $errors] = $this->slot($request);

        $filters = Validator::make($request->only('gedung', 'lantai', 'q'), [
            'gedung' => ['nullable', Rule::in(config('siperta.gedung'))],
            'lantai' => ['nullable', 'string', 'max:20'],
            'q' => ['nullable', 'string', 'max:100'],
        ])->valid();

        $gedung = $filters['gedung'] ?? null;
        $lantai = $filters['lantai'] ?? null;
        $term = trim($filters['q'] ?? '');

        $ruangans = Ruangan::query()
            ->when($gedung, fn ($q) => $q->where('gedung', $gedung))
            ->when($lantai, fn ($q) => $q->where('lantai', $lantai))
            // whereLike(caseSensitive: false) = ILIKE di PostgreSQL.
            ->when($term !== '', fn ($q) => $q->whereLike('nama_ruang', '%'.addcslashes($term, '\\%_').'%'))
            ->orderBy('nama_ruang')
            ->paginate(12)
            ->withQueryString();

        $jadwal = $this->jadwalHari($ruangans->getCollection()->pluck('id'), $slot['tanggal']);

        $ruangans->getCollection()->transform(function (Ruangan $ruangan) use ($jadwal, $slot) {
            $hariIni = $jadwal->get($ruangan->id, collect());
            $bentrok = $hariIni->filter(fn ($p) => $p->jam_mulai < $slot['selesai'] && $p->jam_selesai > $slot['mulai'])->values();

            $ruangan->setAttribute('status_slot', match (true) {
                $ruangan->status === Ruangan::STATUS_PERBAIKAN => 'Perbaikan',
                $bentrok->isNotEmpty() => 'Dipakai',
                default => 'Tersedia',
            });
            $ruangan->setAttribute('jadwal_bentrok', $bentrok);

            return $ruangan;
        });

        return view('peminjam.ruangan.index', [
            'ruangans' => $ruangans,
            'slot' => $slot,
            'slotErrors' => $errors,
            'gedung' => $gedung,
            'lantai' => $lantai,
            'term' => $term,
            'opsiLantai' => $this->opsiLantai($gedung),
        ]);
    }

    public function show(Request $request, Ruangan $ruangan): View
    {
        [$slot, $errors] = $this->slot($request);

        $jadwal = $this->jadwalHari(collect([$ruangan->id]), $slot['tanggal'])->get($ruangan->id, collect());
        $bentrok = $jadwal->contains(fn ($p) => $p->jam_mulai < $slot['selesai'] && $p->jam_selesai > $slot['mulai']);

        return view('peminjam.ruangan.show', [
            'ruangan' => $ruangan,
            'slot' => $slot,
            'slotErrors' => $errors,
            'jadwal' => $jadwal,
            'statusSlot' => match (true) {
                $ruangan->status === Ruangan::STATUS_PERBAIKAN => 'Perbaikan',
                $bentrok => 'Dipakai',
                default => 'Tersedia',
            },
        ]);
    }

    /**
     * Tanggal & jam yang dicek. Input tidak valid ditampilkan sebagai error dan diganti nilai default
     * (tidak di-redirect, supaya tidak terjadi loop pada request GET).
     *
     * @return array{0: array{tanggal: string, mulai: string, selesai: string}, 1: MessageBag}
     */
    private function slot(Request $request): array
    {
        $default = self::slotDefault();

        if (! $request->hasAny(['tanggal', 'jam_mulai', 'jam_selesai'])) {
            return [$default, new MessageBag];
        }

        $validator = Validator::make($request->only('tanggal', 'jam_mulai', 'jam_selesai'), [
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
        ], [
            'tanggal.required' => 'Tanggal peminjaman wajib diisi.',
            'tanggal.date_format' => 'Format tanggal tidak valid.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai tidak valid (HH:MM).',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai tidak valid (HH:MM).',
            'jam_selesai.after' => 'Jam selesai harus lebih besar dari jam mulai.',
        ]);

        if ($validator->fails()) {
            return [$default, $validator->errors()];
        }

        $data = $validator->validated();

        return [[
            'tanggal' => $data['tanggal'],
            'mulai' => Peminjaman::normalisasiJam($data['jam_mulai']),
            'selesai' => Peminjaman::normalisasiJam($data['jam_selesai']),
        ], new MessageBag];
    }

    /**
     * Slot default: mulai di setengah jam berikutnya selama 2 jam. Jika sudah terlalu malam,
     * pakai besok pukul 08:00–10:00.
     *
     * @return array{tanggal: string, mulai: string, selesai: string}
     */
    public static function slotDefault(): array
    {
        $mulai = now()->addMinutes(30 - now()->minute % 30)->second(0);

        if ($mulai->hour >= 20 || ! $mulai->isSameDay(now())) {
            $mulai = Carbon::tomorrow()->setTime(8, 0);
        }

        return [
            'tanggal' => $mulai->toDateString(),
            'mulai' => $mulai->format('H:i:s'),
            'selesai' => $mulai->copy()->addHours(2)->format('H:i:s'),
        ];
    }

    /**
     * Jadwal ruangan yang sudah terisi (Disetujui / Dipinjam) pada satu tanggal, dikelompokkan per ruangan.
     *
     * @param  Collection<int, int>  $ruanganIds
     * @return Collection<int, Collection<int, Peminjaman>>
     */
    private function jadwalHari(Collection $ruanganIds, string $tanggal): Collection
    {
        if ($ruanganIds->isEmpty()) {
            return collect();
        }

        return Peminjaman::query()
            ->select(['id', 'ruangan_id', 'jam_mulai', 'jam_selesai', 'keperluan', 'status'])
            ->where('jenis', Peminjaman::JENIS_RUANGAN)
            ->whereIn('ruangan_id', $ruanganIds)
            ->whereIn('status', Peminjaman::STATUS_MENEMPATI)
            ->whereDate('tanggal_pinjam', $tanggal)
            ->orderBy('jam_mulai')
            ->get()
            ->groupBy('ruangan_id');
    }

    /** @return array<int, string> */
    private function opsiLantai(?string $gedung): array
    {
        return Ruangan::query()
            ->when($gedung, fn ($q) => $q->where('gedung', $gedung))
            ->distinct()
            ->pluck('lantai')
            ->sort(SORT_NATURAL)
            ->values()
            ->all();
    }
}
