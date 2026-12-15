@php
    $path = request()->path();
    $roles = [
        'admin' => ['label' => 'Admin', 'icon' => 'ti-user-cog', 'prefixes' => ['admin/dashboard', 'admin/projects', 'admin/akun', 'admin/users', 'admin/extras']],
        'korlap' => ['label' => 'Korlap', 'icon' => 'ti-map-pin', 'prefixes' => ['admin/absensi', 'admin/riwayat-kerja']],
        'client' => ['label' => 'Client', 'icon' => 'ti-building', 'prefixes' => ['client/', 'invoice/']],
        'extras' => ['label' => 'Extras', 'icon' => 'ti-user-star', 'prefixes' => ['extras/']],
    ];
@endphp

@include('partials.sidebar-dev-super_admin')

@foreach ($roles as $role => $item)
    @php
        $active = collect($item['prefixes'])->contains(fn ($prefix) => str_starts_with($path, $prefix));
        if (in_array($role, ['admin', 'korlap'], true) && str_starts_with($path, 'admin/')) {
            $contextRole = session('dev_context_role') ?? ($path === 'admin/dashboard' ? 'admin' : 'korlap');
            $active = $contextRole === $role;
        }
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
            <a class="sidebar-link" href="{{ route('super-admin.mode.pilih', ['mode' => $role, 'kembali' => $returnTo]) }}"><i class="ti ti-user-search"></i> Pilih akun</a>
            @include('partials.sidebar-'.$role)
        </div>
    </details>
@endforeach

<details class="sidebar-dropdown sidebar-dev-monitoring" {{ request()->routeIs('super-admin.activity-logs', 'super-admin.monitoring.*', 'super-admin.mode.*') ? 'open' : '' }}>
    <summary class="sidebar-dropdown-summary"><span><i class="ti ti-eye sb-ikon-mr"></i>Monitoring</span><i class="ti ti-chevron-right chevron-icon"></i></summary>
    <div class="sidebar-submenu">
        <a href="{{ route('super-admin.activity-logs') }}" class="sidebar-link {{ request()->routeIs('super-admin.activity-logs') ? 'active' : '' }}"><i class="ti ti-activity"></i> Log Aktivitas</a>
    </div>
</details>

<a href="{{ route('super-admin.landing-settings') }}" class="sidebar-link {{ request()->routeIs('super-admin.landing-settings') ? 'active' : '' }}"><i class="ti ti-adjustments"></i> Landing Page Setting</a>
<a href="{{ route('ubah-password') }}" class="sidebar-link {{ request()->routeIs('ubah-password*') ? 'active' : '' }}"><i class="ti ti-settings"></i> Setting</a>
