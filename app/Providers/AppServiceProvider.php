<?php

namespace App\Providers;

use App\Models\Claim;
use App\Models\Report;
use App\Models\User;
use App\Observers\ReportMatchingObserver;
use Illuminate\Auth\Access\Response;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Report::observe(ReportMatchingObserver::class);

        Gate::define('archive-reports', fn (User $user): bool => $user->isAdmin());
        Gate::define('view-claim', fn (User $user, Claim $claim): Response => $claim->claimant_id === $user->id
            || $claim->finderIs($user)
            || ($user->isAdmin() && $claim->status === Claim::UNDER_REVIEW)
                ? Response::allow()
                : Response::denyAsNotFound());
    }
}
