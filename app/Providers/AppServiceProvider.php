<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        view()->composer('partials.app-header', function ($view): void {
            $notifications = auth()->check() && Schema::hasTable('notifications')
                ? DB::table('notifications')
                    ->where('notifications.user_id', auth()->id())
                    ->leftJoin('pkl_cover_letter_requests', 'pkl_cover_letter_requests.id', '=', 'notifications.pkl_cover_letter_request_id')
                    ->select('notifications.*', 'pkl_cover_letter_requests.status as cover_letter_status')
                    ->orderByDesc('notifications.created_at')
                    ->limit(5)
                    ->get()
                : collect();

            $view->with('notifications', $notifications);
        });
    }
}
