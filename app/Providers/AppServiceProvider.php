<?php

namespace App\Providers;

use App\Models\Proposal;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('layouts.app', function ($view) {
            $user = Auth::user();
            if (!$user || $user->isAdmin()) {
                $view->with('sidebarLpjCompletedCount', 0);
                return;
            }

            $query = Proposal::whereHas('lpjReport', fn ($q) => $q->where('status', 'APPROVED'));

            if ($user->isApplicant()) {
                $query->where('user_id', $user->id);
            }

            $view->with('sidebarLpjCompletedCount', $query->count());
        });
    }
}