<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_wasit', function (Blueprint $table) {
            $table->string('nama_tim_a', 150)->nullable();
            $table->string('nama_tim_b', 150)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('laporan_wasit', function (Blueprint $table) {
            $table->dropColumn(['nama_tim_a', 'nama_tim_b']);
        });
    }
};