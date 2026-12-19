<?php

namespace App\Policies;

use App\Models\LaporanKhusus;
use App\Models\User;

class LaporanKhususPolicy
{
    
    public function viewAny(User $user): bool
    {
        return $user->isAktif()
            && in_array($user->role, ['ketua', 'manager', 'wasit'], true);
    }

    
    public function view(User $user, LaporanKhusus $laporanKhusus): bool
    {
        if (! $user->isAktif()) {
            return false;
        }

        if ($user->isKetua() || $user->isManager()) {
            return true;
        }

        if ($user->isWasit()) {
            return $laporanKhusus->user_id === $user->id;
        }

        return false;
    }

    
    public function create(User $user): bool
    {
        return $user->isAktif() && $user->isWasit();
    }

    
    public function update(User $user, LaporanKhusus $laporanKhusus): bool
    {
        if (! $user->isAktif()) {
            return false;
        }

        if ($user->isManager()) {
            return $laporanKhusus->status_laporan === 'Dilaporkan'
                || $laporanKhusus->status_laporan === 'Ditinjau';
        }

        if ($user->isWasit()) {
            return $laporanKhusus->user_id === $user->id
                && $laporanKhusus->status_laporan === 'Dilaporkan';
        }

        return false;
    }

    
    public function delete(User $user, LaporanKhusus $laporanKhusus): bool
    {
        return $user->isAktif()
            && $user->isWasit()
            && $laporanKhusus->user_id === $user->id
            && $laporanKhusus->status_laporan === 'Dilaporkan';
    }

    
    public function restore(User $user, LaporanKhusus $laporanKhusus): bool
    {
        return false;
    }

    
    public function forceDelete(User $user, LaporanKhusus $laporanKhusus): bool
    {
        return false;
    }
}
