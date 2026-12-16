@php
    $route = request()->path();
@endphp

<div class="sidebar-group-label">Aplikasi</div>
<a href="{{ url('/admin/dashboard') }}?dev_role=korlap" class="sidebar-link {{ str_starts_with($route, 'admin/dashboard') ? 'active' : '' }}">
    <i class="ti ti-layout-dashboard"></i> Dashboard
</a>
<a href="{{ url('/admin/absensi') }}?dev_role=korlap" class="sidebar-link {{ str_starts_with($route, 'admin/absensi') ? 'active' : '' }}">
    <i class="ti ti-clipboard-check"></i> Absensi Lapangan
</a>
<a href="{{ url('/admin/riwayat-kerja') }}?dev_role=korlap" class="sidebar-link {{ str_starts_with($route, 'admin/riwayat-kerja') ? 'active' : '' }}">
    <i class="ti ti-history"></i> Honor &amp; Reimburse
</a>
