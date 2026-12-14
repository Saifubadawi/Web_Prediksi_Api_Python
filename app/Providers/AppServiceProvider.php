<?php

namespace App\Providers;

use App\PredictionClient;
use App\Services\ApiPredictionClient;
use App\Services\DemoPredictionClient;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PredictionClient::class, function (Application $app): PredictionClient {
            return $app->make(
                config('emkl.ml_mode') === 'api'
                    ? ApiPredictionClient::class
                    : DemoPredictionClient::class
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
