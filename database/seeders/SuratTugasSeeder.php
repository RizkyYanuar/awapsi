<?php

namespace Database\Seeders;

use App\Models\SuratTugas;
use App\Models\User;
use App\Models\Wasit;
use App\Services\SuratTugasService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SuratTugasSeeder extends Seeder
{
    private const PERAN = ['Wasit Utama', 'Asisten Wasit 1', 'Asisten Wasit 2', 'Wasit Cadangan'];

    public function run(SuratTugasService $service): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Surat contoh hanya tersedia di lingkungan local atau testing.');
        }

        $manager = $this->akun('manager');
        $ketua = $this->akun('ketua');
        $this->call(ProfilWasitDemoSeeder::class);
        $email = array_map(fn ($i) => "wasit{$i}@awapsi.test", range(1, 10));
        $ids = Wasit::whereHas('user', fn ($user) => $user->whereIn('email', $email)
            ->where('role', 'wasit')->where('status_akun', 'aktif'))
            ->orderBy('id')->pluck('id');

        $hariIni = CarbonImmutable::now('Asia/Jakarta');
        // Nama, lokasi, selisih hari mulai dan selesai dari hari ini, status.
        $contoh = [
            ['Liga Askab Pekan 1', 'Stadion Si Jalak Harupat', -18, -18, 'Terbit'],
            ['Liga Askab Pekan 2', 'Stadion Sabilulungan', -14, -12, 'Terbit'],
            ['Piala Bupati U-21', 'Lapangan Trikora Baleendah', -8, -8, 'Terbit'],
            ['Persahabatan U-17', 'Lapangan Pakutandang Ciparay', -3, -3, 'Terbit'],
            ['Liga Askab Pekan 3', 'Stadion Si Jalak Harupat', 2, 2, 'Terbit'],
            ['Piala Pelajar U-15', 'Lapangan Gelora Majalaya', 5, 6, 'Diajukan'],
            ['Semifinal Piala Bupati', 'Stadion Sabilulungan', 9, 9, 'Perlu Revisi'],
            ['Final Piala Bupati', 'Stadion Si Jalak Harupat', 12, 12, 'Draft'],
        ];

        $dibuat = 0;
        foreach ($contoh as $i => [$nama, $lokasi, $awal, $akhir, $status]) {
            $nama = '[DEMO] '.$nama;
            $nomor = $status === 'Terbit' ? sprintf('DEMO/%03d/AWAPSI-KBD', $i + 1) : null;
            if (SuratTugas::where('nama_pertandingan', $nama)
                ->when($nomor, fn ($q) => $q->orWhere('nomor_surat', $nomor))->exists()) {
                continue;
            }

            $mulai = $hariIni->addDays($awal);
            $selesai = $hariIni->addDays($akhir)->toDateString();
            $waktu = $awal < 0 ? $mulai->subDays(2) : $hariIni;
            $tanggal = $mulai->toDateString();
            $tersedia = collect($service->getKetersediaanWasit($tanggal, $selesai))
                ->where('tersedia', true)->pluck('id');
            $pilihan = $ids->intersect($tersedia)->values();
            if ($pilihan->count() < count(self::PERAN)) {
                $this->command?->warn("{$nama} dilewati. Perlu empat wasit contoh yang tersedia.");
                continue;
            }

            $items = [];
            foreach (self::PERAN as $j => $peran) {
                $items[] = ['wasit_id' => $pilihan[($i * 3 + $j) % $pilihan->count()], 'peran_wasit' => $peran];
            }
            $service->validatePenugasan($items, null, $tanggal, $selesai);
            $atribut = [
                'created_by' => $manager->id,
                'nama_pertandingan' => $nama,
                'nomor_surat' => $nomor,
                'tanggal_pembuatan' => $waktu->subDay()->toDateString(),
                'tanggal_mulai' => $tanggal,
                'tanggal_selesai' => $selesai,
                'tanggal_terbit' => $nomor ? $waktu->toDateString() : null,
                'tempat_penugasan' => $lokasi,
                'dasar' => SuratTugas::DEFAULT_DASAR,
                'memperhatikan' => SuratTugas::DEFAULT_MEMPERHATIKAN,
                'tujuan_penugasan' => $service->generateTujuanUntuk($nama, $tanggal, $selesai, $lokasi, $items),
                'nama_penandatangan' => $nomor ? $ketua->name : null,
                'nama_sekretaris' => 'Sekretaris Demo',
                'status_surat' => $status,
                'pernah_diajukan' => $status !== 'Draft',
            ];
            $this->simpan($atribut, $items, $ketua, $waktu);
            $dibuat++;
        }
        $this->command?->info("Surat contoh baru: {$dibuat} dari ".count($contoh).' skenario.');
    }

    private function akun(string $role): User
    {
        return User::where('email', "{$role}@awapsi.test")->where('role', $role)
            ->where('status_akun', 'aktif')->first()
            ?? throw new RuntimeException("Akun contoh {$role}@awapsi.test belum ada atau tidak aktif.");
    }

    private function simpan(array $atribut, array $items, User $ketua, CarbonImmutable $waktu): void
    {
        $path = null;
        try {
            DB::transaction(function () use ($atribut, $items, $ketua, $waktu, &$path) {
                $surat = SuratTugas::create($atribut);
                $surat->penugasan()->createMany($items);
                $terbit = $surat->status_surat === 'Terbit';

                if ($terbit || $surat->status_surat === 'Perlu Revisi') {
                    $surat->verifikasi()->create([
                        'verified_by' => $ketua->id,
                        'status_verifikasi' => $terbit ? 'Disetujui' : 'Perlu Revisi',
                        'catatan' => $terbit ? 'Susunan perangkat pertandingan disetujui.' : 'Lengkapi alamat stadion dengan nama kecamatan sebelum mengajukan ulang.',
                        'tanggal_verifikasi' => $waktu,
                    ]);
                }

                if ($terbit) {
                    $surat->load('penugasan.wasit.user');
                    $pdf = Pdf::loadView('pdf.surat-tugas', compact('surat'))->setPaper('a4', 'portrait');
                    $path = 'surat_tugas/demo/'.Str::uuid().'.pdf';
                    if (! Storage::disk('local')->put($path, $pdf->output())) {
                        throw new RuntimeException('PDF contoh gagal disimpan.');
                    }
                    $surat->update(['file_surat' => $path]);
                }
            });
        } catch (Throwable $error) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
    }
}
