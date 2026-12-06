<?php

namespace App\Providers;

use App\Models\Artist;
use App\Services\Metrics\DatabaseTranscriptMetrics;
use App\Services\Metrics\TranscriptMetrics;
use App\Support\OwnerOptions;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TranscriptMetrics::class, DatabaseTranscriptMetrics::class);
        $this->app->scoped(OwnerOptions::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('pagination.vaif');
        Paginator::defaultSimpleView('pagination.vaif-simple');

        // The artist the current user is operating on — shown in the sidebar.
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();

            $artist = null;

            if ($user) {
                if ($user->isArtist()) {
                    $artist = $user->artist;
                } elseif ($id = session('staff_artist_id')) {
                    $artist = Artist::find($id);
                }
            }

            $view->with('navArtist', $artist);
        });
    }
}
