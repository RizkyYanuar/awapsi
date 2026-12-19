<?php

namespace App\Policies;

use App\Models\LaporanWasit;
use App\Models\User;

class LaporanWasitPolicy
{
    
    public function viewAny(User $user): bool
    {
        return $user->isAktif()
            && in_array($user->role, ['ketua', 'manager', 'wasit'], true);
    }

    
    public function view(User $user, LaporanWasit $laporanWasit): bool
    {
        if (! $user->isAktif()) {
            return false;
        }

        if ($user->isKetua() || $user->isManager()) {
            return true;
        }

        if ($user->isWasit()) {
            return $laporanWasit->wasit()
                ->where('user_id', $user->id)
                ->exists();
        }

        return false;
    }

    
    public function create(User $user): bool
    {
        return $user->isAktif() && $user->isWasit();
    }

    
    public function update(User $user, LaporanWasit $laporanWasit): bool
    {
        if (! $user->isAktif()) {
            return false;
        }

        if ($user->isManager()) {
            return $laporanWasit->status_laporan === 'Terkirim';
        }

        if ($user->isWasit()) {
            return $laporanWasit->wasit()
                ->where('user_id', $user->id)
                ->exists()
                && in_array(
                    $laporanWasit->status_laporan,
                    ['Draft', 'Perlu Revisi'],
                    true
                );
        }

        return false;
    }

    
    public function delete(User $user, LaporanWasit $laporanWasit): bool
    {
        return $user->isAktif()
            && $user->isWasit()
            && $laporanWasit->wasit()
                ->where('user_id', $user->id)
                ->exists()
            && $laporanWasit->status_laporan === 'Draft';
    }

    
    public function restore(User $user, LaporanWasit $laporanWasit): bool
    {
        return false;
    }

    
    public function forceDelete(User $user, LaporanWasit $laporanWasit): bool
    {
        return false;
    }
}
