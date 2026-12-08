<?php

namespace App\Providers;

use App\Repositories\Contracts\FavoriteRepository;
use App\Repositories\Contracts\LookupRepository;
use App\Repositories\Contracts\PendingFileDeletionRepository;
use App\Repositories\Contracts\PropertyImageRepository;
use App\Repositories\Contracts\PropertyRepository;
use App\Repositories\Contracts\UserRepository;
use App\Repositories\Eloquent\EloquentFavoriteRepository;
use App\Repositories\Eloquent\EloquentLookupRepository;
use App\Repositories\Eloquent\EloquentPendingFileDeletionRepository;
use App\Repositories\Eloquent\EloquentPropertyImageRepository;
use App\Repositories\Eloquent\EloquentPropertyRepository;
use App\Repositories\Eloquent\EloquentUserRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(UserRepository::class, EloquentUserRepository::class);
        $this->app->bind(PropertyRepository::class, EloquentPropertyRepository::class);
        $this->app->bind(PropertyImageRepository::class, EloquentPropertyImageRepository::class);
        $this->app->bind(FavoriteRepository::class, EloquentFavoriteRepository::class);
        $this->app->bind(LookupRepository::class, EloquentLookupRepository::class);
        $this->app->bind(PendingFileDeletionRepository::class, EloquentPendingFileDeletionRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
