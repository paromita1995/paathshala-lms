<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Time;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Date::use(CarbonImmutable::class);

        // Outside production, an N+1 query or a misspelt attribute is an error, not a surprise.
        Model::shouldBeStrict(! $this->app->isProduction());

        Paginator::defaultView('components.pagination');

        Gate::define('admin', fn (User $user) => $user->isAdmin());

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(Str::lower((string) $request->input('email')).'|'.$request->ip()));
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(600)->by($request->ip()));

        // @time($date) prints a UTC timestamp in the signed-in user's time zone.
        Blade::directive('time', fn (string $expression) => "<?php echo e(\\App\\Support\\Time::format($expression)); ?>");
    }
}
