<?php

namespace App\Providers;

use App\Models\Asset;
use App\Models\Vulnerability;
use App\Policies\AssetPolicy;
use App\Policies\VulnerabilityPolicy;
use App\Services\VulnerabilityService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Asset::class, AssetPolicy::class);
        Gate::policy(Vulnerability::class, VulnerabilityPolicy::class);

        View::composer(['layouts.app', 'layouts.partials.sidebar', 'layouts.partials.navbar'], function ($view): void {
            $user = Auth::user();
            if ($user === null) {
                $view->with('sidebarStats', [
                    'total' => 0,
                    'active' => 0,
                    'overdue' => 0,
                    'by_status' => [],
                    'by_severity' => [],
                ]);

                return;
            }

            $stats = app(VulnerabilityService::class)->stats(
                Vulnerability::visibleTo($user)->get()
            );

            $view->with('sidebarStats', $stats);
        });
    }
}
