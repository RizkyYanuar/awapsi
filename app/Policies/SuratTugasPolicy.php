<?php

namespace App\Policies;

use App\Models\SuratTugas;
use App\Models\User;

class SuratTugasPolicy
{
    
    public function viewAny(User $user): bool
    {
        return $user->isAktif()
            && in_array($user->role, ['ketua', 'manager', 'wasit'], true);
    }

    
    public function view(User $user, SuratTugas $suratTugas): bool
    {
        if (! $user->isAktif()) {
            return false;
        }

        if ($user->isKetua() || $user->isManager()) {
            return true;
        }

        if ($user->isWasit()) {
            return $suratTugas->status_surat === 'Terbit'
                && $suratTugas->penugasan()
                    ->whereHas('wasit', function ($query) use ($user) {
                        $query->where('user_id', $user->id);
                    })
                    ->exists();
        }

        return false;
    }

    
    public function create(User $user): bool
    {
        return $user->isAktif() && $user->isKetua();
    }

    
    public function update(User $user, SuratTugas $suratTugas): bool
    {
        return $user->isAktif()
            && $user->isKetua()
            && in_array($suratTugas->status_surat, ['Draft', 'Perlu Revisi'], true);
    }

    
    public function delete(User $user, SuratTugas $suratTugas): bool
    {
        return $user->isAktif()
            && $user->isKetua()
            && $suratTugas->status_surat === 'Draft';
    }

    
    public function restore(User $user, SuratTugas $suratTugas): bool
    {
        return false;
    }

    
    public function forceDelete(User $user, SuratTugas $suratTugas): bool
    {
        return false;
    }
}
