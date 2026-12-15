<?php

namespace App\Providers;

use App\Listeners\RecordUserLogin;
use App\Models\CastingProject;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        Gate::before(fn (?User $user): ?bool => $user?->isDevSuperAdmin() ? true : null);

        Event::listen(Login::class, RecordUserLogin::class);

        // View pagination default Laravel butuh Tailwind (nggak dipakai di sini) -> ikon panah
        // SVG jadi raksasa. Pakai markup bootstrap-4 (teks ‹ ›, tanpa SVG), gayanya di layouts/app.
        Paginator::defaultView('pagination::bootstrap-4');
        Paginator::defaultSimpleView('pagination::simple-bootstrap-4');

        View::composer('layouts.auth', function ($view) {
            $view->with([
                'authStats' => [
                    'talent' => User::query()->bukanDevSuperAdmin()->where('role', User::ROLE_EXTRAS)->where('status', 'aktif')->count(),
                    'lowongan' => CastingProject::lowonganTerbuka()->count(),
                ],
                'authQuote' => Arr::random(config('brand.quotes', ['Tiap cerita dimulai dari satu kesempatan.'])),
            ]);
        });

        // Arahkan user yang sudah login ke dashboard role-nya, bukan /home.
        RedirectIfAuthenticated::redirectUsing(fn () => Auth::user()?->dashboardUrl() ?? '/login');

        // Default Laravel 400 hari (576000 menit) kelamaan untuk cookie "Ingat saya" -> 30 hari.
        Auth::guard('web')->setRememberDuration(60 * 24 * 30);

        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
            // SECURITY-CHECKLIST.md #9: sebelumnya cuma andalkan SESSION_SECURE_COOKIE
            // di .env diisi manual saat deploy, dipaksa di sini biar tidak
            // bergantung Fakrul ingat set env var itu sendiri.
            Config::set('session.secure', true);
        }
    }
}
