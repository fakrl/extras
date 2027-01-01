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
            'admin.dashboard', 'admin.attendance.*', 'admin.absensi.*', 'admin.riwayat-kerja*', 'admin.work-history', 'admin.work-history.*'
        );
        $requestedAdminContext = in_array($request->query('dev_role'), [User::ROLE_ADMIN, User::ROLE_KORLAP], true)
            ? $request->query('dev_role')
            : null;
        $mode = match (true) {
            $adminOrKorlapPage => $requestedAdminContext
                ?? (in_array($request->session()->get('dev_context_role'), [User::ROLE_ADMIN, User::ROLE_KORLAP], true)
                    ? $request->session()->get('dev_context_role')
                    : ($request->routeIs('admin.riwayat-kerja*', 'admin.work-history', 'admin.work-history.*')
                        ? User::ROLE_ADMIN
                        : ($request->is('admin/absensi', 'admin/absensi/*') ? User::ROLE_KORLAP : User::ROLE_ADMIN))),
            $request->routeIs('korlap.*') => User::ROLE_KORLAP,
            $request->routeIs('admin.*') => User::ROLE_ADMIN,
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

        if ($request->session()->get('dev_context_role') !== $mode) {
            // Konteks role lain tidak dihapus diam-diam: tetap tersimpan di
            // session dan pulih saat kembali ke role itu. Halaman ini saja
            // yang belum punya konteks, picker yang menanganinya.
            $request->session()->put('dev_context_picker_role', $mode);

            return $next($request);
        }

        if (! $target) {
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
