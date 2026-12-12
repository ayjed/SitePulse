<?php

namespace App\Providers;

use App\Http\Middleware\RequireOwnerPageToken;
use App\Http\Middleware\StartOwnerSession;
use App\Models\Monitor;
use App\Models\User;
use App\Policies\MonitorPolicy;
use App\Support\Notifications\BoundedSmtpMailManager;
use App\Support\SafeHttp\Contracts\DnsResolverInterface;
use App\Support\SafeHttp\Contracts\HttpTransportInterface;
use App\Support\SafeHttp\CurlHttpTransport;
use App\Support\SafeHttp\NativeDnsResolver;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PreventRequestForgery::class, RequireOwnerPageToken::class);
        $this->app->bind(StartSession::class, StartOwnerSession::class);
        $this->app->bind(DnsResolverInterface::class, NativeDnsResolver::class);
        $this->app->bind(HttpTransportInterface::class, CurlHttpTransport::class);
        $this->app->singleton(BoundedSmtpMailManager::class, static fn ($app) => new BoundedSmtpMailManager($app));
        $this->app->extend('mail.manager', static fn ($manager, $app) => $app->make(BoundedSmtpMailManager::class));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-dashboard', static fn (User $user): bool => $user->isOwner());
        Gate::policy(Monitor::class, MonitorPolicy::class);
    }
}
