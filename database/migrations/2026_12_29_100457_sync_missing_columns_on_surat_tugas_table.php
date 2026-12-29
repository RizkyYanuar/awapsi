<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_tugas', function (Blueprint $table) {
            $table->text('dasar')->nullable();
            $table->text('memperhatikan')->nullable();
            $table->string('nama_pertandingan', 200)->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('nama_sekretaris', 150)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('surat_tugas', function (Blueprint $table) {
            $table->dropColumn([
                'dasar',
                'memperhatikan',
                'nama_pertandingan',
                'tanggal_mulai',
                'tanggal_selesai',
                'nama_sekretaris',
            ]);
        });
    }
};
