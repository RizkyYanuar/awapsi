<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Match Summary tidak wajib memakai master pertandingan
        Schema::table('laporan_wasit', function (Blueprint $table) {
            $table->foreignId('pertandingan_id')
                ->nullable()
                ->change();
        });

        // Detail gol menggunakan nama tim langsung
        Schema::table('detail_gol', function (Blueprint $table) {
            $table->string('nama_tim', 150)->nullable();

            $table->foreignId('tim_id')
                ->nullable()
                ->change();
        });

        // Kartu pertandingan menggunakan nama tim langsung
        Schema::table('kartu_pertandingan', function (Blueprint $table) {
            $table->string('nama_tim', 150)->nullable();

            $table->foreignId('tim_id')
                ->nullable()
                ->change();
        });

        // Pindahkan nama tim lama dari tabel master tim
        $golRows = DB::table('detail_gol')
            ->leftJoin('tim', 'detail_gol.tim_id', '=', 'tim.id')
            ->select('detail_gol.id', 'tim.nama_tim')
            ->get();

        foreach ($golRows as $row) {
            if ($row->nama_tim !== null) {
                DB::table('detail_gol')
                    ->where('id', $row->id)
                    ->update(['nama_tim' => $row->nama_tim]);
            }
        }

        $kartuRows = DB::table('kartu_pertandingan')
            ->leftJoin('tim', 'kartu_pertandingan.tim_id', '=', 'tim.id')
            ->select('kartu_pertandingan.id', 'tim.nama_tim')
            ->get();

        foreach ($kartuRows as $row) {
            if ($row->nama_tim !== null) {
                DB::table('kartu_pertandingan')
                    ->where('id', $row->id)
                    ->update(['nama_tim' => $row->nama_tim]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('detail_gol', function (Blueprint $table) {
            $table->dropColumn('nama_tim');
        });

        Schema::table('kartu_pertandingan', function (Blueprint $table) {
            $table->dropColumn('nama_tim');
        });

        // Kolom ID tetap nullable agar rollback tidak merusak data baru.
    }
};
