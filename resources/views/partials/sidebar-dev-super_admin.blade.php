@php
    $route = request()->path();
    $isAkunActive = str_starts_with($route, 'super-admin/akun') || str_starts_with($route, 'super-admin/admins');
    $sbMenungguKeputusan = \App\Models\CastingProject::where('client_request_status', 'menunggu_acc')->count()
        + \App\Models\CastingProject::tanpaPicClient()->count()
        + \App\Models\User::where('role', 'client')->where('wajib_ganti_password', true)->where('updated_at', '<=', now()->subDays(7))->count();
    $adminAktifIds = \App\Models\User::where('role', \App\Models\User::ROLE_ADMIN)->where('status', 'aktif')->pluck('id');
    $sbPantauTotal = collect(\App\Support\AdminRingkasan::tahapan(null, PHP_INT_MAX))
        ->flatMap(fn ($t) => $t['daftar'])
        ->contains(fn ($i) => $i['perlu'] && $adminAktifIds->contains($i['app']->castingProject?->admin_id));
    $korlapAktif = \App\Models\User::where('role', \App\Models\User::ROLE_KORLAP)->where('status', 'aktif')->get();
    $sbPantauKorlap = \App\Support\KorlapRingkasan::tugasTertunda($korlapAktif, 1)->isNotEmpty();
@endphp
<a href="{{ route('super-admin.dashboard') }}" class="sidebar-link {{ str_starts_with($route, 'super-admin/dashboard') ? 'active' : '' }}"><i class="ti ti-layout-dashboard"></i> Dashboard</a>
<a href="{{ route('super-admin.akun.index') }}" class="sidebar-link {{ $isAkunActive ? 'active' : '' }}"><i class="ti ti-users-group"></i> Manajemen Akun</a>
<a href="{{ route('admin.projects.index') }}" class="sidebar-link {{ str_starts_with($route, 'admin/projects') || str_starts_with($route, 'super-admin/persetujuan') ? 'active' : '' }}"><i class="ti ti-movie"></i> Proyek @if ($sbMenungguKeputusan)<span class="sb-dot sb-badge-count" aria-label="Ada yang perlu diputuskan">{{ $sbMenungguKeputusan }}</span>@endif</a>
<a href="{{ route('super-admin.attendance.index') }}" class="sidebar-link {{ str_starts_with($route, 'super-admin/attendance') ? 'active' : '' }}"><i class="ti ti-clipboard-check"></i> Absensi</a>
<a href="{{ route('super-admin.search') }}" class="sidebar-link {{ str_starts_with($route, 'super-admin/search') ? 'active' : '' }}"><i class="ti ti-search"></i> Pencarian</a>
