<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wasit;
use Illuminate\Database\Seeder;
use RuntimeException;

class ProfilWasitDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Profil contoh hanya tersedia di lingkungan local atau testing.');
        }

        foreach (range(1, 10) as $i) {
            $user = User::where('email', "wasit{$i}@awapsi.test")
                ->where('role', 'wasit')->where('status_akun', 'aktif')->first();

            if (! $user || $user->wasit()->exists()) {
                continue;
            }

            $lisensi = sprintf('DEMO-AWAPSI-%03d', $i);
            if (Wasit::where('nomor_lisensi', $lisensi)->exists()) {
                $this->command?->warn("Lisensi {$lisensi} sudah digunakan. Profil {$user->email} dilewati.");
                continue;
            }

            $user->wasit()->create([
                'nomor_lisensi' => $lisensi,
                'jenjang' => match (true) {
                    $i <= 3 => 'C1',
                    $i <= 7 => 'C2',
                    default => 'C3',
                },
                'status_ketersediaan' => 'tersedia',
            ]);
        }
    }
}
