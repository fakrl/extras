<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuditDevSuperAdmin
{
    private const SENSITIVE_ROUTES = [
        'admin.akun.*',
        'admin.projects.*',
        'admin.attendance.*',
        'admin.absensi.*',
        'admin.dashboard',
        'admin.callsheet.*',
        'admin.extras.profile.*',
        'admin.negotiations.*',
        'admin.riwayat-kerja*',
        'client.extras.profil',
        'client.dashboard',
        'client.profil*',
        'client.projects.*',
        'client.reviews.*',
        'client.jadwal.*',
        'client.absensi.*',
        'contracts.*',
        'invoices.*',
        'payments.*',
        'project-attachments.download',
        'extras.profile.*',
        'extras.dashboard',
        'extras.projects.*',
        'extras.media.*',
        'extras.negotiations.*',
        'super-admin.akun.*',
        'super-admin.admins.*',
        'super-admin.activity-logs',
        'super-admin.search',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->attributes->get('dev_super_admin_actor') ?? $request->user();
        if (! $user?->isDevSuperAdmin()) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        if (! $request->isMethodSafe() || $routeName === 'notifications.baca') {
            $this->record('DEV_SUPER_ADMIN_WRITE', 'Dev super admin mengirim aksi tulis.', $request, $user, $routeName);
        }

        $response = $next($request);

        if ($response->isSuccessful() && $request->isMethodSafe() && $this->sensitive($routeName)) {
            $this->record('DEV_SUPER_ADMIN_SENSITIVE_READ', 'Dev super admin membuka data sensitif.', $request, $user, $routeName);
        }

        return $response;
    }

    private function sensitive(?string $routeName): bool
    {
        if ($routeName === null) {
            return false;
        }

        foreach (self::SENSITIVE_ROUTES as $pattern) {
            if (Str::is($pattern, $routeName)) {
                return true;
            }
        }

        return false;
    }

    private function record(string $action, string $description, Request $request, User $user, ?string $routeName): void
    {
        $subject = collect($request->route()?->parameters() ?? [])->first(fn ($value) => $value instanceof Model);
        ActivityLog::record($action, $description, $subject, [
            'route_name' => $routeName,
            'method' => $request->method(),
        ], $user);
    }
}
