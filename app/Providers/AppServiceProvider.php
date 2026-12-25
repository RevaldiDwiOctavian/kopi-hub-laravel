<?php

namespace App\Providers;

use App\Domains\Catalog\ItemAvailabilityChecker;
use App\Domains\Catalog\ManualAvailabilityChecker;
use App\Domains\Identity\ApprovalRequest;
use App\Domains\Outlet\Outlet;
use App\Policies\ApprovalPolicy;
use App\Policies\OutletPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ItemAvailabilityChecker::class, ManualAvailabilityChecker::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        Gate::policy(Outlet::class, OutletPolicy::class);
        Gate::policy(ApprovalRequest::class, ApprovalPolicy::class);

        if (config('broadcasting.default') === 'reverb') {
            require base_path('routes/channels.php');
        }
        RateLimiter::for('guest-checkout', fn (Request $request) => [
            Limit::perMinute(30)->by('browser:'.$request->session()->getId()),
            Limit::perMinute(240)->by('ip:'.$request->ip()),
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
