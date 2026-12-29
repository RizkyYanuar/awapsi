<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penugasan', function (Blueprint $table) {
            $table->dropUnique('penugasan_pertandingan_id_peran_wasit_unique');
            $table->dropUnique('penugasan_pertandingan_id_wasit_id_unique');
        });

        Schema::table('penugasan', function (Blueprint $table) {
            $table->foreignId('pertandingan_id')
                ->nullable()
                ->change();

            $table->unique(
                ['surat_tugas_id', 'peran_wasit'],
                'penugasan_surat_tugas_peran_unique'
            );

            $table->unique(
                ['surat_tugas_id', 'wasit_id'],
                'penugasan_surat_tugas_wasit_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('penugasan', function (Blueprint $table) {
            $table->dropUnique('penugasan_surat_tugas_peran_unique');
            $table->dropUnique('penugasan_surat_tugas_wasit_unique');
        });

        Schema::table('penugasan', function (Blueprint $table) {
            $table->foreignId('pertandingan_id')
                ->nullable(false)
                ->change();

            $table->unique(
                ['pertandingan_id', 'peran_wasit'],
                'penugasan_pertandingan_id_peran_wasit_unique'
            );

            $table->unique(
                ['pertandingan_id', 'wasit_id'],
                'penugasan_pertandingan_id_wasit_id_unique'
            );
        });
    }
};
