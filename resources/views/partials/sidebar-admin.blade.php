@php
    $route = request()->path();
    // CO.2.4: titik merah / badge angka = ada tugas tertunda (AdminRingkasan, sudah ada) ATAU pengingat SA belum dibaca.
    $sbTugasTertundaJumlah = collect(\App\Support\AdminRingkasan::untuk(auth()->user()))->sum('jumlah');
    $sbPengingatSa = auth()->user()->unreadNotifications()->where('data->jenis', 'pengingat_sa')->count();
    $sbTugasTertundaTotal = $sbTugasTertundaJumlah + $sbPengingatSa;
    $sbTugasTertunda = $sbTugasTertundaTotal > 0;
@endphp

<div class="sidebar-group-label">Operasional Proyek</div>
<a href="{{ url('/admin/dashboard') }}?dev_role=admin" class="sidebar-link {{ str_starts_with($route, 'admin/dashboard') ? 'active' : '' }}">
    <i class="ti ti-layout-dashboard"></i> Dashboard
</a>
<details class="sidebar-dropdown" {{ str_starts_with($route, 'admin/projects') ? 'open' : '' }}>
    <summary class="sidebar-dropdown-summary">
        <span><i class="ti ti-movie" style="margin-right: 6px;"></i> Proyek saya</span>
        @if ($sbTugasTertunda)<span class="sb-dot sb-badge-count" aria-label="Ada tugas tertunda" title="{{ $sbTugasTertundaTotal }} tugas tertunda di proyek saya">{{ $sbTugasTertundaTotal }}</span>@endif
        <i class="ti ti-chevron-right chevron-icon"></i>
    </summary>
    <div class="sidebar-submenu">
        <a href="{{ route('admin.projects.index') }}" class="sidebar-link {{ str_starts_with($route, 'admin/projects') && ! request()->has('bayar') ? 'active' : '' }}"><i class="ti ti-list"></i> Proyek saya</a>
        <a href="{{ route('admin.projects.index', ['bayar' => 'extras']) }}" class="sidebar-link {{ request('bayar') === 'extras' ? 'active' : '' }}"><i class="ti ti-receipt"></i> Gaji Extras</a>
    </div>
</details>
<details class="sidebar-dropdown" {{ str_starts_with($route, 'admin/akun') ? 'open' : '' }}>
    <summary class="sidebar-dropdown-summary">
        <span><i class="ti ti-users" style="margin-right: 6px;"></i> Kelola Akun</span>
        <i class="ti ti-chevron-right chevron-icon"></i>
    </summary>
    <div class="sidebar-submenu">
        <a href="{{ route('admin.akun.extras') }}" class="sidebar-link {{ str_starts_with($route, 'admin/akun/extras') ? 'active' : '' }}">
            <i class="ti ti-user-star"></i> Extras
        </a>
        <a href="{{ route('admin.akun.client') }}" class="sidebar-link {{ str_starts_with($route, 'admin/akun/client') ? 'active' : '' }}">
            <i class="ti ti-building"></i> Client
        </a>
    </div>
</details>
<a href="{{ url('/admin/riwayat-kerja') }}" class="sidebar-link {{ str_starts_with($route, 'admin/riwayat-kerja') ? 'active' : '' }}">
    <i class="ti ti-history"></i> Riwayat Kerja
</a>

<div class="sidebar-group-label">Lapangan</div>
<a href="{{ url('/admin/absensi') }}?dev_role=admin" class="sidebar-link {{ str_starts_with($route, 'admin/absensi') || str_starts_with($route, 'admin/attendances') ? 'active' : '' }}">
    <i class="ti ti-clipboard-check"></i> Absensi Lapangan
</a>
