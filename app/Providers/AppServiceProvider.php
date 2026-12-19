<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        
    }

    public function boot(): void
    {
        
        Gate::define('ketua', function (User $user): bool {
            return $user->isAktif() && $user->isKetua();
        });

        
        Gate::define('manager', function (User $user): bool {
            return $user->isAktif() && $user->isManager();
        });

        
        Gate::define('wasit', function (User $user): bool {
            return $user->isAktif() && $user->isWasit();
        });

        
        Gate::define('pengguna-aktif', function (User $user): bool {
            return $user->isAktif();
        });

        
        Gate::define('kelola-laporan', function (User $user): bool {
            return $user->isAktif()
                && ($user->isKetua() || $user->isManager());
        });
    }
}
