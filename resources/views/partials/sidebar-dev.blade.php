@php
    $path = request()->path();
    $roles = [
            'admin' => ['label' => 'Admin', 'icon' => 'ti-user-cog', 'prefixes' => ['admin/dashboard', 'admin/projects', 'admin/akun', 'admin/users', 'admin/extras', 'admin/riwayat-kerja']],
        'korlap' => ['label' => 'Korlap', 'icon' => 'ti-map-pin', 'prefixes' => ['admin/absensi']],
        'client' => ['label' => 'Client', 'icon' => 'ti-building', 'prefixes' => ['client/', 'invoice/']],
        'extras' => ['label' => 'Extras', 'icon' => 'ti-user-star', 'prefixes' => ['extras/']],
    ];
@endphp

@include('partials.sidebar-dev-super_admin')

@php
    $activeRole = null;
    foreach ($roles as $role => $item) {
        $roleIsActive = collect($item['prefixes'])->contains(fn ($prefix) => str_starts_with($path, $prefix));
        if (in_array($role, ['admin', 'korlap'], true) && str_starts_with($path, 'admin/')) {
            $contextRole = request()->query('dev_role') ?? session('dev_context_role') ?? (str_starts_with($path, 'admin/absensi') ? 'korlap' : 'admin');
            $roleIsActive = $contextRole === $role;
        }
        if ($roleIsActive) {
            $activeRole = $role;
        }
    }
    $monitoringOpen = $activeRole !== null || request()->routeIs('super-admin.activity-logs', 'super-admin.monitoring.*', 'super-admin.mode.*');
@endphp

<details class="sidebar-dropdown sidebar-dev-monitoring" {{ $monitoringOpen ? 'open' : '' }}>
    <summary class="sidebar-dropdown-summary"><span><i class="ti ti-eye sb-ikon-mr"></i>Monitoring</span><i class="ti ti-chevron-right chevron-icon"></i></summary>
    <div class="sidebar-submenu">
        @foreach ($roles as $role => $item)
            @php
                $active = $activeRole === $role;
                $returnTo = match ($role) {
                    'admin' => '/admin/dashboard',
                    'korlap' => '/admin/absensi',
                    'client' => '/client/dashboard',
                    default => '/extras/dashboard',
                };
            @endphp
            <details class="sidebar-dropdown sidebar-dev-role" {{ $active ? 'open' : '' }}>
                <summary class="sidebar-dropdown-summary"><span><i class="ti {{ $item['icon'] }} sb-ikon-mr"></i>{{ $item['label'] }}</span><i class="ti ti-chevron-right chevron-icon"></i></summary>
                <div class="sidebar-submenu">
                    @include('partials.sidebar-'.$role)
                </div>
            </details>
        @endforeach
        <a href="{{ route('super-admin.activity-logs') }}" class="sidebar-link {{ request()->routeIs('super-admin.activity-logs') ? 'active' : '' }}"><i class="ti ti-activity"></i> Log Aktivitas</a>
    </div>
</details>

<a href="{{ route('super-admin.landing-settings') }}" class="sidebar-link {{ request()->routeIs('super-admin.landing-settings') ? 'active' : '' }}"><i class="ti ti-adjustments"></i> Landing Page Setting</a>
<a href="{{ route('ubah-password') }}" class="sidebar-link {{ request()->routeIs('ubah-password*') ? 'active' : '' }}"><i class="ti ti-settings"></i> Setting</a>
