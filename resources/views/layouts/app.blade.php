<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="dark light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#0F6B73" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#131110" media="(prefers-color-scheme: dark)">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon-180.png') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon.svg') }}">
    <link rel="icon" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}" type="image/png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <script>document.documentElement.classList.add('no-anim'); try { document.documentElement.setAttribute('data-theme', localStorage.getItem('jbtb-theme-v2') || @json(auth()->user()?->theme_preference ?? 'light')); if (localStorage.getItem('jbtb-sidebar') === 'ringkas') document.documentElement.classList.add('sb-ringkas'); } catch (e) {}</script>
    @php $judulKonteks = (request()->attributes->get('dev_super_admin_actor') && session('dev_context_user_id') && auth()->id() !== request()->attributes->get('dev_super_admin_actor')->id) ? ' (konteks '.auth()->user()->name.')' : ''; @endphp
    <title>@yield('title', config('brand.name')){{ $judulKonteks }} | {{ config('brand.name') }}</title>
    <link rel="icon" href="{{ asset('images/brand/favicon.png') }}" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@@tabler/icons-webfont@3.48.0/dist/tabler-icons.min.css">
    @include('partials.theme-style')
    @include('partials.brand-tokens')
    @include('partials.list-group-style')
    <style>
        body { transition: background 0.2s ease, color 0.2s ease; }
        .no-anim, .no-anim * { transition: none !important; }
        a { color: inherit; text-decoration: none; }

        .app-shell { display: flex; min-height: 100vh; gap: 16px; }

        /* CT.3: Sidebar M3 Navigation Drawer */
        .sidebar {
            width: 240px;
            align-self: flex-start;
            position: sticky;
            top: 16px;
            height: calc(100vh - 32px);
            max-height: calc(100dvh - 32px);
            margin: 16px 0 16px 16px;
            flex-shrink: 0;
            background-color: var(--md-surface-container-low, var(--bg-sidebar));
            border: 1px solid var(--md-outline-variant, var(--border-color));
            border-radius: var(--md-shape-xl, 28px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.14);
            overflow-y: auto;
            padding: 16px 12px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            transition: width .2s ease, padding .2s ease;
        }
        .sidebar-brand {
            display: flex; align-items: center; gap: 10px;
            padding: 0 10px 18px;
        }
        .sidebar-brand .symbol-mark {
            width: 30px; height: 30px; flex-shrink: 0; display: block;
            -webkit-mask-image: url('{{ asset('images/brand/symbol.svg') }}');
            mask-image: url('{{ asset('images/brand/symbol.svg') }}');
            -webkit-mask-size: contain; mask-size: contain;
            -webkit-mask-repeat: no-repeat; mask-repeat: no-repeat;
            -webkit-mask-position: center; mask-position: center;
            background-color: currentColor;
        }
        .sidebar-brand span { font-weight: 600; font-size: 15px; white-space: nowrap; }
        .sb-ikon-mr { margin-right: 6px; }
        .sidebar-toggle { margin-left: auto; width: 44px; height: 44px; flex-shrink: 0; border: 0; border-radius: var(--md-shape-full, 10px); background: none; color: var(--text-secondary); font-size: 20px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; }
        .sidebar-toggle:hover { background: var(--bg-card-hover); color: var(--text-primary); }

        /* CT.3.1: Navigation Rail M3 (ketika .sb-ringkas aktif di desktop ≥ 861px) */
        @media (min-width: 861px) {
            .sb-ringkas .sidebar { width: 68px; padding: 16px 8px; align-items: center; }
            .sb-ringkas .sidebar-brand { flex-direction: column; gap: 8px; padding: 0 0 12px; }
            .sb-ringkas .sidebar-brand span, .sb-ringkas .sidebar-group-label, .sb-ringkas .sidebar .chevron-icon { display: none; }
            .sb-ringkas .sidebar-toggle { margin: 0; }
            .sb-ringkas .sidebar-toggle i { transform: scaleX(-1); }
            .sb-ringkas .sidebar-link, .sb-ringkas .sidebar-dropdown-summary {
                justify-content: center; align-items: center;
                gap: 0; padding: 0; width: 48px; height: 44px; min-height: 44px;
                font-size: 0; text-align: center;
                border-radius: var(--md-shape-full, 9999px);
                position: relative; margin: 2px auto;
            }
            .sb-ringkas .sidebar-link i, .sb-ringkas .sidebar-dropdown-summary i {
                font-size: 20px; margin: 0 !important;
                display: inline-flex; align-items: center; justify-content: center;
            }
            .sb-ringkas .sidebar-link.active {
                background: var(--md-secondary-container, var(--bg-nav-active));
                color: var(--md-on-secondary-container, var(--accent-strong));
                font-weight: 700;
            }
            .sb-ringkas .sidebar-link.active i {
                color: var(--md-on-secondary-container, var(--accent-strong));
            }
            .sb-ringkas .sidebar-link .sb-dot,
            .sb-ringkas .sidebar-dropdown-summary .sb-dot {
                position: absolute; top: 8px; right: 8px; margin: 0;
            }
            .sb-ringkas .sidebar-dropdown { position: relative; width: 100%; display: flex; justify-content: center; }
            .sb-ringkas .sidebar-dropdown:has(.active) > summary {
                background: var(--md-secondary-container, var(--bg-nav-active));
                color: var(--md-on-secondary-container, var(--accent-strong));
            }
            .sb-ringkas .sidebar-submenu {
                position: absolute; left: calc(100% + 10px); top: 0; z-index: 100;
                min-width: 200px; margin: 0; padding: 6px;
                background: var(--md-surface-container, var(--bg-card));
                border: 1px solid var(--md-outline-variant, var(--border-color));
                border-radius: var(--md-shape-md, var(--radius-lg));
                box-shadow: var(--md-elevation-3, 0 8px 24px rgba(0,0,0,0.18));
            }
            .sb-ringkas .sidebar-submenu::before { content: ''; position: absolute; right: 100%; top: 0; bottom: 0; width: 12px; }
            .sb-ringkas .sidebar-submenu .sidebar-link {
                width: 100%; height: auto; min-height: 40px; margin: 2px 0;
                padding: 8px 14px; justify-content: flex-start;
                font-size: 13.5px; border-radius: var(--md-shape-full, 9999px);
            }
            .sb-ringkas .sidebar-submenu .sidebar-link i { font-size: 17px; margin-right: 10px !important; }
        }
        .sidebar-group-label {
            font-size: var(--fs-xs); text-transform: uppercase; letter-spacing: 0.5px;
            color: var(--text-muted); padding: 14px 14px 4px;
        }
        /* Item M3 Navigation Drawer (pil indikator penuh) */
        .sidebar-link {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 16px; border-radius: var(--md-shape-full, 9999px);
            color: var(--md-on-surface-variant, var(--text-secondary)); font-size: 13.5px;
            min-height: 44px; text-decoration: none; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .sidebar-link i { font-size: 18px; }
        .sidebar-link:hover {
            background: color-mix(in srgb, var(--md-on-surface, #171D17) 8%, transparent);
            color: var(--md-on-surface, var(--text-primary));
        }
        .sidebar-link.active {
            background: var(--md-secondary-container, var(--bg-nav-active));
            color: var(--md-on-secondary-container, var(--accent-strong));
            font-weight: 600;
        }

        .sidebar-dropdown { margin-bottom: 2px; }
        .sidebar-dropdown-summary {
            display: flex; align-items: center; justify-content: space-between;
            padding: 10px 16px; border-radius: var(--md-shape-full, 9999px);
            color: var(--md-on-surface-variant, var(--text-secondary)); font-size: 13.5px; font-weight: 600;
            cursor: pointer; list-style: none; min-height: 44px;
            user-select: none;
        }
        .sidebar-dropdown-summary::-webkit-details-marker { display: none; }
        .sidebar-dropdown-summary:hover {
            background: color-mix(in srgb, var(--md-on-surface, #171D17) 8%, transparent);
            color: var(--md-on-surface, var(--text-primary));
        }
        .sidebar-dropdown[open] .sidebar-dropdown-summary { color: var(--accent-strong); }
        .sidebar-dropdown-summary .chevron-icon {
            font-size: 14px; transition: transform 0.2s ease;
        }
        .sidebar-dropdown[open] .sidebar-dropdown-summary .chevron-icon {
            transform: rotate(90deg);
        }
        .sidebar-submenu {
            display: flex; flex-direction: column; gap: 2px;
            padding-left: 16px; margin-top: 2px;
        }

        .main-area { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        .topbar {
            display: flex; justify-content: space-between; align-items: center;
            padding: 18px 28px; border-bottom: 1px solid var(--border-color);
        }
        .topbar-title { font-size: 16px; font-weight: 500; }
        .topbar-actions { display: flex; align-items: center; gap: 12px; }
        .theme-toggle-btn, .avatar-badge {
            width: 32px; height: 32px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            border: none; cursor: pointer;
        }
        .theme-toggle-btn { background: var(--bg-card-hover); color: var(--accent-strong); }
        .avatar-badge { background: var(--accent); color: var(--accent-on); font-size: var(--fs-xs); font-weight: 700; }
        .avatar-badge-img { object-fit: cover; padding: 0; }
        .navbar-user-menu { position: relative; list-style: none; }
        .navbar-user-menu > summary { list-style: none; cursor: pointer; }
        .navbar-user-menu > summary::-webkit-details-marker { display: none; }
        .navbar-user-menu-dropdown {
            display: none; position: absolute; right: 0; top: calc(100% + 8px); z-index: 200;
            background: var(--md-surface-container, var(--bg-card));
            border: none;
            border-radius: var(--md-shape-sm, 8px);
            min-width: 180px; padding: 6px;
            box-shadow: var(--md-elevation-3, 0 4px 16px rgba(0,0,0,0.18));
        }
        .navbar-user-menu[open] .navbar-user-menu-dropdown { display: block; }
        .navbar-user-menu-dropdown a,
        .navbar-user-menu-dropdown button {
            display: flex; align-items: center; gap: 8px; width: 100%;
            padding: 9px 12px; border-radius: 7px; font-size: 13.5px; font-weight: 500;
            color: var(--text-primary); text-decoration: none; background: none; border: none; cursor: pointer;
        }
        .navbar-user-menu-dropdown a:hover,
        .navbar-user-menu-dropdown button:hover { background: var(--bg-card-hover); }
        .navbar-user-menu-info {
            padding: 8px 12px 10px; margin-bottom: 4px; border-bottom: 1px solid var(--border-color);
            display: flex; flex-direction: column; gap: 2px;
        }
        .navbar-user-menu-info strong { font-size: 13.5px; color: var(--text-primary); }
        .navbar-user-menu-info span { font-size: 12px; color: var(--text-muted); display: flex; align-items: center; gap: 4px; }

        .content { padding: 24px 28px; flex: 1; }
        .content:has(> .card):not(:has(> .card ~ .card)) > .card {
            width: min(100%, 900px);
            margin-inline: auto;
        }
        .content > div:has(> .card):not(:has(> .card ~ .card)) {
            width: min(100%, 900px);
            margin-inline: auto;
        }
        .content > .row:has(> .col:only-child) { justify-content: center; }
        .content > .row:has(> .col:only-child) > .col { flex: 0 1 900px; max-width: 100%; }

        .card {
            background: var(--md-surface-container-low, var(--bg-card));
            border-radius: var(--md-shape-md, var(--radius-lg));
            padding: var(--space-4);
            border: 1px solid var(--md-outline-variant, var(--border-color));
            transition: box-shadow 0.15s ease;
        }
        .card:hover { box-shadow: var(--md-elevation-2); }
        .metric-card {
            background: var(--md-secondary-container, var(--bg-card));
            border-radius: var(--md-shape-md, var(--radius-lg));
            padding: var(--space-3);
            border: none;
        }
        .metric-label { font-size: var(--fs-xs); color: var(--text-secondary); }
        .metric-value { font-size: var(--fs-xl); font-weight: 600; color: var(--text-primary); margin-top: 4px; }

        .btn {
            min-height: 44px;
            padding: 0 24px;
            border-radius: var(--md-shape-full, 9999px);
            border: 1px solid var(--md-outline-variant, var(--border-color));
            background: var(--md-surface-container-low, var(--bg-card));
            color: var(--md-on-surface, var(--text-primary));
            font-size: var(--fs-base); font-weight: 500;
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            cursor: pointer;
        }
        .btn:hover { background: var(--md-surface-container, var(--bg-card-hover)); }
        .btn-brand, .btn-primary {
            background: var(--md-primary, var(--accent));
            border-color: var(--md-primary, var(--accent));
            color: var(--md-on-primary, var(--accent-on));
            border-radius: var(--md-shape-full, 9999px);
        }
        .btn-brand:hover, .btn-primary:hover {
            background: color-mix(in srgb, var(--md-primary, var(--accent)) 92%, var(--md-on-primary, var(--accent-on)));
            box-shadow: var(--md-elevation-2);
            color: var(--md-on-primary, var(--accent-on));
        }
        .btn-tonal {
            background: var(--md-secondary-container, var(--bg-card-hover));
            border-color: transparent;
            color: var(--md-on-secondary-container, var(--text-primary));
            border-radius: var(--md-shape-full, 9999px);
            min-height: 44px;
            padding: 0 24px;
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            cursor: pointer; font-size: var(--fs-base); font-weight: 500; border-width: 1px; border-style: solid;
        }
        .btn-tonal:hover { filter: brightness(0.96); }
        .btn-danger {
            background: var(--md-error, var(--danger-solid));
            border-color: var(--md-error, var(--danger-solid));
            color: var(--md-on-error, #fff);
            border-radius: var(--md-shape-full, 9999px);
        }
        .btn-danger:hover { background: var(--md-error, var(--danger-solid)); filter: brightness(1.1); color: var(--md-on-error, #fff); }
        .btn-danger-outline { color: var(--md-error, var(--danger)); border-color: var(--md-error, var(--danger)); background: transparent; border-radius: var(--md-shape-full, 9999px); }

        .tag-grup { font-size: var(--fs-xs); color: var(--text-secondary); font-weight: 600; margin: 10px 0 6px; }
        .tag-chips { display: flex; flex-wrap: wrap; gap: 8px; }
        .tag-chip { display: inline-flex; align-items: center; min-height: 44px; padding: 0 14px; margin: 0; border-radius: var(--radius-md); border: 1px solid var(--border-color); background: var(--bg-card-hover); color: var(--text-primary); font-size: var(--fs-sm); font-weight: 500; cursor: pointer; user-select: none; }
        .tag-chip:has(:checked) { background: var(--accent); border-color: var(--accent); color: var(--accent-on); }
        .tag-chip:has(:focus-visible) { outline: 2px solid var(--accent); outline-offset: 2px; }
        .tag-chip[aria-pressed="true"] { background: var(--accent); border-color: var(--accent); color: var(--accent-on); }
        .tag-input-box { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; padding: 6px; border: 1px solid var(--border-color); border-radius: var(--radius-md); background: var(--bg-card); }
        .tag-input-box:focus-within { border-color: var(--accent); }
        .tag-input-chip { display: inline-flex; align-items: center; gap: 2px; min-height: 36px; padding-left: 12px; border-radius: 999px; background: var(--accent); color: var(--accent-on); font-size: var(--fs-sm); font-weight: 500; }
        .tag-input-chip button { width: 36px; height: 36px; border: 0; background: none; color: inherit; cursor: pointer; border-radius: 999px; font-size: 14px; }
        .tag-input-field { flex: 1 1 140px; width: auto; min-width: 0; min-height: 36px; margin: 0; border: 0; background: transparent; padding: 0 6px; }
        .tag-input-field:focus-visible { outline: none; }
        .tag-input-wrap { position: relative; }
        .tag-input .field-hint { margin-top: 6px; }
        .tag-panel { position: absolute; z-index: 45; left: 0; right: 0; top: calc(100% + 4px); max-height: min(340px, 55vh); overflow-y: auto; padding: 4px 12px 12px; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-md); box-shadow: 0 10px 28px rgba(0,0,0,.18); }
        .tag-panel[hidden], .tag-panel [hidden] { display: none; }
        .tag-panel-kosong { margin: 10px 0 0; font-size: var(--fs-sm); color: var(--text-muted); }
        .kode-proyek { font-family: ui-monospace, Consolas, monospace; font-size: var(--fs-xs); font-weight: 500; color: var(--text-muted); white-space: nowrap; }

        /* Grid util ringan: pengganti Bootstrap row/col, dipakai form multi-kolom */
        .form-row { display: flex; gap: 14px; flex-wrap: wrap; }
        .form-row > div { flex: 1; min-width: 180px; }
        .form-check { display: flex; align-items: center; gap: 8px; }
        .form-check input { min-height: auto; width: auto; margin: 0; }
        .btn-sm { min-height: 32px; padding: 0 12px; font-size: var(--fs-sm); }
        .card-header-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .tautan-row { display: flex; gap: 8px; margin-bottom: 8px; align-items: center; }
        .btn-icon-danger {
            background: transparent; border: 1px solid var(--border-color); color: var(--danger);
            border-radius: 8px; width: 36px; height: 36px; cursor: pointer; font-size: 16px;
        }
        .card-title {
            font-size: 14px; font-weight: 500; margin-bottom: 12px;
            color: var(--text-primary); text-decoration: none;
        }

        /* CP.3: persen kelengkapan profil Extras, dipakai kepala halaman profil & dashboard. */
        .profil-persen-bar { width: 100%; height: 8px; margin: 0; accent-color: var(--accent-strong); }

        /* Step-bar horizontal: progress pendaftaran Extras (dashboard Extras).
           Bisa discroll ke samping di layar kecil, bukan wrap/vertical. */
        .step-bar-wrap { overflow-x: auto; padding-bottom: 4px; -webkit-overflow-scrolling: touch; }
        .step-bar { display: flex; align-items: flex-start; min-width: max-content; }
        .step-bar-item { display: flex; flex-direction: column; align-items: center; width: 84px; flex-shrink: 0; }
        .step-bar-circle {
            width: 26px; height: 26px; border-radius: 50%; display: flex; align-items: center;
            justify-content: center; font-size: 12px; font-weight: 700; flex-shrink: 0;
            border: 2px solid var(--border-color); background: var(--bg-card); color: var(--text-muted);
        }
        .step-bar-line {
            flex: 1; height: 2px; background: var(--border-color); margin-top: 13px;
            min-width: 20px;
        }
        .step-bar-label {
            font-size: var(--fs-xs); color: var(--text-muted); text-align: center; margin-top: 6px;
            line-height: 1.25; padding: 0 2px; max-width: 100%; overflow-wrap: anywhere;
        }
        .step-bar-item.is-done .step-bar-circle {
            background: var(--md-primary, var(--accent));
            border-color: var(--md-primary, var(--accent));
            color: var(--md-on-primary, var(--accent-on));
        }
        .step-bar-item.is-done .step-bar-label { color: var(--text-secondary); }
        .step-bar-item.is-done + .step-bar-line { background: var(--md-primary, var(--accent)); }
        .step-bar-item.is-active .step-bar-circle {
            border-color: var(--md-primary, var(--accent));
            color: var(--md-primary, var(--accent-strong));
            background: var(--md-primary-container, var(--bg-card));
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--md-primary, #0F6B73) 15%, transparent);
        }
        .step-bar-item.is-active .step-bar-label { color: var(--text-primary); font-weight: 600; }

        .step-bar-stopped {
            display: flex; align-items: center; gap: 10px; padding: 10px 12px;
            border-radius: 8px; background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.25);
        }
        .step-bar-stopped i { color: var(--danger); font-size: 18px; flex-shrink: 0; }
        .step-bar-stopped-title { font-size: 13px; font-weight: 600; color: var(--danger); }
        .step-bar-stopped-reason { font-size: 12.5px; color: var(--text-secondary); margin-top: 2px; }

        /* BP: step-bar sebagai tab tahapan kandidat (dashboard Admin & Monitoring). */
        .tahap-bar { padding: 2px 2px 0; }
        .step-bar .tahap-tab { background: none; border: none; font: inherit; color: inherit; cursor: pointer; padding: 4px 0 6px; border-radius: 8px; width: 96px; }
        .tahap-tab:hover .step-bar-circle { border-color: var(--accent); }
        .tahap-tab:focus-visible { outline: 2px solid var(--accent-strong); outline-offset: 2px; }
        .tahap-tab.is-active { background: var(--bg-nav-active); }
        .tahap-tab .step-bar-circle { width: 32px; height: 32px; font-size: 13px; }
        .tahap-bar .step-bar-line { margin-top: 20px; }
        .tahap-perlu { display: inline-block; max-width: 100%; margin-top: 4px; padding: 1px 7px; border-radius: 999px; background: var(--danger-solid); color: #fff; font-size: var(--fs-xs); font-weight: 700; text-align: center; overflow-wrap: break-word; box-sizing: border-box; }
        .tahap-panel { margin-top: 12px; }
        .tahap-row { display: grid; grid-template-columns: 36px minmax(0, 1fr) auto; gap: 10px; align-items: center; padding: 10px 0; border-bottom: 1px solid var(--border-color); font-size: 13.5px; }
        .tahap-foto { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; display: flex; align-items: center; justify-content: center; background: var(--bg-nav-active); color: var(--text-secondary); font-size: 12px; font-weight: 700; }
        .tahap-isi { min-width: 0; display: flex; flex-direction: column; gap: 1px; }
        .tahap-isi strong, .tahap-isi .dash-sub { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .tahap-aksi { color: var(--text-muted); font-size: 13px; }
        .tahap-row.is-perlu .tahap-aksi { color: var(--text-primary); font-weight: 600; }
        .tahap-row.is-perlu .tahap-aksi::before { content: ''; display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: var(--danger); margin-right: 6px; vertical-align: 1px; }
        .tahap-kanan { display: flex; align-items: center; gap: 10px; white-space: nowrap; }
        .tahap-kosong { margin: 6px 0; padding: 14px 0; text-align: center; }
        .tahap-semua { display: inline-block; margin-top: 10px; font-size: 12.5px; color: var(--accent-strong); font-weight: 600; text-decoration: none; }
        button.tahap-semua { background: none; border: none; padding: 0; font-family: inherit; cursor: pointer; }
        @media (max-width: 600px) {
            .tahap-row { grid-template-columns: 36px minmax(0, 1fr); border: 1px solid var(--border-color); border-radius: 10px; padding: 10px 12px; margin-bottom: 8px; }
            .tahap-kanan { grid-column: 1 / -1; justify-content: space-between; }
        }

        @media (max-width: 480px) {
            .step-bar-item { width: 68px; }
            .step-bar-circle { width: 22px; height: 22px; font-size: var(--fs-xs); }
            .step-bar-line { margin-top: 11px; min-width: 14px; }
            .step-bar-label { font-size: var(--fs-xs); }
            /* CU.3: step-bar pendaftaran Extras - semua langkah muat, tanpa scroll horizontal. */
            .ap-progress { overflow-x: visible; }
            .ap-progress-bar { min-width: 0; }
            .ap-progress-bar .step-bar-item { width: auto; flex: 1 1 0; min-width: 0; }
            .ap-progress-bar .step-bar-line { flex: 0 1 8px; min-width: 6px; }
        }

        /* Card grid untuk daftar Proyek Casting & Pendaftar, desktop/iPad-first
           (Admin pakai perangkat itu), tapi tetap collapse rapi ke 1 kolom di
           mobile karena Client kadang buka dari HP juga. */
        .entity-card-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 14px; align-items: start;
        }
        .entity-card {
            border: 1px solid var(--border-color); border-radius: 12px;
            background: var(--bg-card); padding: 16px;
        }
        .entity-card-title { font-size: 15px; font-weight: 600; margin-bottom: 2px; }
        .entity-card-sub { font-size: 12.5px; color: var(--text-secondary); margin-bottom: 12px; }
        .entity-card-row {
            display: flex; justify-content: space-between; gap: 10px;
            font-size: 13px; padding: 5px 0; border-bottom: 1px solid var(--border-color);
        }
        .entity-card-row:last-of-type { border-bottom: none; }
        .entity-card-row-label { color: var(--text-secondary); }
        .entity-card-row-value { font-weight: 500; text-align: right; }
        .entity-card-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 12px; }

        /* Daftar proyek: baris tabel seragam, seluruh baris bisa diklik lewat .tp-link::after, ikon aksi di atasnya */
        .table-container.tp-wrap { overflow: visible; }
        .tabel-proyek { table-layout: fixed; width: 100%; }
        .tabel-proyek tbody tr { position: relative; cursor: pointer; }
        .tabel-proyek tbody tr:hover { background: var(--bg-card-hover); }
        .tabel-proyek td { vertical-align: middle; padding: 12px 8px; height: 80px; }
        .tabel-proyek th.tp-c-client { width: 18%; }
        .tabel-proyek th.tp-c-shoot { width: 16%; }
        .tabel-proyek th.tp-c-daftar { width: 170px; }
        .tabel-proyek th.tp-aksi { width: 190px; }
        .tp-link { color: inherit; text-decoration: none; font-weight: 600; font-size: var(--fs-base); }
        .tp-link::after { content: ''; position: absolute; inset: 0; }
        .tp-kode { display: flex; align-items: center; gap: 6px; margin-top: 2px; }
        .tp-nama { font-weight: 600; }
        .tp-sub { font-size: var(--fs-xs); color: var(--text-secondary); margin-top: 2px; }
        .tp-kosong { font-size: var(--fs-sm); color: var(--text-muted); font-style: italic; }
        .tp-bar { height: 4px; width: 90px; max-width: 100%; border-radius: 2px; background: var(--bg-card-hover); margin-top: 6px; }
        .tp-bar > i { display: block; height: 100%; background: var(--accent); }
        .tp-badges { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px; }
        .tp-perlu { text-decoration: none; position: relative; z-index: 2; }
        .tp-pudar, .tp-pudar .tp-nama, .tp-pudar .tp-sub { color: var(--text-muted); }
        .tp-pudar .tp-bar > i { background: var(--text-muted); }
        .tp-aksi-isi { display: flex; align-items: center; gap: 6px; }
        .btn-ikon { position: relative; z-index: 2; flex: none; width: 40px; min-height: 40px; height: 40px; padding: 0; overflow: hidden; font-size: 18px; border-radius: var(--md-shape-full, 9999px); }
        .btn-ikon:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
        @media (max-width: 719px) {
            .tabel-proyek thead { display: none; }
            .tabel-proyek, .tabel-proyek tbody { display: block; }
            .tabel-proyek tbody tr { display: flex; flex-wrap: wrap; align-items: baseline; gap: 4px 0; padding: 12px 14px; border-bottom: 1px solid var(--border-color); }
            .tabel-proyek td { display: block; padding: 0; border: 0; height: auto; }
            .tp-c-proyek, .tp-c-client, .tp-aksi { flex: 0 0 100%; }
            .tp-aksi { margin-top: 6px; }
            .tp-c-daftar::before { content: '·'; margin: 0 8px; color: var(--text-muted); }
            .tp-c-shoot > div, .tp-c-daftar > div { display: inline; }
            .tp-c-shoot .tp-sub { margin-left: 6px; }
            .tp-bar { display: none; }
            .tp-badges { display: inline-flex; margin: 0 0 0 8px; vertical-align: middle; }
        }

        /* BA.4: kartu Extras (partials/extras-card) + modal detail, ikut prototype 07 */
        .xgrid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 14px; margin-bottom: var(--space-4); }
        .xcard { position: relative; display: flex; flex-direction: column; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-lg); overflow: hidden; scroll-margin-top: 80px; transition: box-shadow .15s ease; }
        .xcard:hover { box-shadow: 0 6px 20px rgba(0,0,0,0.08); }
        .xcard.is-highlight { border: 2px solid var(--accent); }
        .xcard-ph { position: relative; aspect-ratio: 3/4; overflow: hidden; background: linear-gradient(160deg, hsl(var(--h) 24% 72%), hsl(var(--h) 20% 40%)); }
        .xcard-ph-btn { display: block; position: absolute; inset: 0; width: 100%; height: auto; padding: 0; margin: 0; border: 0; background: none; cursor: pointer; color: inherit; }
        .xcard-ph-btn:focus-visible { outline: 3px solid var(--accent); outline-offset: -3px; }
        .xcard-ph img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .xcard-ph:not(.lookbook-media-2-3) img { object-position: center 20%; }
        .xcard-inisial { display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; font-size: 48px; font-weight: 700; letter-spacing: 1px; color: rgba(255,255,255,0.92); text-shadow: 0 1px 8px rgba(0,0,0,0.18); }
        .xcard .xcard-st { position: absolute; top: 10px; left: 10px; background: var(--bg-card); font-weight: 600; box-shadow: 0 1px 4px rgba(0,0,0,0.15); pointer-events: none; }
        .xcard-ck { position: absolute; top: 2px; right: 2px; width: 44px; height: 44px; margin: 0; display: flex; align-items: center; justify-content: center; cursor: pointer; }
        .xcard-ck input[type="checkbox"] { width: 22px; height: 22px; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,0.35); }
        .xcard-fav { position: absolute; left: 8px; bottom: 8px; margin: 0; }
        .xcard-fav button { width: 40px; height: 40px; border-radius: 50%; border: 0; background: rgba(0,0,0,0.45); color: #fff; font-size: 20px; display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; }
        .xcard-fav button.is-on { background: var(--bg-card); font-size: 18px; box-shadow: 0 1px 4px rgba(0,0,0,0.25); }
        .xcard-fav button:focus-visible { outline: 3px solid var(--accent); outline-offset: 2px; }
        .xcard-ring { position: absolute; right: 10px; bottom: -24px; width: 56px; height: 56px; border-radius: 50%; background: conic-gradient(var(--accent) var(--p), var(--bg-nav-active) 0); display: flex; align-items: center; justify-content: center; box-shadow: 0 0 0 3px var(--bg-card), 0 3px 10px rgba(0,0,0,0.18); pointer-events: none; }
        .xcard-ring span { width: 44px; height: 44px; border-radius: 50%; background: var(--bg-card); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: var(--fs-sm); color: var(--accent-strong); }
        .xcard-body { padding: 14px 14px 12px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
        .xcard-name { font-size: var(--fs-md); font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .xcard-sub { font-size: var(--fs-xs); color: var(--text-muted); margin-top: -4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .xcard.has-ring .xcard-name, .xcard.has-ring .xcard-sub { padding-right: 58px; }
        .xcard-line { display: flex; gap: 8px; align-items: flex-start; font-size: var(--fs-sm); color: var(--text-secondary); line-height: 1.35; }
        .xcard-line i { font-size: 16px; color: var(--text-muted); flex-shrink: 0; }
        .xcard-line.is-warn, .xcard-line.is-warn i { color: var(--warning); }
        .xcard-tags { display: flex; flex-wrap: wrap; gap: 4px; }
        .xtag { font-size: var(--fs-xs); padding: 3px 7px; border-radius: var(--radius-sm); background: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-secondary); line-height: 1.3; }
        .xtag.is-hit { color: var(--accent-strong); border-color: rgba(34,197,94,0.45); background: rgba(34,197,94,0.08); }
        .xtag-grup { font-size: var(--fs-xs); color: var(--text-muted); font-weight: 600; margin: 8px 0 4px; }
        .xcard-btns { display: flex; gap: 8px; margin-top: auto; padding-top: 8px; }
        .xcard-btns > *, .xcard-btns form .btn { flex: 1; min-width: 0; width: 100%; }
        .xcard-btns-2 { margin-top: 0; flex-direction: column; }
        .xcard-btns-2 .btn { min-height: 40px; }
        .xcard-btns .btn { padding: 0 8px; font-weight: 600; font-size: var(--fs-sm); line-height: 1.2; text-align: center; }
        .btn-outline-brand { border-color: var(--accent); color: var(--accent-strong); }
        .xfilter { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; margin-bottom: var(--space-3); }
        .xfilter-label { font-size: var(--fs-xs); color: var(--text-muted); font-weight: 600; margin-right: 2px; }
        .xfilter-note { margin: calc(-1 * var(--space-2)) 0 var(--space-3); font-size: var(--fs-xs); color: var(--text-muted); }
        .xtoolbar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: 10px 12px; margin-bottom: var(--space-3); }
        .xtoolbar input, .xtoolbar select { width: auto; min-height: 40px; margin: 0; padding: 6px 10px; font-size: var(--fs-sm); }
        .xtoolbar .xtoolbar-cari { flex: 1 1 220px; font-size: var(--fs-md); }
        .xtoolbar label { margin: 0; font-size: var(--fs-xs); color: var(--text-muted); }
        .xtoolbar-more > summary { list-style: none; }
        .xtoolbar-more > summary::-webkit-details-marker { display: none; }
        .xtoolbar-more[open] { flex-basis: 100%; }
        .xtoolbar-more-isi { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-top: 8px; }
        .xtoolbar:has(> .fpanel) .xtoolbar-cari { flex: 1 1 120px; min-width: 0; }
        .cari-chips { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; flex: 1 1 220px; min-width: 0; padding: 4px 10px; border: 1px solid var(--border-color); border-radius: var(--radius-lg); background: var(--bg-card); min-height: 40px; max-height: 112px; overflow-y: auto; cursor: text; }
        .cari-chips:focus-within { border-color: var(--accent); }
        .cari-chips-ikon { color: var(--text-muted); flex-shrink: 0; }
        .cari-chips-list { display: contents; }
        .cari-chips input { flex: 1 1 120px; min-width: 120px; width: auto; border: 0; background: transparent; padding: 2px 0; margin: 0; min-height: 30px; }
        .cari-chips input:focus { border-width: 0; box-shadow: none; }
        .cari-chips input:focus-visible { outline: none; }
        .cari-chips-clear:empty { display: none; }
        .cari-chips-clear .fchips-hapus { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; margin: 0; border-radius: 50%; background: var(--bg-card-hover); color: var(--text-muted); flex-shrink: 0; }
        .cari-chips-clear .fchips-hapus:hover { background: var(--bg-nav-active); }
        .xtoolbar:has(> .fpanel) .cari-chips { flex: 1 1 120px; min-width: 0; }
        .fpanel { position: relative; flex-shrink: 0; }
        .fpanel > summary { list-style: none; gap: 6px; }
        .fpanel > summary::-webkit-details-marker { display: none; }
        .fpanel[open] > summary { border-color: var(--accent); color: var(--accent-strong); background: color-mix(in srgb, var(--accent) 12%, var(--bg-card)); font-weight: 700; }
        .fpanel-n { min-width: 20px; height: 20px; padding: 0 6px; border-radius: 10px; background: var(--accent); color: var(--accent-on); font-size: var(--fs-xs); font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
        .fpanel[open]::before {
            content: '';
            position: fixed;
            inset: 0;
            z-index: 99;
            background: rgba(0,0,0,0.45);
            backdrop-filter: blur(2px);
        }
        .fpanel-isi {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 100;
            width: 460px;
            max-width: calc(100vw - 32px);
            max-height: min(85vh, 620px);
            display: flex;
            flex-direction: column;
            background: var(--md-surface-container-low, var(--bg-card));
            border: 1px solid var(--md-outline-variant, var(--border-color));
            border-radius: var(--md-shape-large, 16px);
            box-shadow: 0 16px 40px rgba(0,0,0,0.28);
        }
        .fpanel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 18px;
            border-bottom: 1px solid var(--border-color);
        }
        .fpanel-head-title {
            font-size: var(--fs-base);
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .fpanel-body { overflow-y: auto; padding: 16px 18px; display: flex; flex-direction: column; gap: 14px; }
        .fpanel-foot { display: flex; justify-content: space-between; gap: 8px; padding: 12px 18px; border-top: 1px solid var(--border-color); background: var(--bg-card); border-radius: 0 0 16px 16px; }
        .fpanel .fpanel-label { display: block; font-size: var(--fs-xs); font-weight: 600; color: var(--text-muted); margin: 0 0 6px; text-transform: uppercase; letter-spacing: .03em; }
        .fpanel-chips { display: flex; flex-wrap: wrap; gap: 6px; }
        .fpanel-chips.is-baris { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; margin: 0 -14px; padding: 0 14px; }
        .fpanel-chips.is-baris { gap: 4px; }
        .fpanel-chips.is-baris > .tag-chip { flex-shrink: 0; padding: 0 7px; font-size: var(--fs-xs); }
        .fpanel-sub { border-top: 1px solid var(--border-color); padding-top: 12px; display: flex; flex-direction: column; gap: 8px; }
        .fpanel-sub > .fpanel-judul { font-size: var(--fs-sm); font-weight: 600; color: var(--text-primary); }
        .fpanel .tag-chip { min-height: 32px; padding: 0 10px; font-size: var(--fs-sm); color: var(--text-primary); }
        .fpanel .tag-chip:has(:checked) { color: var(--accent-on); }
        .fpanel input:not([type=radio], [type=checkbox]), .fpanel select { width: 100%; }
        .fpanel-dua { display: flex; gap: 8px; align-items: center; }
        .fpanel-dua > input { flex: 1 1 0; min-width: 0; }
        .fpanel-acc { border-top: 1px solid var(--border-color); padding-top: 6px; }
        .fpanel-acc > summary { cursor: pointer; font-size: var(--fs-sm); font-weight: 500; color: var(--text-primary); padding: 4px 0; }
        .fpanel-acc > .fpanel-grup { margin: 4px 0 6px; }
        .fpanel .xfilter-note { margin: 4px 0 0; }
        .fpanel .fswitch { display: flex; align-items: center; justify-content: space-between; gap: 10px; cursor: pointer; font-size: var(--fs-sm); color: var(--text-primary); }
        .fswitch input[type=checkbox] { appearance: none; -webkit-appearance: none; width: 40px; height: 24px; min-height: 0; padding: 0; margin: 0; border-radius: var(--md-shape-full, 12px); background: var(--md-outline, color-mix(in srgb, var(--text-muted) 40%, transparent)); position: relative; cursor: pointer; flex-shrink: 0; border: 0; transition: background .15s; }
        .fswitch input[type=checkbox]::after { content: ''; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 50%; background: var(--md-surface, #fff); box-shadow: 0 1px 3px rgba(0,0,0,.3); transition: transform .15s; }
        .fswitch input[type=checkbox]:checked { background: var(--md-primary, var(--accent)); }
        .fswitch input[type=checkbox]:checked::after { background: var(--md-on-primary, var(--accent-on)); transform: translateX(16px); }
        .fswitch input:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
        .fchips { flex-basis: 100%; display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
        .fchips:not(:has(a)) { display: none; }
        .fchip { display: inline-flex; align-items: center; gap: 4px; min-height: 30px; padding: 0 10px; border-radius: 15px; background: rgba(34,197,94,0.1); border: 1px solid rgba(34,197,94,0.4); color: var(--accent-strong); font-size: var(--fs-xs); font-weight: 500; text-decoration: none; }
        .fchip:hover { background: rgba(34,197,94,0.18); }
        .fchips-hapus { font-size: var(--fs-xs); color: var(--text-muted); margin-left: 4px; }
        @media (max-width: 560px) {
            .xtoolbar:has(> .fpanel) .per-halaman { font-size: 0; }
            .xtoolbar:has(> .fpanel) .per-halaman select { font-size: var(--fs-sm); }
            .fpanel-isi { position: fixed; left: 0; right: 0; bottom: 0; top: auto; transform: none; width: 100%; max-width: 100%; max-height: 85vh; border-radius: 16px 16px 0 0; }
            .fpanel-foot { padding-bottom: calc(12px + env(safe-area-inset-bottom)); }
            .fpanel-foot .btn { min-height: 44px; flex: 1; }
        }
        @media (max-width: 480px) {
            .xgrid { grid-template-columns: 1fr; }
            .xcard-ph { aspect-ratio: 4/5; }
            /* chip tag & urutkan jadi 1 baris geser di HP, bukan numpuk 3 baris */
            .xfilter { flex-wrap: nowrap; overflow-x: auto; padding-bottom: 4px; -webkit-overflow-scrolling: touch; }
            .xfilter > * { flex-shrink: 0; }
        }

        .xmodal { border: 0; padding: 0; border-radius: var(--md-shape-xl, 16px); width: min(560px, 94vw); max-height: 92vh; background: var(--md-surface-container-high, var(--bg-card)); color: var(--md-on-surface, var(--text-primary)); box-shadow: var(--md-elevation-3, 0 20px 60px rgba(0,0,0,0.3)); }
        .xmodal::backdrop { background: rgba(0,0,0,0.55); }
        .xmodal-ph { position: relative; height: 280px; background: linear-gradient(160deg, hsl(var(--h, 140) 24% 72%), hsl(var(--h, 140) 20% 40%)); }
        .xmodal-ph img { width: 100%; height: 100%; object-fit: cover; object-position: top; display: block; }
        .xmodal-ph .xcard-inisial { font-size: 64px; }
        .xmodal-x { position: absolute; top: 10px; right: 10px; width: 44px; height: 44px; border-radius: 50%; border: 0; background: rgba(255,255,255,0.92); color: #0c1a10; font-size: 20px; cursor: pointer; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 6px rgba(0,0,0,0.2); }
        .xmodal-body { padding: 18px; }
        .xmodal-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
        .xmodal-name { font-size: var(--fs-xl); font-weight: 700; word-break: break-word; }
        .xmodal-sub { font-size: var(--fs-sm); color: var(--text-secondary); margin-top: 2px; }
        .xmodal-badges { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
        .xsec { font-size: var(--fs-xs); font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--text-muted); margin: 18px 0 8px; }
        .xkv { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .xkv > div { background: var(--bg-page); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 8px 10px; min-width: 0; }
        .xkv-l { display: block; font-size: var(--fs-xs); color: var(--text-muted); margin-bottom: 2px; }
        .xkv b { font-size: var(--fs-base); font-weight: 600; word-break: break-word; }
        .xkv .full { grid-column: 1 / -1; }
        .xrow { display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 8px 0; border-top: 1px solid var(--border-color); font-size: var(--fs-sm); }
        .xsec + .xrow { border-top: 0; }
        .xrow i { font-size: 17px; vertical-align: -3px; }
        .xrow-ok { color: var(--accent-strong); }
        .xrow-no, .xrow-muted { color: var(--text-muted); }
        .xaksi { display: flex; flex-wrap: wrap; gap: 8px; }
        .xaksi > form { margin: 0; }
        .xmodal-foot { position: sticky; bottom: 0; background: var(--md-surface-container-high, var(--bg-card)); border-top: 1px solid var(--md-outline-variant, var(--border-color)); padding: 12px 18px; display: flex; gap: 8px; flex-wrap: wrap; }
        .xmodal-foot > * { flex: 1; }

        /* Dialog M3 — outlined + bottom-sheet di mobile */
        dialog, .dash-dialog {
            border-radius: var(--md-shape-xl, 28px);
            border: 0;
            background: var(--md-surface-container-high, var(--bg-card));
            color: var(--md-on-surface, var(--text-primary));
            box-shadow: var(--md-elevation-3);
            padding: 24px;
            max-width: min(560px, 94vw);
        }
        dialog::backdrop, .xmodal::backdrop { background: rgba(0,0,0,0.55); }
        /* Dash-dialog tetap style sendiri (lebih compact) */
        .dash-dialog { border: 1px solid var(--md-outline-variant, var(--border-color)); border-radius: 10px; padding: 0; max-width: 380px; width: 90%; }
        .dash-dialog-lg { max-width: 420px; width: 92%; }
        /* Bottom sheet di ≤860px untuk dialog generik (bukan dash-dialog) */
        @media (max-width: 860px) {
            dialog[open]:not(.dash-dialog):not(.dash-dialog-lg) {
                position: fixed;
                bottom: 0; left: 0; right: 0; top: auto;
                width: 100%; max-width: none; margin: 0;
                border-radius: var(--md-shape-xl, 28px) var(--md-shape-xl, 28px) 0 0;
                max-height: 90vh; overflow-y: auto;
                padding-bottom: calc(24px + env(safe-area-inset-bottom));
            }
            dialog[open]:not(.dash-dialog):not(.dash-dialog-lg)::before {
                content: '';
                display: block; width: 32px; height: 4px;
                background: var(--md-outline-variant, var(--border-color));
                border-radius: 2px; margin: 0 auto 16px;
            }
        }

        /* Modal Ringkasan Proyek bergaya M3 Filter Panel */
        dialog.modal-proyek-dialog {
            border: 1px solid var(--md-outline-variant, var(--border-color));
            border-radius: var(--md-shape-large, 16px);
            background: var(--md-surface-container-low, var(--bg-card));
            color: var(--text-primary);
            box-shadow: 0 16px 40px rgba(0,0,0,0.35);
            padding: 0;
            width: 480px;
            max-width: calc(100vw - 32px);
            max-height: min(85vh, 620px);
            overflow: hidden;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            margin: 0;
        }
        dialog.modal-proyek-dialog::backdrop {
            background: rgba(0, 0, 0, 0.45);
            backdrop-filter: blur(2px);
        }
        .mp-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 14px 18px;
            border-bottom: 1px solid var(--border-color);
            background: var(--bg-card);
        }
        .mp-body {
            overflow-y: auto;
            padding: 16px 18px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .mp-foot {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 8px;
            padding: 12px 18px;
            border-top: 1px solid var(--border-color);
            background: var(--bg-card);
            border-radius: 0 0 16px 16px;
        }
        .mp-label {
            display: block;
            font-size: var(--fs-xs);
            font-weight: 600;
            color: var(--text-muted);
            margin: 0 0 6px;
            text-transform: uppercase;
            letter-spacing: .03em;
        }
        .mp-card-box {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 10px 14px;
        }

        /* Grid dashboard 2 kolom (Super Admin, dll), collapse ke 1 kolom di
           mobile supaya chart tidak diperas jadi sempit & tinggi tidak proporsional. */
        .dashboard-grid-2col { display: grid; gap: 16px; margin-bottom: 16px; align-items: start; }
        .dashboard-grid-2col.is-wide-narrow { grid-template-columns: 1.4fr 1fr; }
        .dashboard-grid-2col.is-even { grid-template-columns: 1fr 1fr; }

        /* Wrapper canvas Chart.js: tinggi dikontrol lewat CSS (bukan attribute
           height di <canvas>), dipasangkan dengan maintainAspectRatio:false di
           JS supaya chart selalu proporsional dengan lebar container-nya. */
        .chart-box { position: relative; height: 240px; width: 100%; }

        /* Dashboard semua role: kartu sejajar (Jadwal, Perlu tindakan, ringkasan), acuan dashboard SA */
        .dash-tiga { display: grid; gap: 16px; margin-bottom: 16px; align-items: stretch; }
        .dash-tiga > .card { margin: 0; min-width: 0; }
        @media (min-width: 861px) { .dash-tiga { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (min-width: 1180px) { .dash-tiga { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 860px) { .dash-tiga > .dash-perlu { order: -1; } }
        .dash-kolom { max-width: 760px; margin: 0 auto; display: flex; flex-direction: column; gap: 16px; }
        .dash-kolom > .card, .dash-kolom > section > .card:last-child { margin: 0; }
        .dash-perlu { border: 2px solid var(--accent-strong); max-height: 720px; overflow-y: auto; }
        .dash-perlu > .card-title { color: var(--accent-strong); }
        .dash-perlu.is-aman { border-width: 1px; border-color: var(--accent); display: flex; flex-direction: column; }
        .dash-aman { display: flex; align-items: center; gap: 8px; padding: 10px 14px; border: 1px solid var(--accent); border-radius: var(--radius-lg, 12px); background: var(--bg-nav-active); color: var(--accent-strong); font-weight: 600; font-size: var(--fs-sm, 13px); }
        .dash-aman[hidden] { display: none; }
        .dash-perlu.is-aman .dash-aman { flex: 1; flex-direction: column; justify-content: center; text-align: center; min-height: 140px; border: none; background: transparent; }
        .dash-perlu.is-aman .dash-aman i { font-size: 40px; }
        .dash-row { display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; padding: 10px 0; border-bottom: 1px solid var(--border-color); font-size: 13.5px; }
        .dash-row:last-child { border-bottom: none; }
        a.dash-row { text-decoration: none; color: inherit; }
        a.dash-row:hover { color: var(--accent); }
        .dash-sub { font-size: 12px; color: var(--text-muted); }
        .dash-pill { display: inline-flex; align-items: center; gap: 6px; min-height: 36px; padding: 0 12px; border: 1px solid var(--border-color); border-radius: 999px; font-size: var(--fs-sm, 13px); color: var(--text-secondary); text-decoration: none; background: var(--bg-card); }
        .dash-pill strong { font-size: var(--fs-md, 16px); color: var(--text-primary); }
        a.dash-pill:hover { border-color: var(--accent); }
        .dash-pills { display: flex; flex-wrap: wrap; gap: 6px; }
        /* CR.4: dialog kartu dashboard SA (butuh-keputusan, diingatkan, tetapkan-pic) - ganti style inline */
        /* .dash-dialog defined above with M3 dialog block */
        .dash-dialog-isi { padding: 18px; }
        .dash-dialog-judul { font-size: 14px; font-weight: 600; margin-bottom: 8px; }
        .dash-dialog-sub { margin-bottom: 14px; }
        .dash-dialog-bagian { margin-bottom: 14px; padding-bottom: 14px; border-bottom: 1px solid var(--border-color); }
        .dash-dialog-field { margin-bottom: 10px; }
        .dash-dialog-hint { color: var(--text-muted); font-weight: 400; }
        .dash-dialog-btn { display: flex; gap: 8px; justify-content: flex-end; }
        .dash-dialog-tutup { margin-top: 12px; }
        .btn-tautan {
            background: none; border: none; padding: 2px 4px;
            color: var(--md-primary, var(--accent)); font-size: var(--fs-xs);
            font-family: inherit; font-weight: 500; cursor: pointer;
            text-decoration: underline; text-underline-offset: 2px;
            border-radius: var(--md-shape-xs, 4px);
        }
        .btn-tautan:hover { color: var(--md-on-surface, var(--text-primary)); background: var(--bg-card-hover); }
        .staf-baru-mini { margin-top: 4px; margin-bottom: 8px; }
        .staf-mini-form {
            background: var(--md-surface-container, var(--bg-page));
            border: 1px solid var(--md-outline-variant, var(--border-color));
            border-radius: var(--md-shape-sm, 8px);
            padding: 10px; margin-top: 6px;
        }
        .pa-admin { padding: 10px 0; border-top: 1px solid var(--border-color); }
        .pa-admin-nama { font-weight: 600; margin-bottom: 6px; }
        /* CR.4: detail pengajuan Client (_pengajuan.blade.php) - ganti style inline */
        .pu-catatan { margin-top: 4px; }
        .pu-detail { margin-top: 6px; font-size: 13px; }
        .pu-detail summary { cursor: pointer; color: var(--accent); }
        .pu-detail-blok { margin-top: 6px; }
        .pu-detail-blok.pu-pre { white-space: pre-line; }
        .pu-detail-list { margin: 4px 0 0 18px; }
        .pu-aksi { display: flex; gap: 12px; flex-shrink: 0; flex-wrap: wrap; }
        .dash-metrik { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
        .dash-metrik > .dash-stat-card { min-width: 0; }
        a.metric-card { display: block; text-decoration: none; color: inherit; border: 1px solid var(--border-color); }
        a.metric-card:hover { border-color: var(--accent); }
        .pu-tab { width: 100%; text-align: left; font: inherit; color: inherit; cursor: pointer; border: 1px solid var(--border-color); min-height: 44px; background: var(--card-bg); border-radius: var(--md-shape-medium); transition: border-color var(--md-motion-duration-short2) var(--md-motion-easing-standard), background var(--md-motion-duration-short2) var(--md-motion-easing-standard); }
        .pu-tab:hover { border-color: var(--accent); background: var(--bg-card-hover); }
        .pu-tab[aria-selected=true] { border-color: var(--accent); box-shadow: 0 0 0 1px var(--accent); background: var(--md-primary-container, var(--card-bg)); color: var(--md-on-primary-container, inherit); }
        .pu-tab[aria-selected=true] .metric-label { color: var(--md-on-primary-container, inherit); font-weight: 600; }
        .pu-tab[aria-selected=true] .metric-value { color: var(--md-on-primary-container, inherit); }
        .pu-tab:focus-visible { outline: 2px solid var(--accent-strong); outline-offset: 2px; }
        .pu-tabs { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 16px; margin-top: 16px; }
        @media (min-width: 861px) { .pu-tabs { grid-template-columns: repeat(4, 1fr); } }
        /* CU.5: bar tersegmen tipis pengganti donat Chart.js di dashboard Client. */
        .kp-segbar { display: flex; height: 8px; border-radius: 999px; overflow: hidden; background: var(--bg-card-hover); }
        .kp-segbar span { height: 100%; }

        @media (max-width: 860px) {
            .dashboard-grid-2col.is-wide-narrow,
            .dashboard-grid-2col.is-even {
                grid-template-columns: 1fr;
            }
            .chart-box { height: 200px; }
        }

        /* Baris tampilan read-only (halaman "Lihat Profil") */
        .profile-view-row {
            display: flex; justify-content: space-between; gap: 12px;
            padding: 7px 0; font-size: 13.5px;
        }
        .profile-view-label { color: var(--text-secondary); flex-shrink: 0; }
        .profile-view-value { color: var(--text-primary); font-weight: 500; text-align: right; }

        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px 8px; text-align: left; font-size: 13.5px; border-bottom: 1px solid var(--md-outline-variant, var(--border-color)); }
        th {
            color: var(--md-on-surface-variant, var(--text-secondary));
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-bottom: 1px solid var(--md-outline-variant, var(--border-color));
        }

        input, select, textarea {
            background: var(--md-surface, var(--bg-card)); color: var(--md-on-surface, var(--text-primary));
            border: 1px solid var(--md-outline, var(--border-color));
            border-radius: var(--md-shape-xs, var(--radius-md));
            padding: 10px 12px; font-size: var(--fs-md); min-height: 48px;
            font-family: inherit; width: 100%; margin-bottom: 14px;
        }
        input:focus, select:focus, textarea:focus {
            border-width: 2px;
            border-color: var(--md-primary, var(--accent));
            outline: none;
            box-shadow: none;
        }
        :focus-visible {
            outline: 2px solid var(--accent); outline-offset: 2px;
        }
        .sr-only {
            position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
            overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
        }
        input[type="checkbox"],
        input[type="radio"] {
            width: 18px;
            height: 18px;
            accent-color: var(--md-primary, var(--accent));
            cursor: pointer;
            vertical-align: middle;
            min-height: unset;
            margin-bottom: 0;
        }
        label { font-size: 13.5px; color: var(--text-secondary); display: block; margin-bottom: 6px; font-weight: 500; }

        /* Override untuk input yang sengaja sejajar tombol dalam satu baris
           (form nego fee, tambah komponen pembayaran, dsb), bukan full-width */
        .input-inline { width: auto; flex: 1; margin-bottom: 0; min-width: 0; }

        /* Form profil Extras: grouping per section */
        .profile-section {
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 18px; margin-bottom: 18px;
        }
        .profile-section:last-of-type { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        .profile-section-title {
            font-size: 13px; font-weight: 600; color: var(--accent-strong);
            text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 14px;
        }
        .field-hint {
            font-size: 12px; color: var(--text-muted); line-height: 1.4;
            margin: -8px 0 14px;
        }

        /* Upload foto/video: tap area besar, bukan input file kecil bawaan
           browser yang susah disentuh di HP */
        .media-upload-box {
            display: flex; align-items: center; justify-content: center;
            position: relative;
            background: var(--bg-nav-active); border: 2px dashed var(--border-color);
            border-radius: 14px; overflow: hidden;
            aspect-ratio: 3 / 4; max-width: 220px;
            cursor: pointer; margin: 0 auto;
        }
        .media-upload-box-video { aspect-ratio: 16 / 9; max-width: 100%; }
        .media-upload-empty {
            display: flex; flex-direction: column; align-items: center; gap: 8px;
            color: var(--text-secondary); font-size: 13px; text-align: center; padding: 16px;
        }
        .media-upload-empty i { font-size: 32px; color: var(--accent-strong); }
        .media-upload-preview {
            width: 100%; height: 100%; object-fit: cover; display: block;
        }
        .media-upload-box-video .media-upload-preview { object-fit: contain; background: #000; }
        .media-upload-overlay {
            position: absolute; inset: auto 0 0 0;
            background: rgba(0,0,0,0.55); color: #fff;
            font-size: var(--fs-xs); text-align: center; padding: 6px 4px;
        }

        /* Thumbnail kecil di tabel pendaftar (Admin & Client) */
        .thumb-photo {
            width: 44px; height: 56px; object-fit: cover;
            border-radius: 8px; display: block;
            background: var(--bg-nav-active);
        }
        .thumb-photo-empty {
            display: flex; align-items: center; justify-content: center;
            color: var(--text-muted); font-size: 18px;
        }
        .thumb-photo-mini {
            width: 26px; height: 26px; object-fit: cover;
            border-radius: 5px; display: inline-block;
            margin-right: 3px; vertical-align: middle;
        }

        .alert-info {
            background: var(--md-custom-info-container, rgba(59,130,246,0.12));
            color: var(--md-custom-on-info-container, var(--info));
            border-left: 3px solid var(--md-custom-info, var(--info));
            border-radius: var(--md-shape-sm, var(--radius-md));
            padding: 12px 16px; margin-bottom: 16px; font-size: var(--fs-base);
        }
        .table-container { overflow-x: auto; position: relative; }

        /* Pagination (markup pagination::bootstrap-4, lihat AppServiceProvider) */
        .pagination { display: flex; flex-wrap: wrap; gap: 8px; list-style: none; padding: 0; margin: 0; }
        .pagination .page-link { display: inline-flex; align-items: center; justify-content: center; min-width: 40px; min-height: 40px; padding: 0 10px; border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); background: var(--bg-card); color: var(--text-primary); text-decoration: none; font-size: var(--fs-sm, 13px); }
        .pagination a.page-link:hover { background: var(--bg-card-hover); }
        .pagination .active .page-link { background: var(--accent); border-color: var(--accent); color: var(--accent-on); font-weight: 600; }
        .pagination .disabled .page-link { opacity: .45; }
        .pagebar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; margin-top: 16px; }
        .pagebar-info { font-size: var(--fs-xs); color: var(--text-muted); }
        .pagebar .per-halaman { margin-left: auto; }
        .per-halaman { display: inline-flex; align-items: center; gap: 6px; margin: 0; font-size: var(--fs-xs); color: var(--text-muted); white-space: nowrap; }
        .per-halaman select { width: auto; min-height: 40px; margin: 0; padding: 4px 8px; font-size: var(--fs-sm); }
        .sa-mode-banner {
            display: flex; align-items: center; justify-content: space-between; gap: 8px 12px; flex-wrap: wrap;
            background: rgba(234,179,8,0.14); border: 1px solid rgba(234,179,8,0.45); color: var(--text-primary);
            padding: 10px 14px; border-radius: var(--radius-md); margin-bottom: 16px; font-size: var(--fs-base);
            position: sticky; top: 8px; z-index: 250; background-color: var(--bg-card);
            background-image: linear-gradient(rgba(234,179,8,0.14), rgba(234,179,8,0.14));
        }
        .sa-gembok { margin-right: 4px; }
        .sa-mode-banner form { margin: 0; }
        .sa-lihat-saja form :disabled:not([type="hidden"]), .sa-lihat-saja [aria-disabled="true"] { opacity: .5; cursor: not-allowed; }
        .sa-lock-note { margin: -8px 0 16px; font-size: var(--fs-sm); color: var(--text-secondary); }

        .topbar-kiri { display: flex; align-items: center; gap: 8px; min-width: 0; flex: 1; }
        .topbar-title { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .portal-back { display: none; }
        @media (max-width: 860px) {
            .portal-back {
                display: inline-flex; align-items: center; justify-content: center; gap: 6px;
                min-height: 44px; padding: 0 10px; border-radius: 999px;
                color: var(--text-secondary); font-size: 13px; font-weight: 600;
                white-space: nowrap;
            }
            .portal-back:hover { background: var(--bg-card-hover); color: var(--text-primary); }
        }
        .topbar-actions { flex-shrink: 0; }
        .nav-burger { display: none; width: 44px; height: 44px; margin-left: -10px; flex-shrink: 0; border: 0; border-radius: 10px; background: none; color: var(--text-primary); font-size: 22px; cursor: pointer; align-items: center; justify-content: center; }
        .nav-burger:hover { background: var(--bg-card-hover); }
        .nav-backdrop, .sidebar-tema { display: none; }
        button.sidebar-link { width: 100%; border: 0; background: none; font-family: inherit; cursor: pointer; text-align: left; }

        /* CT.3.3: Banner mode SA (Monitoring/Ambil alih) bergaya M3 */
        .sa-mode-banner {
            display: flex; align-items: center; justify-content: space-between; gap: 8px 12px; flex-wrap: wrap;
            background: var(--md-tertiary-container, rgba(234,179,8,0.14));
            border: 1px solid var(--md-tertiary, rgba(234,179,8,0.45));
            color: var(--md-on-tertiary-container, var(--text-primary));
            padding: 12px 18px; border-radius: var(--md-shape-md, var(--radius-md)); margin-bottom: 16px; font-size: var(--fs-base);
            position: sticky; top: 8px; z-index: 250;
            box-shadow: var(--md-elevation-2);
        }

        /* CT.4: Kepadatan M3 compact untuk admin dan super_admin di desktop (≥ 861 px) */
        @media (min-width: 861px) {
            body[data-density="compact"] .card {
                padding: var(--space-3, 12px);
            }
            body[data-density="compact"] table th,
            body[data-density="compact"] table td {
                padding: 6px 8px;
            }
            body[data-density="compact"] .tabel-proyek td {
                height: 64px;
                padding: 8px 8px;
            }
            body[data-density="compact"] .dash-row {
                padding: 6px 0;
            }
            body[data-density="compact"] .content {
                padding: 18px 24px;
            }
            body[data-density="compact"] .topbar {
                padding: 12px 24px;
            }
            body[data-density="compact"] .metric-card {
                padding: 10px 12px;
            }
        }

        /* CT.3.2: HP ≤ 860 px — Extras & Korlap bottom navigation bar M3; SA/Admin/Client modal drawer M3 */
        @media (max-width: 860px) {
            .app-shell { flex-direction: column; gap: 0; }
            .nav-bawah .sidebar,
            body[data-role="korlap"] .sidebar {
                position: fixed; bottom: 0; left: 0; right: 0; top: auto;
                margin: 0;
                width: 100%; height: 68px;
                min-height: calc(68px + env(safe-area-inset-bottom));
                flex-direction: row; align-items: center;
                justify-content: space-around;
                overflow-x: auto; overflow-y: hidden;
                padding: 6px 8px;
                padding-bottom: calc(6px + env(safe-area-inset-bottom));
                padding-left: calc(8px + env(safe-area-inset-left));
                padding-right: calc(8px + env(safe-area-inset-right));
                border-right: none;
                border-top: 1px solid var(--md-outline-variant, var(--border-color));
                background: var(--md-surface-container, var(--bg-card));
                z-index: 50;
                gap: 2px;
                box-shadow: 0 -1px 6px rgba(0,0,0,0.06);
            }
            .nav-bawah .sidebar-brand, .nav-bawah .sidebar-group-label, .nav-bawah .sidebar-toggle,
            body[data-role="korlap"] .sidebar-brand, body[data-role="korlap"] .sidebar-group-label, body[data-role="korlap"] .sidebar-toggle,
            body[data-role="korlap"] .nav-burger, body[data-role="korlap"] .nav-backdrop, body[data-role="korlap"] .sidebar-tema {
                display: none !important;
            }
            .nav-bawah .sidebar-link,
            body[data-role="korlap"] .sidebar-link {
                flex-direction: column; justify-content: center; align-items: center;
                gap: 3px; padding: 4px 6px; min-height: 52px;
                font-size: 11px; flex: 1 1 0; min-width: 60px; text-align: center;
                border-radius: var(--md-shape-lg, 16px); white-space: nowrap;
                color: var(--md-on-surface-variant, var(--text-secondary));
                text-decoration: none;
            }
            .nav-bawah .sidebar-link i,
            body[data-role="korlap"] .sidebar-link i {
                font-size: 20px;
                width: 52px; height: 28px;
                border-radius: var(--md-shape-full, 9999px);
                display: inline-flex; align-items: center; justify-content: center;
                transition: background .15s ease, color .15s ease;
            }
            .nav-bawah .sidebar-link.active,
            body[data-role="korlap"] .sidebar-link.active {
                background: transparent;
                color: var(--md-on-surface, var(--text-primary));
                font-weight: 700;
            }
            .nav-bawah .sidebar-link.active i,
            body[data-role="korlap"] .sidebar-link.active i {
                background: var(--md-secondary-container, var(--bg-nav-active));
                color: var(--md-on-secondary-container, var(--accent-strong));
            }
            .sidebar-link.is-utama i {
                width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
                background: var(--md-primary, var(--accent)); color: var(--md-on-primary, var(--accent-on)); font-size: 20px;
            }
            .sidebar-link.is-utama.active i {
                background: var(--md-primary, var(--accent)); color: var(--md-on-primary, var(--accent-on));
                box-shadow: var(--md-elevation-2);
            }
            .nav-bawah .main-area,
            body[data-role="korlap"] .main-area {
                padding-bottom: 84px;
                padding-bottom: calc(84px + env(safe-area-inset-bottom));
            }

            .nav-laci .sidebar {
                position: fixed; top: 0; bottom: 0; left: 0; z-index: 400;
                margin: 0;
                width: min(300px, 86vw); overflow-y: auto; overscroll-behavior: contain;
                transform: translateX(-100%); visibility: hidden;
                transition: transform .2s ease, visibility 0s .2s;
                background: var(--md-surface-container-low, var(--bg-sidebar));
                border-radius: 0 var(--md-shape-xl, 28px) var(--md-shape-xl, 28px) 0;
                box-shadow: var(--md-elevation-3, 0 0 32px rgba(0,0,0,0.25));
                border-right: none;
            }
            .nav-buka .nav-laci .sidebar { transform: none; visibility: visible; transition: transform .2s ease; }
            .nav-laci .sidebar-link, .nav-laci .sidebar-dropdown-summary { min-height: 48px; border-radius: var(--md-shape-full, 9999px); margin: 0 4px; }
            .nav-laci .nav-burger { display: inline-flex; }
            .nav-laci .sidebar-tema { display: flex; margin-top: auto; border-radius: var(--md-shape-full, 9999px); margin: auto 4px 4px; }
            .nav-laci #theme-toggle { display: none; }
            .nav-buka .nav-backdrop { display: block; position: fixed; inset: 0; z-index: 399; background: rgba(0,0,0,0.45); }
            html.nav-buka { overflow: hidden; }

            .content { padding: 16px; }
            .topbar { padding: 10px 16px; gap: 8px; }
            .topbar-actions { gap: 8px; }
        }

        /* Dock bawah Extras & Korlap (lihat partials/list-group-style untuk .bottom-dock):
           gantikan sidebar/nav-bawah lama HP <=768px. 769-860px tetap pakai sidebar lama. */
        @media (max-width: 768px) {
            body[data-dock] .sidebar,
            body[data-dock] .nav-burger,
            body[data-dock] .nav-backdrop {
                display: none !important;
            }
            body[data-dock] .sticky-mobile-cta { bottom: calc(78px + env(safe-area-inset-bottom)); }
        }
        /* DS-09: target sentuh >= 44px di layar kecil, tanpa ubah view */
        @media (max-width: 860px) {
            .theme-toggle-btn, .avatar-badge { width: 44px; height: 44px; }
            .btn-sm, .btn-ikon, .btn-icon-danger, .tag-chip, .fpanel .tag-chip, .fchip, .per-halaman select, .xcard-btns-2 .btn { min-height: 44px; }
            .btn-ikon, .btn-icon-danger { width: 48px; height: 48px; min-height: 48px; }
            .tag-input-chip { min-height: 44px; }
            .tag-input-chip button { width: 44px; height: 44px; }
            .pagination .page-link { min-width: 44px; min-height: 44px; }
            .navbar-user-menu-dropdown a, .navbar-user-menu-dropdown button { min-height: 44px; }
            input[type="checkbox"], input[type="radio"] { width: 22px; height: 22px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .sidebar, .nav-laci .sidebar, .nav-buka .nav-laci .sidebar, .sidebar-toggle i { transition: none; }
        }

        @media (max-width: 480px) {
            .content { padding: 12px; }
            .card, .metric-card { padding: 12px; }
        }
    </style>
    <style>
        .notif-badge {
            position:absolute; top:-4px; right:-4px;
            background:var(--danger-solid); color:#fff;
            font-size: var(--fs-xs); font-weight:700; min-width:16px; height:16px;
            border-radius:8px; display:flex; align-items:center; justify-content:center;
            padding:0 3px; pointer-events:none;
        }
        .sb-dot {
            display: inline-block; width: 8px; height: 8px; border-radius: 50%;
            background: var(--danger-solid); margin-left: 6px; vertical-align: middle;
        }
        .notif-dropdown {
            position:absolute; right:0; top:calc(100% + 8px); z-index:300;
            background: var(--md-surface-container, var(--bg-card));
            border: none;
            border-radius: var(--md-shape-sm, 8px);
            min-width:280px; max-width:320px;
            box-shadow: var(--md-elevation-3, 0 4px 16px rgba(0,0,0,0.18));
            overflow:hidden;
        }
    </style>
    <style>
        @media print {
            .sidebar, .topbar, .nav-backdrop, .dev-context-banner, .sa-mode-banner { display: none !important; }
            .main-area, .content { margin: 0 !important; padding: 0 !important; }
        }
    </style>
    @stack('styles')
</head>
@php
    $devSuperAdminActor = request()->attributes->get('dev_super_admin_actor');
    $navRole = ($devSuperAdminActor?->isDevSuperAdmin() || auth()->user()?->isDevSuperAdmin()) ? 'dev' : (auth()->user()?->modeSa() ?? auth()->user()?->role ?? 'guest');
    // Invoice lintas role: menu aktif mengikuti konteks asal. Dibuka dari
    // proyek Admin berarti sidebar Admin, bukan Client, kecuali akunnya
    // memang Client.
    if (request()->routeIs('invoices.*') && auth()->check() && ! auth()->user()->isClient() && $navRole === 'client') {
        $navRole = 'admin';
    }
    $laci = ! in_array($navRole, ['extras', 'guest'], true);
    $isCompact = in_array($navRole, ['admin', 'super_admin'], true);
    $appDock = in_array($navRole, ['extras', 'korlap'], true) ? config('app-dock.'.$navRole) : null;
    $portalBack = null;
    if (auth()->check()) {
        $dashboardPath = parse_url(auth()->user()->dashboardUrl(), PHP_URL_PATH) ?: '/dashboard';
        $currentPath = '/'.ltrim(request()->path(), '/');
        if ($currentPath !== $dashboardPath) {
            $refererParts = parse_url((string) request()->headers->get('referer'));
            $refererPath = $refererParts['path'] ?? '';
            $refererHost = strtolower($refererParts['host'] ?? request()->getHost());
            $sameOrigin = $refererHost === strtolower(request()->getHost())
                && (! isset($refererParts['port']) || (int) $refererParts['port'] === (int) request()->getPort())
                && (! isset($refererParts['scheme']) || strtolower($refererParts['scheme']) === strtolower(request()->getScheme()));
            $portalRoot = match ($navRole) {
                'extras' => '/extras',
                'client' => '/client',
                'korlap', 'admin' => '/admin',
                'super_admin' => '/super-admin',
                default => '',
            };
            $samePortal = $portalRoot !== ''
                && ($refererPath === $portalRoot || str_starts_with($refererPath, $portalRoot.'/'));
            $backPath = $refererPath && $refererPath !== $currentPath
                ? $refererPath.(! empty($refererParts['query']) ? '?'.$refererParts['query'] : '')
                : null;
            $portalBack = $sameOrigin && $samePortal && $backPath ? $backPath : $dashboardPath;
        }
    }
@endphp
<body @if($isCompact) data-density="compact" @endif @if($navRole === 'korlap') data-role="korlap" @endif @if($appDock) data-dock="1" @endif>
    <div class="app-shell {{ $laci ? 'nav-laci' : 'nav-bawah' }}">
        <aside class="sidebar" id="app-sidebar" aria-label="Menu utama">
            <div class="sidebar-brand">
                <span class="symbol-mark" role="img" aria-label="SiCasti"></span>
                <span>SiCasti</span>
                <button type="button" class="sidebar-toggle" id="sidebar-toggle" aria-controls="app-sidebar" aria-pressed="false" aria-label="Ringkas sidebar" title="Ringkas sidebar"><i class="ti ti-layout-sidebar-left-collapse"></i></button>
            </div>
            @if ($navRole === 'dev')
                @include('partials.sidebar-dev')
            @else
                @include('partials.sidebar-' . $navRole)
            @endif
            @if ($laci)
                <button type="button" class="sidebar-link sidebar-tema" data-theme-toggle><i class="ti ti-moon"></i> Ganti tema</button>
            @endif
        </aside>
        @if ($laci)
            <div class="nav-backdrop" data-nav-tutup></div>
        @endif

        <div class="main-area">
            <div class="topbar">
                <div class="topbar-kiri">
                    @if ($laci)
                        <button type="button" class="nav-burger" id="nav-burger" aria-controls="app-sidebar" aria-expanded="false" aria-label="Buka menu"><i class="ti ti-menu-2"></i></button>
                    @endif
                    @if ($portalBack)
                        <a href="{{ $portalBack }}" class="portal-back"><i class="ti ti-arrow-left" aria-hidden="true"></i> Kembali</a>
                    @endif
                    <div class="topbar-title">@yield('title', config('brand.name'))</div>
                </div>
                <div class="topbar-actions">
                    @auth
                        @if (auth()->user()->isSuperAdmin())
                            <div class="global-search-wrap" style="position:relative;">
                                <button type="button" class="theme-toggle-btn" id="global-search-toggle" aria-label="Cari proyek atau akun" aria-expanded="false" aria-controls="global-search-panel">
                                    <i class="ti ti-search" aria-hidden="true"></i>
                                </button>
                                <div id="global-search-panel" class="global-search-panel" hidden>
                                    <label for="global-search-input" class="sr-only">Cari proyek atau akun</label>
                                    <input id="global-search-input" type="search" placeholder="Cari proyek atau akun" autocomplete="off" aria-describedby="global-search-status">
                                    <div id="global-search-status" class="global-search-status" role="status" aria-live="polite">Ketik minimal 2 karakter.</div>
                                    <div id="global-search-results" class="global-search-results"></div>
                                </div>
                            </div>
                        @endif
                        <button type="button" class="theme-toggle-btn" id="theme-toggle" data-theme-toggle aria-label="Ganti tema" aria-pressed="false">
                            <i class="ti ti-sun"></i>
                        </button>
                        <div class="notif-bell-wrap" style="position:relative;">
                            <button type="button" class="theme-toggle-btn" id="notif-bell-btn" aria-label="Notifikasi" aria-haspopup="true" aria-expanded="false" aria-controls="notif-dropdown" style="position:relative;">
                                <i class="ti ti-bell"></i>
                                @if(auth()->user()->unreadNotifications->count() > 0)
                                    <span class="notif-badge">{{ auth()->user()->unreadNotifications->count() }}</span>
                                @endif
                            </button>
                            <div class="notif-dropdown" id="notif-dropdown" style="display:none;">
                                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 14px 6px;border-bottom:1px solid var(--border-color);">
                                    <span style="font-size:13px;font-weight:600;">Notifikasi</span>
                                    @if(auth()->user()->unreadNotifications->count() > 0)
                                        <form method="POST" action="{{ route('notifications.read-all') }}" style="margin:0;">
                                            @csrf
                                            <button type="submit" style="font-size: var(--fs-sm);color:var(--accent-strong);background:none;border:none;cursor:pointer;padding:0 8px;min-height:44px;">Tandai semua dibaca</button>
                                        </form>
                                    @endif
                                </div>
                                @forelse(auth()->user()->notifications->take(5) as $notif)
                                    <a href="{{ route('notifications.baca', $notif->id) }}" style="display:block;color:inherit;text-decoration:none;padding:10px 14px;border-bottom:1px solid var(--border-color);{{ $notif->read_at ? '' : 'background:var(--bg-nav-active);' }}">
                                        <div style="font-size:13px;font-weight:{{ $notif->read_at ? '400' : '600' }};margin-bottom:2px;">{{ $notif->data['judul'] ?? '' }}</div>
                                        <div style="font-size:12px;color:var(--text-secondary);line-height:1.4;">{{ mb_substr($notif->data['pesan'] ?? '', 0, 100) }}</div>
                                        <div style="font-size: var(--fs-xs);color:var(--text-muted);margin-top:3px;">{{ $notif->created_at->diffForHumans() }}</div>
                                    </a>
                                @empty
                                    <div style="padding:16px 14px;font-size:13px;color:var(--text-muted);text-align:center;">Tidak ada notifikasi.</div>
                                @endforelse
                                @if(auth()->user()->notifications->count() > 5)
                                    <div style="padding:8px 14px;text-align:center;">
                                        <a href="{{ route('notifications.index') }}" style="font-size:12px;">+{{ auth()->user()->notifications->count() - 5 }} notifikasi lainnya</a>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <details class="navbar-user-menu" id="topbar-user-menu">
                            <summary class="avatar-badge-summary" aria-label="Menu akun">
                                @php $akunHeader = $devSuperAdminActor ?? auth()->user(); @endphp
                                @if ($akunHeader->isExtras() && $akunHeader->extrasProfile?->foto_profil_path)
                                    <img src="{{ route('extras.media.foto', $akunHeader->extrasProfile) }}" class="avatar-badge avatar-badge-img" alt="Foto profil">
                                @else
                                    <div class="avatar-badge">{{ strtoupper(substr($akunHeader->name, 0, 2)) }}</div>
                                @endif
                            </summary>
                            <div class="navbar-user-menu-dropdown">
                                <div class="navbar-user-menu-info">
                                    <strong>{{ ($devSuperAdminActor ?? auth()->user())->name }}</strong>
                                    <span>{{ ($devSuperAdminActor ?? auth()->user())->label() }}</span>
                                    @isset($saMonitoring)
                                        <span><i class="ti ti-eye"></i> Mode: {{ \App\Models\User::LABELS[$saMonitoring['mode']] }}</span>
                                    @endisset
                                </div>
                                @if (auth()->user()->role === 'extras')
                                    <a href="{{ route('extras.profile.edit') }}"><i class="ti ti-user"></i> Edit Profil</a>
                                @endif
                                @if ($appDock && count($appDock['menu_extra']))
                                    @foreach ($appDock['menu_extra'] as $item)
                                        <a href="{{ route($item['route']) }}"><i class="ti {{ $item['icon'] }}" aria-hidden="true"></i> {{ $item['label'] }}</a>
                                    @endforeach
                                @endif
                                @unless (isset($saMonitoring) && $saMonitoring['target'])
                                    <a href="{{ route('ubah-password') }}"><i class="ti ti-lock"></i> Ubah Kata Sandi</a>
                                @endunless
                                <form method="POST" action="{{ route('logout') }}" data-sa-allow>
                                    @csrf
                                    <button type="submit"><i class="ti ti-logout"></i> {{ isset($saMonitoring) ? 'Keluar (logout akun)' : 'Keluar' }}</button>
                                </form>
                            </div>
                        </details>
                    @endauth
                </div>
            </div>

            <main class="content">
                @include('partials.dev-context-picker')
                @isset($saMonitoring)
                    <div class="sa-mode-banner" role="status">
                        <span>
                            <i class="ti ti-eye"></i> <strong>Super Admin</strong> · sebagai {{ \App\Models\User::LABELS[$saMonitoring['mode']] }}
                            @if ($saMonitoring['target'])
                                ({{ $saMonitoring['target']->name }}) · <strong>Mode lihat saja</strong>
                            @else
                                · <strong>Aksi nyata, tercatat atas nama Anda</strong>
                            @endif
                        </span>
                        <form method="POST" action="{{ route('super-admin.mode.keluar') }}" data-sa-allow>
                            @csrf
                            <button type="submit" class="btn btn-sm"><i class="ti ti-arrow-back-up"></i> Kembali ke Super Admin</button>
                        </form>
                    </div>
                    @if ($saMonitoring['target'])
                        <p class="sa-lock-note" data-sa-lock hidden><i class="ti ti-lock"></i> Mode lihat saja: tampilan ini persis yang dilihat {{ $saMonitoring['target']->name }}, tapi nggak bisa diubah.</p>
                    @endif
                @endisset
                @if (session('status'))
                    <div class="alert-success flash-banner" role="status" aria-live="polite">
                        <i class="ti ti-circle-check" aria-hidden="true"></i>
                        <span class="flash-msg">{{ session('status') }}</span>
                        <button type="button" class="flash-close" aria-label="Tutup" data-flash-close>&times;</button>
                    </div>
                @endif
                @if (session('info'))
                    <div class="alert-info flash-banner" role="status" aria-live="polite">
                        <i class="ti ti-info-circle" aria-hidden="true"></i>
                        <span class="flash-msg">{{ session('info') }}</span>
                        <button type="button" class="flash-close" aria-label="Tutup" data-flash-close>&times;</button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert-danger flash-banner" role="alert">
                        <i class="ti ti-alert-circle" aria-hidden="true"></i>
                        <span class="flash-msg">{{ session('error') }} @if (session('bentrok_link')) <a href="{{ session('bentrok_link') }}" style="color: inherit; font-weight: 600;">Lihat pendaftaran yang bentrok <i class="ti ti-arrow-right"></i></a> @endif</span>
                        <button type="button" class="flash-close" aria-label="Tutup" data-flash-close>&times;</button>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert-danger flash-banner" role="alert">
                        <i class="ti ti-alert-circle" aria-hidden="true"></i>
                        <ul class="flash-msg" style="margin: 0; padding-left: 18px;">
                            @foreach ($errors->all() as $pesan)
                                <li>{{ $pesan }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="flash-close" aria-label="Tutup" data-flash-close>&times;</button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @if ($appDock)
        <nav class="bottom-dock" aria-label="Navigasi bawah">
            @foreach ($appDock['items'] as $item)
                <a href="{{ route($item['route']) }}" class="bottom-dock-item {{ request()->routeIs(...$item['active']) ? 'is-active' : '' }}" aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}">
                    <i class="ti {{ $item['icon'] }}" aria-hidden="true"></i><span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
    @endif

    <script>
        (function () {
            document.addEventListener('DOMContentLoaded', function () {
                var themePreference = document.getElementById('theme-preference');
                if (themePreference) themePreference.addEventListener('change', function () { try { localStorage.setItem('jbtb-theme-v2', this.value); } catch (e) {} });
                requestAnimationFrame(function () { requestAnimationFrame(function () { document.documentElement.classList.remove('no-anim'); }); });
                var ikon = function (t) {
                    document.querySelectorAll('[data-theme-toggle]').forEach(function (b) { b.setAttribute('aria-pressed', t === 'dark'); });
                    document.querySelectorAll('[data-theme-toggle] i').forEach(function (i) { i.className = t === 'dark' ? 'ti ti-sun' : 'ti ti-moon'; });
                    document.querySelectorAll('.switch[data-theme-toggle]').forEach(function (b) { b.setAttribute('aria-checked', t === 'dark'); });
                };
                ikon(document.documentElement.getAttribute('data-theme'));
                document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                        var updateTheme = function () {
                            document.documentElement.setAttribute('data-theme', next);
                            try { localStorage.setItem('jbtb-theme-v2', next); } catch (e) {}
                            ikon(next);
                        };
                        if (window.sicastiThemeTransition) window.sicastiThemeTransition(next, btn, updateTheme);
                        else updateTheme();
                    });
                });
            });
        })();

        // BR.4 sidebar desktop ringkas: label disembunyikan visual, tooltip + aria-label dari teks menu, submenu jadi flyout
        (function () {
            var html = document.documentElement, btn = document.getElementById('sidebar-toggle'), sb = document.getElementById('app-sidebar');
            if (!btn) return;
            var desk = matchMedia('(min-width: 861px)');
            var ringkas = function () { return html.classList.contains('sb-ringkas') && desk.matches; };
            var tutupFlyout = function (kecuali) { sb.querySelectorAll('.sidebar-dropdown[open]').forEach(function (d) { if (d !== kecuali) d.open = false; }); };
            function segarkan() {
                var r = html.classList.contains('sb-ringkas');
                btn.setAttribute('aria-pressed', r);
                sb.querySelectorAll('.sidebar-link, .sidebar-dropdown-summary').forEach(function (el) {
                    if (el.closest('.sidebar-submenu') || el === btn) return;
                    var teks = el.textContent.trim();
                    if (r) { el.title = teks; if (!el.hasAttribute('aria-label')) { el.setAttribute('aria-label', teks); el.dataset.sbLabel = ''; } }
                    else { el.removeAttribute('title'); if (el.hasAttribute('data-sb-label')) { el.removeAttribute('aria-label'); el.removeAttribute('data-sb-label'); } }
                });
                if (ringkas()) tutupFlyout();
            }
            btn.addEventListener('click', function () {
                html.classList.toggle('sb-ringkas');
                try { localStorage.setItem('jbtb-sidebar', html.classList.contains('sb-ringkas') ? 'ringkas' : 'penuh'); } catch (e) {}
                segarkan();
            });
            sb.querySelectorAll('.sidebar-dropdown').forEach(function (d) {
                d.addEventListener('mouseenter', function () { if (ringkas()) { tutupFlyout(d); d.open = true; } });
                d.addEventListener('mouseleave', function () { if (ringkas()) d.open = false; });
                d.querySelector('summary').addEventListener('click', function (e) { if (ringkas() && e.detail > 0) { e.preventDefault(); d.open = true; } });
            });
            document.addEventListener('click', function (e) { if (ringkas() && !e.target.closest('.sidebar-dropdown')) tutupFlyout(); });
            document.addEventListener('keydown', function (e) {
                var d = e.key === 'Escape' && ringkas() && sb.querySelector('.sidebar-dropdown[open]');
                if (d) { d.open = false; d.querySelector('summary').focus(); }
            });
            segarkan();
        })();

        // BR.3 drawer menu HP (role non-Extras): main-area di-inert saat terbuka supaya fokus terkunci di drawer
        (function () {
            var btn = document.getElementById('nav-burger'), laci = document.getElementById('app-sidebar'), main = document.querySelector('.main-area');
            if (!btn) return;
            var hp = matchMedia('(max-width: 860px)');
            function atur(buka) {
                document.documentElement.classList.toggle('nav-buka', buka);
                btn.setAttribute('aria-expanded', buka);
                main.inert = buka;
                if (buka) laci.querySelector('a, summary').focus();
                else if (hp.matches) btn.focus();
            }
            btn.addEventListener('click', function () { atur(true); });
            document.addEventListener('click', function (e) {
                if (document.documentElement.classList.contains('nav-buka') && (e.target.closest('[data-nav-tutup]') || e.target.closest('#app-sidebar a'))) atur(false);
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && document.documentElement.classList.contains('nav-buka')) atur(false);
            });
            hp.addEventListener('change', function () { if (!hp.matches && main.inert) atur(false); });
        })();

        var topbarUserMenu = document.getElementById('topbar-user-menu');
        if (topbarUserMenu) {
            document.addEventListener('click', function (e) {
                if (!topbarUserMenu.contains(e.target)) topbarUserMenu.removeAttribute('open');
            });
        }
    </script>
    <script>
        (function() {
            var bellBtn = document.getElementById('notif-bell-btn');
            var notifDrop = document.getElementById('notif-dropdown');
            if (bellBtn && notifDrop) {
                function atur(buka) {
                    notifDrop.style.display = buka ? 'block' : 'none';
                    bellBtn.setAttribute('aria-expanded', buka);
                }
                bellBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    var mauBuka = notifDrop.style.display === 'none';
                    atur(mauBuka);
                    // EXT-03: e.stopPropagation() di sini bikin event klik tidak pernah sampai ke
                    // listener document yang menutup popover kartu dashboard, jadi tutup manual.
                    if (mauBuka) {
                        document.querySelectorAll('.dash-stat-card.is-open').forEach(function (c) {
                            c.classList.remove('is-open');
                        });
                    }
                });
                notifDrop.addEventListener('click', function(e) { e.stopPropagation(); });
                document.addEventListener('click', function() { atur(false); });
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape' && notifDrop.style.display !== 'none') { atur(false); bellBtn.focus(); }
                });
            }
        })();
    </script>
    @auth
        @if(auth()->user()?->role === 'super_admin')
            <x-command-palette />
            <script>
                // CV.4: tampilkan dialog kredensial (sama persis partials.kredensial-dialog) dari hasil fetch(), tanpa reload halaman.
                window.tampilkanKredensial = function (k) {
                    var lama = document.getElementById('kredensial-dialog');
                    if (lama) lama.remove();
                    var teks = 'Halo ' + k.nama + ', berikut akun {{ config('brand.name') }} kamu:\nUsername: ' + k.username + '\nPassword: ' + k.password + '\nLogin: ' + k.url + '\nSetelah masuk, kamu akan diminta mengganti password.';
                    var dlg = document.createElement('dialog');
                    dlg.id = 'kredensial-dialog';
                    dlg.style.cssText = 'border:1px solid var(--border-color);border-radius:10px;padding:0;max-width:440px;width:calc(100% - 32px);';
                    var wa = k.nomor_wa
                        ? '<a class="btn" target="_blank" rel="noopener" href="https://api.whatsapp.com/send?phone=' + k.nomor_wa + '&text=' + encodeURIComponent(teks) + '"><i class="ti ti-brand-whatsapp"></i> Kirim via WA</a>'
                        : '<a class="btn" target="_blank" rel="noopener" href="https://api.whatsapp.com/send?text=' + encodeURIComponent(teks) + '"><i class="ti ti-brand-whatsapp"></i> Share ke WA</a>';
                    dlg.innerHTML = '<div style="padding:18px;">'
                        + '<div id="kredensial-judul" style="font-size:var(--fs-md);font-weight:600;margin-bottom:6px;"></div>'
                        + '<p style="font-size:var(--fs-sm);color:var(--text-muted);margin:0 0 12px;">Hanya tampil sekali. Kalau terlanjur tertutup, pakai "Reset Password" untuk membuat yang baru.</p>'
                        + '<textarea id="kredensial-teks" readonly rows="6" style="width:100%;font-family:monospace;font-size:var(--fs-sm);margin-bottom:12px;"></textarea>'
                        + '<div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;">'
                        + '<button type="button" class="btn" onclick="this.closest(\'dialog\').close()">Tutup</button>' + wa
                        + '<button type="button" class="btn btn-brand" id="kredensial-salin">Salin semua</button></div></div>';
                    document.body.appendChild(dlg);
                    dlg.querySelector('#kredensial-judul').textContent = 'Kredensial akun ' + k.nama;
                    dlg.querySelector('#kredensial-teks').value = teks;
                    dlg.showModal();
                    dlg.querySelector('#kredensial-salin').addEventListener('click', function () {
                        var btn = this;
                        var ok = function () { btn.textContent = 'Tersalin'; };
                        var fallback = function () { dlg.querySelector('#kredensial-teks').select(); try { document.execCommand('copy'); ok(); } catch (e) {} };
                        if (navigator.clipboard) navigator.clipboard.writeText(teks).then(ok, fallback); else fallback();
                    });
                };
            </script>
            <script>
                // CV.4: form mini "+ Admin/Korlap baru" di dalam dialog Setujui/Tetapkan PIC - delegasi, bisa banyak instance di satu halaman.
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' && e.target.closest('.staf-mini-form')) e.preventDefault();
                });
                document.addEventListener('click', function (e) {
                    var toggle = e.target.closest('[data-staf-toggle]');
                    if (toggle) {
                        var panel = document.getElementById(toggle.dataset.stafToggle);
                        if (panel) { panel.hidden = !panel.hidden; if (!panel.hidden) panel.querySelector('input').focus(); }
                        return;
                    }
                    var cancel = e.target.closest('[data-staf-cancel]');
                    if (cancel) {
                        var panel2 = cancel.closest('.staf-mini-form');
                        panel2.hidden = true;
                        panel2.querySelectorAll('input').forEach(function (i) { i.value = ''; });
                        panel2.querySelector('[data-error]').textContent = '';
                        return;
                    }
                    var submit = e.target.closest('[data-staf-submit]');
                    if (!submit) return;
                    e.preventDefault();
                    var panel = submit.closest('.staf-mini-form');
                    var err = panel.querySelector('[data-error]');
                    err.textContent = '';
                    var body = {
                        role: panel.dataset.role,
                        name: panel.querySelector('[data-field=nama]').value,
                        email: panel.querySelector('[data-field=email]').value,
                        nomor_wa: panel.querySelector('[data-field=nomor_wa]').value,
                    };
                    submit.disabled = true;
                    fetch('{{ route('super-admin.admins.store') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                        body: JSON.stringify(body),
                    }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
                        .then(function (res) {
                            submit.disabled = false;
                            if (!res.ok) {
                                err.textContent = res.data.errors ? Object.values(res.data.errors).flat().join(' ') : (res.data.message || 'Gagal membuat akun.');
                                return;
                            }
                            var select = document.getElementById(panel.dataset.target);
                            var opt = document.createElement('option');
                            opt.value = res.data.id; opt.textContent = res.data.name;
                            select.appendChild(opt);
                            select.value = res.data.id;
                            panel.hidden = true;
                            panel.querySelectorAll('input').forEach(function (i) { i.value = ''; });
                            window.tampilkanKredensial(res.data.kredensial);
                        })
                        .catch(function () { submit.disabled = false; err.textContent = 'Gagal menghubungi server.'; });
                });
            </script>
        @endif
        <x-profil-modal />
        @if (auth()->user()->bisaSebagaiAdmin())
            @include('partials.undang-dialog')
        @endif
    @endauth
    @if (session('kredensial'))
        @include('partials.kredensial-dialog')
    @endif
    @if (isset($saMonitoring) && $saMonitoring['target'])
        <script>
            document.documentElement.classList.add('sa-lihat-saja');
            (function () {
                var blok = function (f) { return f.method === 'post' && !f.hasAttribute('data-sa-allow'); };
                var asli = HTMLFormElement.prototype.submit;
                HTMLFormElement.prototype.submit = function () { blok(this) ? alert('Mode lihat saja') : asli.call(this); };
                document.addEventListener('submit', function (e) {
                    if (blok(e.target)) { e.preventDefault(); alert('Mode lihat saja'); }
                }, true);
                var post = 'form[method="post" i]:not([data-sa-allow]) ';
                var sel = [post + 'input', post + 'select', post + 'textarea', post + 'button', 'input[type="file"]'].join(',');
                function kunci() {
                    var ada = false;
                    document.querySelectorAll(sel).forEach(function (el) {
                        ada = ada || el.type !== 'hidden';
                        if (el.disabled) return;
                        el.disabled = true;
                        el.title = 'Mode lihat saja';
                        if (el.tagName === 'BUTTON') {
                            el.setAttribute('aria-label', (el.textContent.trim() || el.getAttribute('aria-label') || 'Aksi') + ' (terkunci, mode lihat saja)');
                            el.insertAdjacentHTML('afterbegin', '<i class="ti ti-lock sa-gembok" aria-hidden="true"></i>');
                        }
                        if (el.type === 'file' && el.id) document.querySelectorAll('label[for="' + el.id + '"]').forEach(function (l) { l.setAttribute('aria-disabled', 'true'); });
                    });
                    var note = document.querySelector('[data-sa-lock]');
                    if (note) note.hidden = !ada;
                }
                document.addEventListener('click', function (e) {
                    if (e.target.closest('[aria-disabled="true"]')) e.preventDefault();
                }, true);
                document.addEventListener('DOMContentLoaded', function () {
                    kunci();
                    new MutationObserver(kunci).observe(document.body, { childList: true, subtree: true });
                });
            })();
        </script>
    @endif
    @auth
        @if (auth()->user()->isSuperAdmin())
            <script>
                (function () {
                    var toggle = document.getElementById('global-search-toggle');
                    var panel = document.getElementById('global-search-panel');
                    var input = document.getElementById('global-search-input');
                    var status = document.getElementById('global-search-status');
                    var results = document.getElementById('global-search-results');
                    if (!toggle || !panel || !input) return;
                    var timer;
                    function tutup() { panel.hidden = true; toggle.setAttribute('aria-expanded', 'false'); }
                    function tampilkan(items) {
                        results.replaceChildren();
                        var total = 0;
                        Object.keys(items).forEach(function (group) {
                            (items[group] || []).forEach(function (item) {
                                total++;
                                var link = document.createElement('a');
                                link.className = 'global-search-result';
                                link.href = item.url;
                                var title = document.createElement('strong');
                                title.textContent = item.label;
                                var sub = document.createElement('small');
                                sub.textContent = item.sub;
                                link.append(title, sub);
                                results.appendChild(link);
                            });
                        });
                        status.textContent = total ? 'Hasil proyek dan akun' : 'Tidak ada hasil.';
                    }
                    function cari() {
                        var q = input.value.trim();
                        results.replaceChildren();
                        if (q.length < 2) { status.textContent = 'Ketik minimal 2 karakter.'; return; }
                        status.textContent = 'Mencari…';
                        fetch(@json(route('super-admin.search')) + '?q=' + encodeURIComponent(q), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        }).then(function (response) {
                            if (!response.ok) throw new Error('search');
                            return response.json();
                        }).then(tampilkan).catch(function () { status.textContent = 'Pencarian belum bisa dimuat.'; });
                    }
                    toggle.addEventListener('click', function () {
                        var buka = panel.hidden;
                        panel.hidden = !buka;
                        toggle.setAttribute('aria-expanded', String(buka));
                        if (buka) input.focus();
                    });
                    input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(cari, 250); });
                    document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && !panel.hidden) { tutup(); toggle.focus(); } });
                    document.addEventListener('click', function (event) { if (!event.target.closest('.global-search-wrap')) tutup(); });
                })();
            </script>
            <style>
                .global-search-panel{position:absolute;z-index:1200;top:calc(100% + 10px);right:0;width:min(380px,calc(100vw - 32px));padding:12px;border:1px solid var(--border-color);border-radius:16px;background:var(--bg-card);box-shadow:var(--shadow-lg,0 14px 36px rgba(0,0,0,.18))}
                .global-search-panel[hidden]{display:none}
                .global-search-panel input{width:100%;min-height:44px;padding:10px 12px;border:1px solid var(--border-color);border-radius:11px;background:var(--bg-page);color:var(--text-primary);font-size:16px}
                .global-search-status{padding:9px 4px 4px;color:var(--text-muted);font-size:12px}
                .global-search-results{display:grid;gap:4px;max-height:min(55vh,360px);overflow:auto}
                .global-search-result{display:grid;gap:2px;padding:9px;border-radius:10px;color:var(--text-primary);text-decoration:none}
                .global-search-result:hover,.global-search-result:focus-visible{background:var(--bg-card-hover)}
                .global-search-result small{color:var(--text-muted)}
            </style>
        @endif
    @endauth
    <script>
    // Live search: form GET ber-atribut data-live → hasil diganti via fetch tanpa reload.
    // Area yang diganti = [data-live-target]; listener halaman wajib pakai delegasi (document).
    // ponytail: ambil HTML halaman penuh lalu ambil potongannya, tanpa endpoint JSON terpisah.
    (function () {
        var ctrl, timer;
        function urlDari(form) {
            var p = new URLSearchParams();
            new FormData(form).forEach(function (v, k) { if (v !== '' && p.getAll(k).indexOf(v) < 0) p.append(k, v); });
            var q = p.toString();
            return form.action.split('?')[0] + (q ? '?' + q : '');
        }
        function muat(url, push) {
            var target = document.querySelector('[data-live-target]');
            if (!target) { location.href = url; return; }
            if (ctrl) ctrl.abort();
            ctrl = new AbortController();
            target.setAttribute('aria-busy', 'true');
            target.style.opacity = '.55';
            fetch(url, { signal: ctrl.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { if (!r.ok) throw r; return r.text(); })
                .then(function (html) {
                    var dok = new DOMParser().parseFromString(html, 'text/html');
                    var baru = dok.querySelector('[data-live-target]');
                    if (!baru) { location.href = url; return; }
                    target.replaceWith(baru);
                    // klik link/back: form (hidden input filter) ikut diganti biar sinkron; saat ngetik jangan (fokus hilang)
                    // ganti filter (change): form juga diganti (opsi yang tergantung filter, mis. pilihan per halaman), popover yang kebuka dibuka lagi
                    var formLama = document.querySelector('form[data-live]');
                    var formBaru = push !== undefined && formLama && dok.querySelector('form[data-live]');
                    var kunci = function (d, i) { return d.dataset.k || i; };
                    if (formBaru) {
                        var terbuka = Array.prototype.map.call(formLama.querySelectorAll('details'), function (d, i) { return d.open ? kunci(d, i) : null; });
                        formLama.replaceWith(formBaru);
                        formBaru.querySelectorAll('details').forEach(function (d, i) { if (terbuka.indexOf(kunci(d, i)) > -1) d.open = true; });
                    } else if (formLama) {
                        // saat ngetik form tetap; cuma badge, chip filter aktif & Reset yang disinkronkan
                        formLama.querySelectorAll('[data-live-sync]').forEach(function (el) {
                            var n = dok.querySelector('[data-live-sync="' + el.dataset.liveSync + '"]');
                            if (n) el.replaceWith(n);
                        });
                    }
                    if (push !== 'pop') history[push === true ? 'pushState' : 'replaceState'](null, '', url);
                })
                .catch(function (e) {
                    if (e && e.name === 'AbortError') return;
                    location.href = url;
                });
        }
        var teks = 'input[type=search], input[type=text]';
        document.addEventListener('input', function (e) {
            var form = e.target.closest('form[data-live]');
            if (!form || !e.target.matches(teks)) return;
            clearTimeout(timer);
            timer = setTimeout(function () { muat(urlDari(form)); }, 350);
        });
        document.addEventListener('change', function (e) {
            // e.target.form: ikut elemen di luar form yang pakai atribut form= (mis. select per di bawah paginasi)
            var form = e.target.form;
            if (!form || !form.matches('form[data-live]') || e.target.matches(teks)) return;
            Array.prototype.forEach.call(form.elements, function (el) { if (el !== e.target && el.tagName === 'SELECT' && el.name === e.target.name) el.value = e.target.value; });
            muat(urlDari(form), 'change');
        });
        document.addEventListener('submit', function (e) {
            var form = e.target.closest('form[data-live]');
            if (!form) return;
            e.preventDefault(); clearTimeout(timer); muat(urlDari(form));
        });
        // link paginasi & chip filter (area hasil, chip aktif & Reset di form) ikut AJAX
        document.addEventListener('click', function (e) {
            var a = e.target.closest('[data-live-target] a[href], form[data-live] a[href]');
            if (!a || e.ctrlKey || e.metaKey || e.shiftKey || a.target) return;
            var form = document.querySelector('form[data-live]');
            if (!form || new URL(a.href, location.href).pathname !== new URL(form.action, location.href).pathname) return;
            e.preventDefault();
            muat(a.href, true);
        });
        window.addEventListener('popstate', function () { if (document.querySelector('form[data-live]')) muat(location.href, 'pop'); });
        // cari-chips: klik area kosong fokus ke input; Backspace di input kosong hapus chip terakhir (lewat link hapus yang sudah ada)
        document.addEventListener('click', function (e) {
            var wrap = e.target.closest('.cari-chips');
            if (!wrap || e.target.closest('a, button, input')) return;
            var input = wrap.querySelector('input');
            if (input) input.focus();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Backspace' || e.target.tagName !== 'INPUT' || e.target.value !== '') return;
            var wrap = e.target.closest('.cari-chips');
            if (!wrap) return;
            var chips = wrap.querySelectorAll('.fchip');
            if (!chips.length) return;
            e.preventDefault();
            chips[chips.length - 1].click();
        });
        // BI.2 panel filter: tutup lewat klik di luar, tombol Tutup, atau Esc
        document.addEventListener('click', function (e) {
            document.querySelectorAll('details.fpanel[open]').forEach(function (d) {
                if (e.target.closest('[data-fpanel-tutup]') || !d.querySelector('.fpanel-isi').contains(e.target) && !d.querySelector('summary').contains(e.target)) d.open = false;
            });
        });
        document.addEventListener('keydown', function (e) {
            var d = e.key === 'Escape' && !document.querySelector('dialog[open]') && document.querySelector('details.fpanel[open]');
            if (d) { d.open = false; d.querySelector('summary').focus(); }
        });
        // Tutup dialog modal-proyek-dialog saat klik backdrop
        document.addEventListener('click', function (e) {
            if (e.target.tagName === 'DIALOG' && e.target.classList.contains('modal-proyek-dialog')) {
                e.target.close();
            }
        });
    }());
    // BJ.1 input tag bebas (partials/tag-input): Enter/koma = chip; panel saran (per grup + tag lain dari DB) muncul saat fokus, tersaring sesuai ketikan.
    (function () {
        var timer, seq = 0;
        var norm = function (s) { return s.trim().replace(/^#+/, '').replace(/\s+/g, ' ').trim().slice(0, 30).trim(); };
        var nama = function (w) { return Array.prototype.map.call(w.querySelectorAll('.tag-input-box input[type=hidden]'), function (i) { return i.value.toLowerCase(); }); };
        var field = function (w) { return w.querySelector('.tag-input-field'); };
        function segarkan(w) {
            var ada = nama(w);
            w.querySelectorAll('[data-tag-saran]').forEach(function (b) { b.setAttribute('aria-pressed', ada.indexOf(b.dataset.tagSaran.toLowerCase()) > -1); });
            w.querySelector('[data-tag-hitung]').textContent = ada.length;
        }
        function tambah(w, n) {
            n = norm(n);
            if (!n || nama(w).indexOf(n.toLowerCase()) > -1) return;
            if (nama(w).length >= +w.dataset.max) return alert('Maksimal ' + w.dataset.max + ' tag.');
            var chip = document.createElement('span'), inp = document.createElement('input'), b = document.createElement('button');
            chip.className = 'tag-input-chip';
            inp.type = 'hidden'; inp.name = w.dataset.name; inp.value = n;
            b.type = 'button'; b.setAttribute('data-tag-hapus', ''); b.setAttribute('aria-label', 'Hapus tag ' + n); b.innerHTML = '<i class="ti ti-x" aria-hidden="true"></i>';
            chip.append('#' + n, inp, b);
            field(w).before(chip);
            segarkan(w);
        }
        function hapus(w, n) {
            w.querySelectorAll('.tag-input-box input[type=hidden]').forEach(function (i) { if (i.value.toLowerCase() === n.toLowerCase()) i.parentNode.remove(); });
            segarkan(w);
        }
        function saring(w) {
            var q = norm(field(w).value).toLowerCase(), panel = w.querySelector('.tag-panel'), lain = panel.querySelector('[data-tag-lain]');
            var bawaan = [];
            panel.querySelectorAll('.tag-panel-grup:not([data-tag-lain])').forEach(function (g) {
                var ada = false;
                g.querySelectorAll('[data-tag-saran]').forEach(function (b) {
                    bawaan.push(b.dataset.tagSaran.toLowerCase());
                    b.hidden = q && b.dataset.tagSaran.toLowerCase().indexOf(q) < 0;
                    ada = ada || !b.hidden;
                });
                g.hidden = !ada;
            });
            var isi = lain.querySelector('.tag-chips');
            clearTimeout(timer);
            if (!q) { isi.replaceChildren(); lain.hidden = true; kosong(); return; }
            timer = setTimeout(function () {
                fetch(w.dataset.cari + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (daftar) {
                    var ada = nama(w);
                    isi.replaceChildren.apply(isi, daftar.filter(function (n) { return bawaan.indexOf(n.toLowerCase()) < 0; }).map(function (n) {
                        var b = document.createElement('button');
                        b.type = 'button'; b.className = 'tag-chip'; b.dataset.tagSaran = n; b.textContent = '#' + n;
                        b.setAttribute('aria-pressed', ada.indexOf(n.toLowerCase()) > -1);
                        return b;
                    }));
                    lain.hidden = !isi.children.length;
                    kosong();
                }).catch(function () {});
            }, 200);
            kosong();
            function kosong() { panel.querySelector('.tag-panel-kosong').hidden = !!panel.querySelector('.tag-panel-grup:not([hidden])'); }
        }
        function buka(w) {
            var f = field(w), panel = w.querySelector('.tag-panel');
            if (document.querySelectorAll('[id="' + panel.id + '"]').length > 1) { panel.id = 'tagp-js' + (++seq); f.setAttribute('aria-controls', panel.id); }
            if (!panel.hidden) return;
            panel.hidden = false; f.setAttribute('aria-expanded', 'true');
            saring(w);
        }
        function tutup(w) {
            var panel = w && w.querySelector('.tag-panel');
            if (!panel || panel.hidden) return;
            panel.hidden = true; field(w).setAttribute('aria-expanded', 'false');
        }
        document.addEventListener('focusin', function (e) { if (e.target.matches('.tag-input-field')) buka(e.target.closest('[data-tag-input]')); });
        document.addEventListener('focusout', function (e) {
            var w = e.target.closest && e.target.closest('[data-tag-input]');
            if (w && !(e.relatedTarget && w.contains(e.relatedTarget))) tutup(w);
        });
        // tap chip di panel: jangan ambil fokus dari input, biar panel tetap terbuka
        document.addEventListener('pointerdown', function (e) {
            if (e.target.closest('.tag-panel')) e.preventDefault();
            document.querySelectorAll('[data-tag-input]').forEach(function (w) { if (!w.contains(e.target)) tutup(w); });
        });
        document.addEventListener('keydown', function (e) {
            if (!e.target.matches('.tag-input-field')) return;
            var w = e.target.closest('[data-tag-input]');
            if (e.key === 'Escape') { if (!w.querySelector('.tag-panel').hidden) { e.preventDefault(); e.stopPropagation(); tutup(w); } }
            else if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); tambah(w, e.target.value); e.target.value = ''; saring(w); }
            else if (e.key === 'Backspace' && !e.target.value) { var c = w.querySelectorAll('.tag-input-chip'); if (c.length) { c[c.length - 1].remove(); segarkan(w); } }
        }, true);
        document.addEventListener('input', function (e) {
            var f = e.target;
            if (!f.matches('.tag-input-field')) return;
            var w = f.closest('[data-tag-input]');
            if (f.value.indexOf(',') > -1) { var p = f.value.split(','); f.value = p.pop(); p.forEach(function (n) { tambah(w, n); }); }
            buka(w);
            saring(w);
        });
        document.addEventListener('click', function (e) {
            var b = e.target.closest('[data-tag-hapus], [data-tag-saran]');
            var w = b && b.closest('[data-tag-input]');
            if (!w) return;
            if (b.hasAttribute('data-tag-hapus')) { b.parentNode.remove(); segarkan(w); return; }
            if (b.getAttribute('aria-pressed') === 'true') hapus(w, b.dataset.tagSaran);
            else { tambah(w, b.dataset.tagSaran); if (field(w).value) { field(w).value = ''; saring(w); } }
        });
        document.addEventListener('submit', function (e) {
            e.target.querySelectorAll('.tag-input-field').forEach(function (f) { if (f.value.trim()) { tambah(f.closest('[data-tag-input]'), f.value); f.value = ''; } });
        }, true);
    }());

    // Dashboard Stat Card Popover: interaksi onclick (pop-up persistent) & hover
    (function () {
        function initDashPopovers() {
            document.querySelectorAll('.dash-stat-card').forEach(function (card) {
                var popover = card.querySelector('.dash-hover-popover');
                if (!popover) return;
                if (!popover.querySelector('.dash-popover-close')) {
                    var header = popover.querySelector('.dash-popover-header');
                    var closeBtn = document.createElement('button');
                    closeBtn.type = 'button';
                    closeBtn.className = 'dash-popover-close';
                    closeBtn.setAttribute('aria-label', 'Tutup');
                    closeBtn.innerHTML = '<i class="ti ti-x"></i>';
                    if (header) {
                        header.appendChild(closeBtn);
                    } else {
                        var firstEl = popover.firstElementChild;
                        var titleText = firstEl ? firstEl.textContent : 'Rincian Statistik';
                        var newHeader = document.createElement('div');
                        newHeader.className = 'dash-popover-header';
                        newHeader.innerHTML = '<span class="dash-popover-title">' + titleText + '</span>';
                        newHeader.appendChild(closeBtn);
                        if (firstEl) firstEl.remove();
                        popover.insertBefore(newHeader, popover.firstChild);
                    }
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initDashPopovers);
        } else {
            initDashPopovers();
        }

        document.addEventListener('click', function (e) {
            var closeBtn = e.target.closest('.dash-popover-close');
            if (closeBtn) {
                e.stopPropagation();
                var card = closeBtn.closest('.dash-stat-card');
                if (card) {
                    card.classList.remove('is-open');
                    card.classList.add('is-closed');
                }
                return;
            }

            // Izinkan klik link atau button di dalam popover
            if (e.target.closest('.dash-hover-popover a, .dash-hover-popover button')) {
                return;
            }

            // Jika klik di dalam isi popover (misal select text), jangan toggle
            if (e.target.closest('.dash-hover-popover')) {
                return;
            }

            var card = e.target.closest('.dash-stat-card');
            if (card && card.querySelector('.dash-hover-popover')) {
                var isOpen = card.classList.contains('is-open');
                document.querySelectorAll('.dash-stat-card.is-open').forEach(function (c) {
                    if (c !== card) {
                        c.classList.remove('is-open');
                        c.classList.add('is-closed');
                    }
                });
                if (isOpen) {
                    card.classList.remove('is-open');
                    card.classList.add('is-closed');
                } else {
                    card.classList.remove('is-closed');
                    card.classList.add('is-open');
                }
                return;
            }

            // Klik di luar kartu menutup semua popover yang sedang terkunci/terbuka
            document.querySelectorAll('.dash-stat-card.is-open').forEach(function (c) {
                c.classList.remove('is-open');
                c.classList.add('is-closed');
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.dash-stat-card.is-open').forEach(function (c) {
                    c.classList.remove('is-open');
                });
            }
        });
    }());
    </script>
    @stack('scripts')
    @include('partials.motion-ui')
    <script>
        if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
            navigator.serviceWorker.register('/sw.js').then(function () {
                var userId = @json(auth()->id());
                if (userId && navigator.serviceWorker.controller) navigator.serviceWorker.controller.postMessage({ type: 'IDENTIFY', userId: userId });
                navigator.serviceWorker.addEventListener('controllerchange', function () {
                    if (userId && navigator.serviceWorker.controller) navigator.serviceWorker.controller.postMessage({ type: 'IDENTIFY', userId: userId });
                });
                document.addEventListener('click', function (event) {
                    var link = event.target.closest('a[href]');
                    if (link && /\/logout\/?$/.test(new URL(link.href, location.href).pathname) && userId && navigator.serviceWorker.controller) navigator.serviceWorker.controller.postMessage({ type: 'LOGOUT', userId: userId });
                }, true);
                document.querySelectorAll('form').forEach(function (form) {
                    form.addEventListener('submit', function () {
                        if (form.method === 'post' && userId && /\/logout\/?$/.test(new URL(form.action, location.href).pathname) && navigator.serviceWorker.controller) navigator.serviceWorker.controller.postMessage({ type: 'LOGOUT', userId: userId });
                    }, true);
                });
            });
        }
    </script>
    <script>
    (function () {
        var sidebar = document.getElementById('app-sidebar');
        if (!sidebar) return;
        var kunci = 'sicasti-sidebar-state-' + {{ auth()->id() ?? 0 }};
        var tersimpan = {};
        try { tersimpan = JSON.parse(localStorage.getItem(kunci) || '{}'); } catch (e) {}
        sidebar.querySelectorAll('details.sidebar-dropdown').forEach(function (d, i) {
            var nama = (d.querySelector('summary') ? d.querySelector('summary').textContent.trim() : '') || String(i);
            if (Object.prototype.hasOwnProperty.call(tersimpan, nama) && !d.querySelector('.active')) {
                d.open = !!tersimpan[nama];
            }
            d.addEventListener('toggle', function () {
                tersimpan[nama] = d.open;
                try { localStorage.setItem(kunci, JSON.stringify(tersimpan)); } catch (e) {}
            });
        });
        var aktif = sidebar.querySelector('.sidebar-link.active');
        if (aktif) aktif.scrollIntoView({ block: 'center' });
    })();
    </script>
</body>
</html>
