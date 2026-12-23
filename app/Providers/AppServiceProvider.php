<?php

namespace App\Providers;

use App\Services\Genetics\GeneticsSettings;
use App\Services\Genetics\RandomSource;
use App\Services\Genetics\SystemRandomSource;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(RandomSource::class, SystemRandomSource::class);
        $this->app->bind(GeneticsSettings::class, fn () => GeneticsSettings::fromConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Inertia props are plain objects; the default {"data": ...} wrapper is only noise here.
        JsonResource::withoutWrapping();
    }
}
