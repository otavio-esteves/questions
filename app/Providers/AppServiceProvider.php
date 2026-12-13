<?php

namespace App\Providers;

use App\Http\ActiveAccountSessionHandler;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Date::use(CarbonImmutable::class);
        $application = $this->app;
        Session::extend('database', fn () => new ActiveAccountSessionHandler(
            DB::connection(config('session.connection')), (string) config('session.table'), (int) config('session.lifetime'), $application,
        ));
        DB::prohibitDestructiveCommands(! $this->app->environment('testing'));
        Password::defaults(fn () => Password::min(12)->max(128));
        RateLimiter::for('question-reports', fn (Request $request) => Limit::perHour(5)->by(
            $request->user() === null ? 'ip:'.$request->ip() : 'account:'.$request->user()->getAuthIdentifier(),
        ));
        RateLimiter::for('practice-starts', function (Request $request): array {
            $user = $request->user();

            return $user instanceof User && $user->hasVerifiedEmail()
                ? [Limit::perMinute(12)->by('account:'.$user->id)]
                : [
                    Limit::perMinute(6)->by('session:'.$request->session()->getId()),
                    Limit::perMinute(30)->by('ip-minute:'.$request->ip()),
                    Limit::perHour(120)->by('ip-hour:'.$request->ip()),
                ];
        });
        RateLimiter::for('study-updates', function (Request $request): array {
            $user = $request->user();

            return $user === null
                ? [Limit::perMinute(60)->by('session:'.$request->session()->getId()), Limit::perMinute(300)->by('ip:'.$request->ip())]
                : [Limit::perMinute(60)->by('account:'.$user->getAuthIdentifier())];
        });
        Livewire::setUpdateRoute(fn ($handle, string $path) => Route::post($path, $handle)
            ->middleware(['web', 'throttle:study-updates']));

        if ($this->app->environment('testing')) {
            $this->guardTestDatabase();
        }
    }

    private function guardTestDatabase(): void
    {
        /** @var array{driver: string, url: ?string, host: string, port: string|int, database: string, username: string, password: string} $connection */
        $connection = config('database.connections.pgsql');
        $endpoint = $connection['host'].':'.$connection['port'];

        if (config('database.default') !== 'pgsql'
            || $connection['driver'] !== 'pgsql'
            || filled($connection['url'])
            || ! in_array($endpoint, ['db-test:5432', '127.0.0.1:55433', 'localhost:55433'], true)
            || $connection['database'] !== 'questions_test'
            || $connection['username'] !== 'questions_test'
            || $connection['password'] === ''
        ) {
            throw new RuntimeException('Configure o PostgreSQL isolado conforme .env.testing.example.');
        }
    }
}
