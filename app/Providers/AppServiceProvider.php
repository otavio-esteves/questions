<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Date::use(CarbonImmutable::class);
        DB::prohibitDestructiveCommands(! $this->app->environment('testing'));
        Password::defaults(fn () => Password::min(12)->max(128));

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
