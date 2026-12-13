<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('dashboard.layouts.*', function (BladeView $view): void {
            $user = Auth::user();

            $view->with([
                'sidebarMenuView' => $user?->sidebarMenuView() ?? 'dashboard.layouts.menu.siswa',
                'navUserName' => $user?->name ?? '-',
                'navUserSubtitle' => $user?->profileSubtitle() ?? '-',
                'navUserInitials' => $user?->initials() ?? 'S',
                'navUserAvatar' => $user?->avatarUrl(),
                'navUserProfileUrl' => $user?->profileRoute() ?? route('profile.edit'),
            ]);
        });
    }
}
