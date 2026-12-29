<?php

namespace App\Http\Controllers;

use App\Models\DetailGol;
use App\Models\FotoMatchSummary;
use App\Models\KartuPertandingan;
use App\Models\LaporanWasit;
use App\Models\Penugasan;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MatchSummaryController extends Controller
{
    // Daftar Match Summary
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', LaporanWasit::class);

        $user = $request->user();
        $perPage = (int) $request->input('per_page', 10);

        if (! in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $search = trim($request->input('search', ''));
        $status = $request->input('status');

        // Daftar untuk akun Wasit
        if ($user->isWasit()) {
            $wasit = $user->wasit;

            if (! $wasit) {
                $penugasanList = Penugasan::whereRaw('1 = 0')
                    ->paginate($perPage)
                    ->withQueryString();

                return view('match_summary.index', compact(
                    'penugasanList',
                    'perPage'
                ));
            }

            $query = Penugasan::with([
                'suratTugas',
                'laporanWasit',
            ])
                ->where('wasit_id', $wasit->id)
                ->where('peran_wasit', 'Wasit Utama')
                ->whereHas('suratTugas', function ($q) {
                    $q->where('status_surat', 'Terbit');
                });

            if ($status === 'Belum dibuat') {
                $query->doesntHave('laporanWasit');
            } elseif ($status) {
                $query->whereHas('laporanWasit', function ($q) use ($status) {
                    $q->where('status_laporan', $status);
                });
            }

            if ($search !== '') {
                $query->whereHas('suratTugas', function ($q) use ($search) {
                    $q->where('nama_pertandingan', 'like', "%{$search}%")
                        ->orWhere('nomor_surat', 'like', "%{$search}%")
                        ->orWhere('tempat_penugasan', 'like', "%{$search}%");
                });
            }

            $penugasanList = $query
                ->latest()
                ->paginate($perPage)
                ->withQueryString();

            return view('match_summary.index', compact(
                'penugasanList',
                'perPage'
            ));
        }

        // Daftar untuk Ketua dan Manager
        $query = LaporanWasit::with([
            'wasit.user',
            'penugasan.suratTugas',
        ]);

        if ($status) {
            $query->where('status_laporan', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('status_laporan', 'like', "%{$search}%")
                    ->orWhereHas('wasit.user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('penugasan.suratTugas', function ($sq) use ($search) {
                        $sq->where('nama_pertandingan', 'like', "%{$search}%")
                            ->orWhere('nomor_surat', 'like', "%{$search}%")
                            ->orWhere('tempat_penugasan', 'like', "%{$search}%");
                    });
            });
        }

        $laporanList = $query
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('match_summary.index', compact(
            'laporanList',
            'perPage'
        ));
    }

    // Daftar arsip Match Summary
    public function arsip(Request $request): View
    {
        $perPage = (int) $request->input('per_page', 10);

        if (! in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $search = trim($request->input('search', ''));
        $tanggalDari = $request->input('tanggal_dari');
        $tanggalSampai = $request->input('tanggal_sampai');

        $query = LaporanWasit::with([
            'wasit.user',
            'penugasan.suratTugas',
        ])->where('status_laporan', 'Didokumentasikan');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('wasit.user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%");
                })->orWhereHas('penugasan.suratTugas', function ($sq) use ($search) {
                    $sq->where('nama_pertandingan', 'like', "%{$search}%")
                        ->orWhere('nomor_surat', 'like', "%{$search}%")
                        ->orWhere('tempat_penugasan', 'like', "%{$search}%");
                });
            });
        }

        if ($tanggalDari) {
            $query->whereHas('penugasan.suratTugas', function ($q) use ($tanggalDari) {
                $q->whereDate('tanggal_mulai', '>=', $tanggalDari);
            });
        }

        if ($tanggalSampai) {
            $query->whereHas('penugasan.suratTugas', function ($q) use ($tanggalSampai) {
                $q->whereDate('tanggal_mulai', '<=', $tanggalSampai);
            });
        }

        $arsipList = $query
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('match_summary.arsip', compact(
            'arsipList',
            'perPage',
            'search',
            'tanggalDari',
            'tanggalSampai'
        ));
    }

    // Form pembuatan Match Summary
    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isWasit(), 403);

        $penugasan = Penugasan::with([
            'suratTugas.penugasan.wasit.user',
            'laporanWasit',
        ])->findOrFail($request->integer('penugasan_id'));

        // Pastikan penugasan milik Wasit Utama yang login
        if (
            $penugasan->wasit_id !== $user->wasit?->id
            || $penugasan->peran_wasit !== 'Wasit Utama'
            || $penugasan->suratTugas?->status_surat !== 'Terbit'
        ) {
            abort(403, 'Kamu tidak memiliki akses untuk membuat Match Summary ini.');
        }

        // Jika laporan sudah ada, arahkan ke edit
        if ($penugasan->laporanWasit) {
            return redirect()->route(
                'match-summary.edit',
                $penugasan->laporanWasit
            );
        }

        $daftarPerangkat = $this->resolvePerangkatFromPenugasan($penugasan);

        [$namaTimA, $namaTimB] = $this->resolveTimNames($penugasan);

        return view('match_summary.form', [
            'penugasan' => $penugasan,
            'laporan' => null,
            'daftarPerangkat' => $daftarPerangkat,
            'namaTimA' => $namaTimA,
            'namaTimB' => $namaTimB,
        ]);
    }

    // Menyimpan Match Summary baru
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isWasit(), 403);

        $penugasan = Penugasan::with([
            'suratTugas.penugasan.wasit.user',
            'laporanWasit',
        ])->findOrFail($request->integer('penugasan_id'));

        // Validasi hak akses Wasit Utama
        if (
            $penugasan->wasit_id !== $user->wasit?->id
            || $penugasan->peran_wasit !== 'Wasit Utama'
            || $penugasan->suratTugas?->status_surat !== 'Terbit'
        ) {
            abort(403, 'Kamu tidak memiliki akses untuk membuat Match Summary ini.');
        }

        // Cegah laporan ganda
        if ($penugasan->laporanWasit) {
            return redirect()->route('match-summary.index')
                ->with('error', 'Match Summary untuk penugasan ini sudah dibuat.');
        }

        $validated = $this->validatePayload($request);

        $aksi = $request->input('aksi', 'draft');
        $statusLaporan = $aksi === 'kirim' ? 'Terkirim' : 'Draft';

        [$defaultTimA, $defaultTimB] = $this->resolveTimNames($penugasan);

        $perangkatFields = $this->extractPerangkatFields($penugasan);

        $skorBabak1A = (int) $validated['skor_babak_pertama_a'];
        $skorBabak1B = (int) $validated['skor_babak_pertama_b'];
        $skorBabak2A = (int) $validated['skor_babak_kedua_a'];
        $skorBabak2B = (int) $validated['skor_babak_kedua_b'];

        // Skor akhir berasal dari total kedua babak
        $skorAkhirA = $skorBabak1A + $skorBabak2A;
        $skorAkhirB = $skorBabak1B + $skorBabak2B;

        $laporan = DB::transaction(function () use (
            $validated,
            $penugasan,
            $statusLaporan,
            $request,
            $defaultTimA,
            $defaultTimB,
            $perangkatFields,
            $skorBabak1A,
            $skorBabak1B,
            $skorBabak2A,
            $skorBabak2B,
            $skorAkhirA,
            $skorAkhirB
        ) {
            $laporan = LaporanWasit::create([
                'penugasan_id' => $penugasan->id,
                'wasit_id' => $penugasan->wasit_id,

                'asisten_wasit_1' => $perangkatFields['asisten_wasit_1'],
                'asisten_wasit_2' => $perangkatFields['asisten_wasit_2'],
                'wasit_pengganti' => $perangkatFields['wasit_pengganti'],

                'nama_tim_a' => $validated['nama_tim_a'] ?: $defaultTimA,
                'nama_tim_b' => $validated['nama_tim_b'] ?: $defaultTimB,

                'skor_babak_pertama_a' => $skorBabak1A,
                'skor_babak_pertama_b' => $skorBabak1B,
                'skor_babak_kedua_a' => $skorBabak2A,
                'skor_babak_kedua_b' => $skorBabak2B,

                'skor_extra_time_a' => null,
                'skor_extra_time_b' => null,
                'skor_penalty_a' => null,
                'skor_penalty_b' => null,

                'skor_akhir_a' => $skorAkhirA,
                'skor_akhir_b' => $skorAkhirB,

                'tambahan_waktu_babak_1' => $validated['tambahan_waktu_babak_1'] ?? 0,
                'tambahan_waktu_babak_2' => $validated['tambahan_waktu_babak_2'] ?? 0,

                'sikap_pemain_a' => $validated['sikap_pemain_a'] ?? null,
                'sikap_pemain_b' => $validated['sikap_pemain_b'] ?? null,
                'sikap_penonton' => $validated['sikap_penonton'] ?? null,
                'kejadian' => $validated['kejadian'] ?? null,

                'status_laporan' => $statusLaporan,
                'tanggal_pengiriman' => $statusLaporan === 'Terkirim'
                    ? now()
                    : null,
            ]);

            $this->syncEvents($laporan, $validated);
            $this->storePhotos($laporan, $request);

            return $laporan;
        });

        return redirect()->route('match-summary.index')
            ->with(
                'success',
                $statusLaporan === 'Terkirim'
                    ? 'Match Summary berhasil dikirim.'
                    : 'Match Summary berhasil disimpan sebagai Draft.'
            );
    }

    // Menampilkan detail Match Summary
    public function show(Request $request, LaporanWasit $laporan): View
    {
        $laporan->load([
            'wasit.user',
            'penugasan.suratTugas',
            'detailGol',
            'kartuPertandingan',
            'fotoBukti',
        ]);

        // Wasit hanya dapat melihat laporan miliknya
        if ($request->user()->isWasit()) {
            abort_unless(
                $laporan->wasit_id === $request->user()->wasit?->id,
                403
            );
        }

        return view('match_summary.show', compact('laporan'));
    }

    // Form edit Match Summary
    public function edit(Request $request, LaporanWasit $laporan): View
    {
        $user = $request->user();

        abort_unless($user->isWasit(), 403);

        $laporan->load([
            'penugasan.suratTugas.penugasan.wasit.user',
            'detailGol',
            'kartuPertandingan',
            'fotoBukti',
        ]);

        abort_unless(
            $laporan->wasit_id === $user->wasit?->id,
            403
        );

        abort_unless(
            $laporan->bisaDiubahWasit(),
            403,
            'Match Summary ini sudah tidak dapat diubah.'
        );

        $penugasan = $laporan->penugasan;

        abort_unless(
            $penugasan
            && $penugasan->peran_wasit === 'Wasit Utama'
            && $penugasan->suratTugas?->status_surat === 'Terbit',
            403
        );

        $daftarPerangkat = $this->resolvePerangkatFromPenugasan($penugasan);

        [$namaTimA, $namaTimB] = $this->resolveTimNames($penugasan);

        return view('match_summary.form', compact(
            'penugasan',
            'laporan',
            'daftarPerangkat',
            'namaTimA',
            'namaTimB'
        ));
    }

    // Memperbarui Match Summary
    public function update(Request $request, LaporanWasit $laporan): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isWasit(), 403);

        abort_unless(
            $laporan->wasit_id === $user->wasit?->id,
            403
        );

        abort_unless(
            $laporan->bisaDiubahWasit(),
            403,
            'Match Summary ini sudah tidak dapat diubah.'
        );

        $laporan->load('penugasan.suratTugas.penugasan.wasit.user');

        $penugasan = $laporan->penugasan;

        abort_unless(
            $penugasan
            && $penugasan->wasit_id === $user->wasit?->id
            && $penugasan->peran_wasit === 'Wasit Utama'
            && $penugasan->suratTugas?->status_surat === 'Terbit',
            403
        );

        $validated = $this->validatePayload($request);

        $aksi = $request->input('aksi', 'draft');
        $statusLaporan = $aksi === 'kirim' ? 'Terkirim' : 'Draft';

        [$defaultTimA, $defaultTimB] = $this->resolveTimNames($penugasan);
        $perangkatFields = $this->extractPerangkatFields($penugasan);

        $skorBabak1A = (int) $validated['skor_babak_pertama_a'];
        $skorBabak1B = (int) $validated['skor_babak_pertama_b'];
        $skorBabak2A = (int) $validated['skor_babak_kedua_a'];
        $skorBabak2B = (int) $validated['skor_babak_kedua_b'];

        $skorAkhirA = $skorBabak1A + $skorBabak2A;
        $skorAkhirB = $skorBabak1B + $skorBabak2B;

        DB::transaction(function () use (
            $laporan,
            $validated,
            $request,
            $statusLaporan,
            $defaultTimA,
            $defaultTimB,
            $perangkatFields,
            $skorBabak1A,
            $skorBabak1B,
            $skorBabak2A,
            $skorBabak2B,
            $skorAkhirA,
            $skorAkhirB
        ) {
            $laporan->update([
                'asisten_wasit_1' => $perangkatFields['asisten_wasit_1'],
                'asisten_wasit_2' => $perangkatFields['asisten_wasit_2'],
                'wasit_pengganti' => $perangkatFields['wasit_pengganti'],

                'nama_tim_a' => $validated['nama_tim_a'] ?: $defaultTimA,
                'nama_tim_b' => $validated['nama_tim_b'] ?: $defaultTimB,

                'skor_babak_pertama_a' => $skorBabak1A,
                'skor_babak_pertama_b' => $skorBabak1B,
                'skor_babak_kedua_a' => $skorBabak2A,
                'skor_babak_kedua_b' => $skorBabak2B,

                'skor_extra_time_a' => null,
                'skor_extra_time_b' => null,
                'skor_penalty_a' => null,
                'skor_penalty_b' => null,

                'skor_akhir_a' => $skorAkhirA,
                'skor_akhir_b' => $skorAkhirB,

                'tambahan_waktu_babak_1' => $validated['tambahan_waktu_babak_1'] ?? 0,
                'tambahan_waktu_babak_2' => $validated['tambahan_waktu_babak_2'] ?? 0,

                'sikap_pemain_a' => $validated['sikap_pemain_a'] ?? null,
                'sikap_pemain_b' => $validated['sikap_pemain_b'] ?? null,
                'sikap_penonton' => $validated['sikap_penonton'] ?? null,
                'kejadian' => $validated['kejadian'] ?? null,

                'status_laporan' => $statusLaporan,
                'tanggal_pengiriman' => $statusLaporan === 'Terkirim'
                    ? now()
                    : null,
            ]);

            // Perbarui data kartu pemain
            $laporan->kartuPertandingan()->delete();

            $this->syncEvents($laporan, $validated);

            // Foto lama tetap disimpan, foto baru ditambahkan
            $this->storePhotos($laporan, $request);
        });

        return redirect()->route('match-summary.show', $laporan)
            ->with(
                'success',
                $statusLaporan === 'Terkirim'
                    ? 'Match Summary berhasil diperbarui dan dikirim.'
                    : 'Match Summary berhasil diperbarui sebagai Draft.'
            );
    }

    // Mengambil daftar perangkat dari Surat Tugas
    private function resolvePerangkatFromPenugasan(?Penugasan $penugasan): array
    {
        if (! $penugasan?->suratTugas) {
            return [];
        }

        $urutanPeran = [
            'Wasit Utama' => 1,
            'Asisten Wasit 1' => 2,
            'Asisten Wasit 2' => 3,
            'Wasit Cadangan' => 4,
        ];

        return $penugasan->suratTugas->penugasan
            ->sortBy(fn ($item) => $urutanPeran[$item->peran_wasit] ?? 99)
            ->values()
            ->map(fn ($item) => [
                'peran' => $item->peran_wasit,
                'nama' => $item->wasit?->user?->name ?? '-',
            ])
            ->all();
    }

    // Mengambil nama perangkat untuk disimpan pada laporan
    private function extractPerangkatFields(?Penugasan $penugasan): array
    {
        $daftar = $penugasan?->suratTugas?->penugasan ?? collect();

        return [
            'asisten_wasit_1' => $daftar
                ->firstWhere('peran_wasit', 'Asisten Wasit 1')
                ?->wasit?->user?->name,

            'asisten_wasit_2' => $daftar
                ->firstWhere('peran_wasit', 'Asisten Wasit 2')
                ?->wasit?->user?->name,

            'wasit_pengganti' => $daftar
                ->firstWhere('peran_wasit', 'Wasit Cadangan')
                ?->wasit?->user?->name,
        ];
    }

    // Mengambil nama tim dari nama pertandingan
    private function resolveTimNames(?Penugasan $penugasan): array
    {
        $namaPertandingan = trim(
            (string) ($penugasan?->suratTugas?->nama_pertandingan ?? '')
        );

        if (
            $namaPertandingan !== ''
            && preg_match('/^(.+?)\s+vs\.?\s+(.+)$/i', $namaPertandingan, $matches)
        ) {
            return [
                trim($matches[1]),
                trim($matches[2]),
            ];
        }

        return ['Tim Tuan Rumah', 'Tim Tamu'];
    }

    // Validasi data Match Summary
    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'nama_tim_a' => ['nullable', 'string', 'max:150'],
            'nama_tim_b' => ['nullable', 'string', 'max:150'],

            'skor_babak_pertama_a' => ['required', 'integer', 'min:0', 'max:50'],
            'skor_babak_pertama_b' => ['required', 'integer', 'min:0', 'max:50'],
            'skor_babak_kedua_a' => ['required', 'integer', 'min:0', 'max:50'],
            'skor_babak_kedua_b' => ['required', 'integer', 'min:0', 'max:50'],

            'tambahan_waktu_babak_1' => ['nullable', 'integer', 'min:0', 'max:30'],
            'tambahan_waktu_babak_2' => ['nullable', 'integer', 'min:0', 'max:30'],

            'sikap_pemain_a' => ['nullable', 'string', 'max:1000'],
            'sikap_pemain_b' => ['nullable', 'string', 'max:1000'],
            'sikap_penonton' => ['nullable', 'string', 'max:1000'],
            'kejadian' => ['nullable', 'string', 'max:2000'],

            'bukti_foto' => ['nullable', 'array'],
            'bukti_foto.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],

            'kartu' => ['nullable', 'array'],
            'kartu.*.nama_pemain' => ['required_with:kartu', 'string', 'max:150'],
            'kartu.*.nomor_punggung' => ['nullable', 'string', 'max:10'],
            'kartu.*.nama_tim' => ['required_with:kartu', 'string', 'max:150'],
            'kartu.*.jenis_kartu' => [
                'required_with:kartu',
                Rule::in(['Kuning', 'Merah']),
            ],
            'kartu.*.menit' => ['required_with:kartu', 'integer', 'min:1', 'max:150'],
            'kartu.*.alasan' => ['nullable', 'string', 'max:255'],
        ]);
    }

    // Menyimpan kartu pertandingan
    private function syncEvents(LaporanWasit $laporan, array $validated): void
    {
        foreach ($validated['kartu'] ?? [] as $kartu) {
            if (
                empty($kartu['nama_pemain'])
                || empty($kartu['nama_tim'])
                || empty($kartu['menit'])
            ) {
                continue;
            }

            KartuPertandingan::create([
                'laporan_wasit_id' => $laporan->id,
                'nama_tim' => $kartu['nama_tim'],
                'nama_pemain' => $kartu['nama_pemain'],
                'nomor_punggung' => $kartu['nomor_punggung'] ?? null,
                'jenis_kartu' => $kartu['jenis_kartu'],
                'menit' => $kartu['menit'],
                'alasan' => $kartu['alasan'] ?? null,
            ]);
        }
    }

    // Menyimpan foto bukti
    private function storePhotos(LaporanWasit $laporan, Request $request): void
    {
        if (! $request->hasFile('bukti_foto')) {
            return;
        }

        foreach ($request->file('bukti_foto') as $file) {
            $path = $file->store('match_summary_foto', 'public');

            FotoMatchSummary::create([
                'laporan_wasit_id' => $laporan->id,
                'nama_file' => $file->getClientOriginalName(),
                'path_file' => $path,
                'ukuran_file' => $file->getSize(),
            ]);
        }
    }
}
