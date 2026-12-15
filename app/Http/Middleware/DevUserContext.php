<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class DevUserContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $actor = $request->user();
        if (! $actor?->isDevSuperAdmin()) {
            if ($request->hasSession()) {
                $request->session()->forget(['dev_context_user_id', 'dev_context_role', 'dev_context_picker_role']);
            }

            return $next($request);
        }

        $request->attributes->set('dev_super_admin_actor', $actor);

        if (! $request->hasSession()) {
            return $next($request);
        }

        $adminOrKorlapPage = $request->routeIs(
            'admin.dashboard', 'admin.attendance.*', 'admin.absensi.*', 'admin.riwayat-kerja*', 'admin.work-history.*'
        );
        $mode = match (true) {
            $adminOrKorlapPage => in_array($request->session()->get('dev_context_role'), [User::ROLE_ADMIN, User::ROLE_KORLAP], true)
                ? $request->session()->get('dev_context_role')
                : ($request->is('admin/absensi', 'admin/absensi/*', 'admin/riwayat-kerja', 'admin/riwayat-kerja/*') ? User::ROLE_KORLAP : User::ROLE_ADMIN),
            $request->routeIs('korlap.*') => User::ROLE_KORLAP,
            $request->routeIs('client.*') => User::ROLE_CLIENT,
            $request->routeIs('extras.*') => User::ROLE_EXTRAS,
            default => null,
        };
        if (! $mode) {
            return $next($request);
        }

        $target = User::query()
            ->whereKey($request->session()->get('dev_context_user_id'))
            ->where('role', $mode)
            ->where('status', 'aktif')
            ->where('is_protected', false)
            ->bukanDevSuperAdmin()
            ->first();

        if (! $target || $request->session()->get('dev_context_role') !== $mode) {
            $request->session()->forget(['dev_context_user_id', 'dev_context_role']);
            $request->session()->put('dev_context_picker_role', $mode);

            return $next($request);
        }

        $request->session()->put('dev_context_picker_role', $mode);
        $request->attributes->set('dev_super_admin_context_target', $target);
        $authUser = Auth::user() ?? $actor;
        Auth::setUser($target);
        $request->setUserResolver(fn () => $target);

        try {
            return $next($request);
        } finally {
            Auth::setUser($authUser);
            $request->setUserResolver(fn () => $authUser);
        }
    }
}
