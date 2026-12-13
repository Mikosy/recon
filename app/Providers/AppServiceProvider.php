<?php

namespace App\Providers;

use App\Models\Batch;
use App\Services\Recon\Sources\ApiSource;
use App\Services\Recon\Sources\DatabaseSource;
use App\Services\Recon\Sources\FileSource;
use App\Services\Recon\Sources\SystemSource;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Which source is used is decided by RECON_SOURCE in .env
        $this->app->bind(SystemSource::class, fn () => match (config('recon.source')) {
            'file'  => new FileSource(),
            'api'   => new ApiSource(),
            default => new DatabaseSource(),
        });
    }

    public function boot(): void
    {
        // Plain pagination markup, styled in public/css/recon.css
        Paginator::defaultView('pagination::bootstrap-4');
        Paginator::defaultSimpleView('pagination::simple-bootstrap-4');

        // Sidebar numbers (batches per status) on every page
        View::composer('layouts.app', function ($view) {
            if (auth()->check()) {
                $view->with('navCounts', Batch::query()
                    ->selectRaw('status, count(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status'));
            }
        });
    }
}