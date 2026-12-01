<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\Sensor;
use App\Models\AlertRule;
use App\Models\WebhookEndpoint;
use App\Models\WebhookDelivery;
use App\Models\Alert;
use App\Policies\SensorPolicy;
use App\Policies\AlertRulePolicy;
use App\Policies\WebhookEndpointPolicy;
use App\Policies\WebhookDeliveryPolicy;
use App\Policies\AlertPolicy;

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
        RateLimiter::for('readings',function(Request $request){
            return Limit::perMinute(120)->by($request->header('X-Api-Key') ?: $request->ip());
        });

        Gate::policy(Sensor::class, SensorPolicy::class);
        Gate::policy(AlertRule::class, AlertRulePolicy::class);
        Gate::policy(WebhookEndpoint::class, WebhookEndpointPolicy::class);
        Gate::policy(WebhookDelivery::class, WebhookDeliveryPolicy::class);
        Gate::policy(Alert::class, AlertPolicy::class);
    }
}
