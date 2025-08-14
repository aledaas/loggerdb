<?php

namespace aledaas\LoggerDb;

use Illuminate\Support\ServiceProvider;
use aledaas\LoggerDb\Services\DbLogger;

class LoggerDbServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/loggerdb.php', 'loggerdb');

        $this->app->singleton(DbLogger::class, function () {
            return new DbLogger();
        });
    }

    public function boot(): void
    {
        // Publicar config
        $this->publishes([
            __DIR__.'/../config/loggerdb.php' => config_path('loggerdb.php'),
        ], 'loggerdb-config');

        // Publicar migraciones
        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'loggerdb-migrations');
    }
}
