<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['ketua', 'manager', 'wasit'])
                ->default('wasit');

            $table->enum('status_akun', ['aktif', 'nonaktif'])
                ->default('aktif');

            $table->index(['role', 'status_akun']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'status_akun']);
            $table->dropColumn(['role', 'status_akun']);
        });
    }
};
