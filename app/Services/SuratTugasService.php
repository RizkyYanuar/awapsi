<?php

namespace App\Services;

use App\Models\Penugasan;
use App\Models\SuratTugas;
use App\Models\User;
use App\Models\Wasit;
use App\Notifications\AwapsiNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SuratTugasService
{
    /**
     * Daftar ketersediaan seluruh wasit aktif diurutkan A-Z berdasarkan nama.
     *
     * @return array<int, array{id:int, nama:string, jenjang:string, nomor_lisensi:string, tersedia:bool, keterangan:string}>
     */
    public function getKetersediaanWasit(string $tanggalMulai, string $tanggalSelesai, ?int $ignoreSuratId = null): array
    {
        $wasitList = Wasit::with('user')
            ->join('users', 'wasit.user_id', '=', 'users.id')
            ->where('users.status_akun', 'aktif')
            ->orderBy('users.name', 'asc')
            ->select('wasit.*')
            ->get();

        $penugasanTerbit = Penugasan::with('suratTugas')
            ->when($ignoreSuratId, fn ($q) => $q->where('surat_tugas_id', '!=', $ignoreSuratId))
            ->whereHas('suratTugas', function ($q) use ($tanggalMulai, $tanggalSelesai) {
                $q->where('status_surat', 'Terbit')
                  ->whereNotNull('tanggal_mulai')
                  ->whereNotNull('tanggal_selesai')
                  ->whereDate('tanggal_mulai', '<=', $tanggalSelesai)
                  ->whereDate('tanggal_selesai', '>=', $tanggalMulai);
            })
            ->get()
            ->groupBy('wasit_id');

        return $wasitList->map(function (Wasit $wasit) use ($penugasanTerbit) {
            $tersedia = true;
            $keterangan = 'Tersedia';

            if ($wasit->status_ketersediaan !== 'tersedia') {
                $tersedia = false;
                $keterangan = 'Tidak Tersedia (Berhalangan)';
            } elseif ($penugasanTerbit->has($wasit->id)) {
                $bentrok = $penugasanTerbit->get($wasit->id)->first();
                $surat = $bentrok->suratTugas;
                $tersedia = false;
                $keterangan = 'Jadwal bentrok dengan surat ' . ($surat->nomor_surat ?: "#{$surat->id}");
            }

            return [
                'id' => $wasit->id,
                'nama' => $wasit->user->name,
                'jenjang' => $wasit->jenjang,
                'nomor_lisensi' => $wasit->nomor_lisensi,
                'tersedia' => $tersedia,
                'keterangan' => $keterangan,
            ];
        })->values()->all();
    }

    /**
     * Menyusun teks bagian UNTUK pada Surat Tugas berdasarkan peran wasit & rentang tanggal.
     *
     * @param  array<int, array{peran_wasit:string}>  $penugasanItems
     */
    public function generateTujuanUntuk(
        string $namaPertandingan,
        string $tanggalMulai,
        string $tanggalSelesai,
        string $tempatPenugasan,
        array $penugasanItems
    ): string {
        $peranList = collect($penugasanItems)->pluck('peran_wasit');
        $adaWasit = $peranList->contains(fn ($p) => in_array($p, ['Wasit Utama', 'Wasit Cadangan'], true));
        $adaAsisten = $peranList->contains(fn ($p) => in_array($p, ['Asisten Wasit 1', 'Asisten Wasit 2'], true));

        $sebutanPeran = match (true) {
            $adaWasit && $adaAsisten => 'Wasit dan Asisten Wasit',
            $adaAsisten => 'Asisten Wasit',
            default => 'Wasit',
        };


        $tglMulai = Carbon::parse($tanggalMulai)->locale('id');
        $tglSelesai = Carbon::parse($tanggalSelesai)->locale('id');

        if ($tglMulai->isSameDay($tglSelesai)) {
            $rentangTgl = $tglMulai->translatedFormat('d F Y');
        } elseif ($tglMulai->isSameMonth($tglSelesai)) {
            $rentangTgl = $tglMulai->format('d') . ' – ' . $tglSelesai->translatedFormat('d F Y');
        } else {
            $rentangTgl = $tglMulai->translatedFormat('d F Y') . ' – ' . $tglSelesai->translatedFormat('d F Y');
        }

        return implode("\n", [
            "1. Bertugas sebagai {$sebutanPeran} pada {$namaPertandingan} pada tanggal {$rentangTgl} di {$tempatPenugasan}.",
            '2. Petugas diwajibkan hadir di venue paling lambat 2 (dua) jam sebelum pertandingan dimulai.',
            '3. Melaksanakan tugas dengan penuh rasa tanggung jawab dan berkoordinasi dalam tugasnya.',
            '4. Surat tugas ini berlaku sejak ditetapkan hingga berakhirnya kegiatan.',
        ]);
    }

    /**
     * Validasi aturan bisnis penugasan wasit (BR-12, BR-13, dan ketersediaan rentang tanggal surat Terbit).
     *
     * @param  array<int, array{wasit_id:int, peran_wasit:string}>  $items
     */
    public function validatePenugasan(
        array $items,
        ?int $ignoreSuratId = null,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): void {
        if (empty($items)) {
            throw ValidationException::withMessages([
                'penugasan' => 'Minimal harus ada satu penugasan wasit pada surat tugas.',
            ]);
        }

        $wasitIds = collect($items)->pluck('wasit_id')->unique()->all();
        $wasitMap = Wasit::with('user')->whereIn('id', $wasitIds)->get()->keyBy('id');

        $seenSuratWasit = [];

        foreach ($items as $index => $item) {
            $wasit = $wasitMap->get($item['wasit_id']);

            if (! $wasit) {
                throw ValidationException::withMessages([
                    "penugasan.{$index}" => 'Data wasit tidak ditemukan.',
                ]);
            }

            if (isset($seenSuratWasit[$wasit->id])) {
                throw ValidationException::withMessages([
                    "penugasan.{$index}" => "Wasit {$wasit->user->name} tidak boleh dipilih dua kali dalam penugasan yang sama.",
                ]);
            }
            $seenSuratWasit[$wasit->id] = true;

            if (! $wasit->user->isAktif()) {
                throw ValidationException::withMessages([
                    "penugasan.{$index}" => "Wasit {$wasit->user->name} berstatus akun nonaktif (BR-12).",
                ]);
            }

            if ($wasit->status_ketersediaan !== 'tersedia') {
                throw ValidationException::withMessages([
                    "penugasan.{$index}" => "Wasit {$wasit->user->name} sedang berhalangan dan tidak dapat ditugaskan (BR-12).",
                ]);
            }

            if ($tanggalMulai && $tanggalSelesai) {
                $bentrokSurat = Penugasan::with('suratTugas')
                    ->where('wasit_id', $wasit->id)
                    ->when($ignoreSuratId, fn ($q) => $q->where('surat_tugas_id', '!=', $ignoreSuratId))
                    ->whereHas('suratTugas', function ($q) use ($tanggalMulai, $tanggalSelesai) {
                        $q->where('status_surat', 'Terbit')
                          ->whereNotNull('tanggal_mulai')
                          ->whereNotNull('tanggal_selesai')
                          ->whereDate('tanggal_mulai', '<=', $tanggalSelesai)
                          ->whereDate('tanggal_selesai', '>=', $tanggalMulai);
                    })
                    ->first();

                if ($bentrokSurat) {
                    $nomor = $bentrokSurat->suratTugas->nomor_surat ?: "#{$bentrokSurat->surat_tugas_id}";
                    throw ValidationException::withMessages([
                        "penugasan.{$index}" => "Wasit {$wasit->user->name} sudah ditugaskan melalui surat {$nomor} pada rentang tanggal tersebut (BR-13).",
                    ]);
                }
            }
        }
    }

    public function ajukan(SuratTugas $surat): void
    {
        DB::transaction(function () use ($surat) {
            $surat = SuratTugas::lockForUpdate()->findOrFail($surat->id);
            Gate::authorize('submit', $surat);

            if (! $surat->tanggal_mulai || ! $surat->tanggal_selesai) {
                throw ValidationException::withMessages(['surat' => 'Lengkapi tanggal pertandingan sebelum mengajukan surat.']);
            }

            $this->validatePenugasan(
                $surat->penugasan()->get(['wasit_id', 'peran_wasit'])->toArray(),
                $surat->id,
                $surat->tanggal_mulai->toDateString(),
                $surat->tanggal_selesai->toDateString()
            );

            $penerima = User::where('role', 'ketua')->where('status_akun', 'aktif')->get();
            if ($penerima->isEmpty()) {
                throw ValidationException::withMessages([
                    'surat' => 'Belum ada akun Ketua aktif. Pengajuan dibatalkan. Simpan perubahan terlebih dahulu.',
                ]);
            }

            $ulang = $surat->pernah_diajukan;
            $surat->update(['status_surat' => 'Diajukan', 'pernah_diajukan' => true]);

            foreach ($penerima as $ketua) {
                $ketua->notify(new AwapsiNotification(
                    $ulang ? 'Pengajuan ulang surat tugas' : 'Pengajuan surat tugas',
                    "Periksa surat penugasan untuk {$surat->nama_pertandingan} di {$surat->tempat_penugasan}.",
                    'surat_diajukan',
                    route('verifikasi.show', $surat, false)
                ));
            }
        });
    }

    public function verifikasi(SuratTugas $surat, User $ketua, string $keputusan, ?string $catatan): void
    {
        $path = null;
        try {
            DB::transaction(function () use ($surat, $ketua, $keputusan, $catatan, &$path) {
                $surat = SuratTugas::lockForUpdate()->findOrFail($surat->id);
                Gate::forUser($ketua)->authorize('verify', $surat);

                $terbit = $keputusan === 'Disetujui';
                if (! $terbit && ($keputusan !== 'Perlu Revisi' || blank($catatan))) {
                    throw ValidationException::withMessages(['catatan' => 'Tuliskan alasan revisi.']);
                }

                if ($terbit) {
                    // Urutkan penerbitan serentak sebelum membaca nomor surat dan jadwal.
                    User::where('role', 'ketua')->orderBy('id')->lockForUpdate()->firstOrFail();
                    $items = $surat->penugasan()->lockForUpdate()->get(['wasit_id', 'peran_wasit'])->toArray();
                    Wasit::whereIn('id', array_column($items, 'wasit_id'))->orderBy('id')->lockForUpdate()->get();
                    if (! $surat->tanggal_mulai || ! $surat->tanggal_selesai || $surat->tanggal_mulai->gt($surat->tanggal_selesai)) {
                        throw ValidationException::withMessages(['keputusan' => 'Tanggal pertandingan tidak valid. Kembalikan surat untuk revisi.']);
                    }
                    $this->validatePenugasan(
                        $items, $surat->id, $surat->tanggal_mulai->toDateString(), $surat->tanggal_selesai->toDateString()
                    );
                }

                $waktu = now('Asia/Jakarta');
                $surat->verifikasi()->create([
                    'verified_by' => $ketua->id,
                    'status_verifikasi' => $keputusan,
                    'catatan' => $catatan,
                    'tanggal_verifikasi' => $waktu,
                ]);

                if ($terbit) {
                    $path = 'surat_tugas/'.Str::uuid().'.pdf';
                    $this->terbitkan($surat, $ketua, $waktu, $path);
                } else {
                    $surat->update(['status_surat' => 'Perlu Revisi']);
                }

                $surat->pembuat->notify(new AwapsiNotification(
                    $terbit ? 'Surat tugas terbit' : 'Surat tugas perlu revisi',
                    $terbit
                        ? "Surat {$surat->nomor_surat} untuk {$surat->nama_pertandingan} telah terbit."
                        : "Perbaiki surat {$surat->nama_pertandingan}. Catatan Ketua: {$catatan}",
                    $terbit ? 'surat_terbit' : 'surat_revisi',
                    route('surat-tugas.show', $surat, false)
                ));
            });
        } catch (\Throwable $error) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
    }

    private function terbitkan(SuratTugas $surat, User $ketua, Carbon $waktu, string $path): void
    {
        $terakhir = SuratTugas::whereNotNull('nomor_surat')->pluck('nomor_surat')
            ->max(fn (string $nomor) => (int) Str::before($nomor, '/')) ?? 0;
        $bulan = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $nomor = sprintf('%03d/ST-WASIT/AWAPSI-KBD/%s/%s', $terakhir + 1, $bulan[$waktu->month - 1], $waktu->year);

        $surat->update([
            'nomor_surat' => $surat->nomor_surat ?? $nomor,
            'tanggal_terbit' => $waktu->toDateString(),
            'nama_penandatangan' => $ketua->name,
            'nama_sekretaris' => $surat->nama_sekretaris ?: 'Ahmad Djohara',
            'status_surat' => 'Terbit',
            'file_surat' => $path,
        ]);

        $surat->load('penugasan.wasit.user');
        try {
            $pdf = Pdf::loadView('pdf.surat-tugas', compact('surat'))->setPaper('a4', 'portrait');
            if (! Storage::disk('local')->put($path, $pdf->output())) {
                throw new \RuntimeException('Penyimpanan PDF surat tugas gagal.');
            }
        } catch (\Throwable $error) {
            report($error);
            throw ValidationException::withMessages([
                'keputusan' => 'PDF gagal dibuat atau disimpan. Surat masih menunggu pemeriksaan.',
            ]);
        }

        foreach ($surat->penugasan->pluck('wasit.user')->unique('id') as $user) {
            $user->notify(new AwapsiNotification(
                'Surat tugas terbit',
                "Anda ditugaskan pada {$surat->nama_pertandingan}. Nomor surat {$surat->nomor_surat}.",
                'surat_terbit'
            ));
        }
    }
}
