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
}
