<?php

namespace App\Providers;

use App\Models\PengajuanDinas;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\Presensi;
use App\Models\QrDinas;
use App\Policies\DinasPolicy;
use App\Policies\PengajuanPolicy;
use App\Policies\PresensiPolicy;
use App\Policies\QrDinasPolicy;
use App\Services\FaceVerifier;
use App\Services\RealtimeNotifier;
use App\Services\SimulatedFaceVerifier;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FaceVerifier::class, SimulatedFaceVerifier::class);
        $this->app->singleton(RealtimeNotifier::class);
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        Model::preventLazyLoading(! $this->app->isProduction());
        Paginator::defaultView('components.ui.pagination');

        Gate::policy(PengajuanLembur::class, PengajuanPolicy::class);
        Gate::policy(PengajuanIzin::class, PengajuanPolicy::class);
        Gate::policy(PengajuanDinas::class, DinasPolicy::class);
        Gate::policy(Presensi::class, PresensiPolicy::class);
        Gate::policy(QrDinas::class, QrDinasPolicy::class);
    }
}
