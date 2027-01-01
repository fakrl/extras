<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <script>try { document.documentElement.setAttribute('data-theme', localStorage.getItem('jbtb-theme-v2') || 'light'); } catch (e) {}</script>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="dark light">
    <meta name="theme-color" content="#0F6B73" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#131110" media="(prefers-color-scheme: dark)">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon-180.png') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon.svg') }}">
    <link rel="icon" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}" type="image/png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="icon" href="{{ asset('images/brand/favicon.png') }}" type="image/png">
    <title>{{ config('brand.name') }} · Sistem Casting Extras & Talent Jakarta</title>
    <link rel="canonical" href="{{ url('/') }}">
    @include('partials.og-meta', [
        'noindex' => false,
        'ogTitle' => config('brand.name').' · Sistem Casting Extras & Talent Jakarta',
        'ogDesc' => 'Daftar jadi extras, lamar casting yang sedang buka, kontrak dan honor tercatat jelas di satu tempat di '.config('brand.name').'.',
        'ogImage' => asset('images/og/default-1200x630.jpg'),
    ])

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@@tabler/icons-webfont@3.48.0/dist/tabler-icons.min.css">
    @include('partials.theme-style')
    @include('partials.brand-tokens')
    <style>
        /* ── Palet Warna Homepage (AK.7) ── */
        :root[data-theme="dark"] {
            --hp-bg:       #131110;
            --hp-fg:       #F2EEE6;
            --hp-muted:    #A39B8E;
            --hp-accent:   #5CC3CB;
            --hp-accent-on:#07282B;
            --hp-line:     rgba(242, 238, 230, 0.13);
            --hp-card:     #1B1816;
        }
        :root[data-theme="light"] {
            --hp-bg:       #F7F4EE;
            --hp-fg:       #1A1714;
            --hp-muted:    #6A6459;
            --hp-accent:   #0F6B73;
            --hp-accent-on:#FFFFFF;
            --hp-line:     rgba(26, 23, 20, 0.14);
            --hp-card:     #FFFDF8;
        }

        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; font-family: 'Plus Jakarta Sans', sans-serif; background: var(--hp-bg); color: var(--hp-fg); overflow-x: clip; }

        a:focus-visible, button:focus-visible, summary:focus-visible { outline: 2px solid var(--hp-accent); outline-offset: 2px; }

        .film-strip-divider {
            height: 18px;
            background: repeating-linear-gradient(90deg, var(--hp-card) 0 14px, transparent 14px 28px), var(--hp-line);
            background-position: center;
            background-size: 28px 10px, 100% 2px;
            background-repeat: repeat-x, no-repeat;
            opacity: 0.6;
        }

        .section-eyebrow {
            display: block; font-size: var(--fs-xs); font-weight: 700; letter-spacing: 3px;
            text-transform: uppercase; color: var(--hp-accent); margin-bottom: 10px;
        }

        /* ── Navbar: lihat partials/pill-nav.blade.php untuk pill mengambang + dropdown mobile ── */
        .theme-toggle-btn { width: 44px; height: 44px; border-radius: 50%; border: none; cursor: pointer; background: var(--hp-card); color: var(--hp-muted); display: flex; align-items: center; justify-content: center; font-size: 15px; }
        .theme-toggle-float {
            position: fixed; z-index: 100; bottom: 28px; right: 28px; width: 48px; height: 48px;
            background: color-mix(in srgb, var(--hp-card) 85%, transparent); border: 1px solid var(--hp-line);
            backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); font-size: 17px;
        }
        @media (max-width: 768px) {
            .theme-toggle-float { right: 0.75rem; bottom: calc(1.5rem + env(safe-area-inset-bottom)); width: 42px; height: 42px; font-size: 15px; }
        }
        .avatar-badge { width: 44px; height: 44px; border-radius: 50%; border: none; cursor: pointer; background: var(--hp-accent); color: var(--hp-accent-on); font-size: var(--fs-xs); font-weight: 700; display: flex; align-items: center; justify-content: center; }
        .avatar-badge-img { object-fit: cover; padding: 0; }
        .navbar-user-menu { position: relative; list-style: none; }
        .navbar-user-menu > summary { list-style: none; cursor: pointer; }
        .navbar-user-menu > summary::-webkit-details-marker { display: none; }
        .navbar-user-menu-dropdown { display: none; position: absolute; right: 0; top: calc(100% + 8px); z-index: 200; background: var(--hp-card); border: 1px solid var(--hp-line); border-radius: 10px; min-width: 160px; padding: 6px; box-shadow: 0 4px 16px rgba(0,0,0,0.25); }
        .navbar-user-menu[open] .navbar-user-menu-dropdown { display: block; }
        .navbar-user-menu-dropdown a, .navbar-user-menu-dropdown button { display: flex; align-items: center; gap: 8px; width: 100%; padding: 0 12px; min-height: 44px; border-radius: 7px; font-size: 13.5px; font-weight: 500; color: var(--hp-fg); text-decoration: none; background: none; border: none; cursor: pointer; }
        .navbar-user-menu-dropdown a:hover, .navbar-user-menu-dropdown button:hover { background: var(--hp-bg); }
        .btn-brand { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 0 20px; border-radius: 8px; font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer; background: var(--hp-accent); color: var(--hp-accent-on); border: none; }
        .btn-brand:hover { filter: brightness(1.08); }
        .btn-outline { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 0 20px; border-radius: 8px; font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer; background: transparent; color: var(--hp-fg); border: 1px solid var(--hp-line); }
        .btn-outline:hover { background: var(--hp-card); }

        /* ── Hero (AK.1 + AK.6 + Stitch 2-Kolom Hybrid) ── */
        .hero {
            position: relative; overflow: hidden;
            border-top: 1px solid var(--hp-accent);
            min-height: 560px;
            display: flex; align-items: center;
            background: var(--hp-bg);
            background-image:
                linear-gradient(180deg,
                    color-mix(in srgb, var(--hp-bg) 96%, transparent) 0%,
                    var(--hp-bg) 100%),
                radial-gradient(ellipse at 50% -20%, color-mix(in srgb, var(--hp-accent) 12%, transparent), transparent 70%);
        }
        .hero-inner { position: relative; z-index: 2; max-width: 1140px; margin: 0 auto; width: 100%; padding: 64px 32px 56px; }
        .hero::before {
            content: ""; position: absolute; inset: 0; z-index: 0; pointer-events: none;
            background-image: linear-gradient(90deg, color-mix(in srgb, var(--hp-bg) 98%, transparent) 0%, color-mix(in srgb, var(--hp-bg) 84%, transparent) 56%, color-mix(in srgb, var(--hp-bg) 48%, transparent) 100%), var(--hero-roster-image, none);
            background-position: center, right center; background-size: cover; opacity: .34;
        }
        .hero-headline {
            font-family: var(--font-editorial, 'Newsreader', Georgia, 'Times New Roman', serif);
            font-size: clamp(2.5rem, 5.2vw, 4.2rem);
            line-height: 1.08;
            letter-spacing: -0.03em;
            font-weight: 500;
            margin: 0 0 16px;
            color: var(--hp-fg);
        }
        .hero-headline em {
            font-style: italic;
            color: var(--hp-accent);
        }
        .hero-h-indent { display: inline-block; margin-left: 10vw; }
        .hero-h-italic { font-style: italic; color: var(--hp-muted); }
        .hero-h-accent { color: var(--hp-accent); }
        .lp-hero-jobs { max-width: 560px; margin-top: 24px; border-top: 1px solid var(--hp-line); }
        .lp-hero-jobs-head { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; padding: 12px 0 4px; }
        .lp-hero-jobs-head strong { color: var(--hp-fg); font-size: 13px; }
        .lp-hero-jobs-head a { color: var(--hp-accent); font-size: 13px; font-weight: 700; text-decoration: none; }
        .lp-hero-job { display: flex; align-items: center; justify-content: space-between; gap: 14px; min-height: 54px; border-bottom: 1px solid var(--hp-line); color: var(--hp-fg); text-decoration: none; }
        .lp-hero-job span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .lp-hero-job i { flex: 0 0 auto; color: var(--hp-accent); }
        .lp-hero-job:hover span { text-decoration: underline; text-underline-offset: 3px; }
        .lp-hero-greeting { display: block; color: var(--hp-accent); font-size: .38em; line-height: 1.1; letter-spacing: .01em; margin-bottom: .2em; }
        .cast-info-button { display: inline-grid; place-items: center; width: 34px; height: 34px; flex: 0 0 auto; border: 1px solid var(--hp-line); border-radius: 50%; background: var(--hp-card); color: var(--hp-accent); font: inherit; font-weight: 800; cursor: pointer; }
        .cast-info-note { max-width: 360px; margin: 10px 0 0 auto; padding: 12px 15px; border: 1px solid var(--hp-line); border-radius: 14px; background: var(--hp-card); color: var(--hp-muted); font-size: 13px; line-height: 1.55; box-shadow: 0 12px 32px rgba(20,45,43,.1); }
        .cast-info-note[hidden] { display: none; }
        .cast-info-button:hover + .cast-info-note, .cast-info-button:focus-visible + .cast-info-note { display: block; }
        @media (max-width: 767px) {
            .hero { min-height: 480px; }
            .hero-inner { padding: 48px 20px 40px; }
            .hero-headline { font-size: clamp(2.1rem, 7.8vw, 3rem); }
            .hero::before { background-image: radial-gradient(ellipse at 75% 20%, color-mix(in srgb, var(--hp-accent) 18%, transparent), transparent 68%); opacity: 1; }
        }

        .hp-sec-head { max-width: 1080px; margin: 0 auto; padding-inline: 5%; display: flex; justify-content: space-between; align-items: flex-end; gap: 16px 24px; flex-wrap: wrap; }
        .hp-sec-title { font-family: var(--font-editorial, 'Newsreader', Georgia, 'Times New Roman', serif); font-weight: 400; letter-spacing: -0.04em; margin: 0; color: var(--hp-fg); }
        .hp-sec-note { font-size: 12px; letter-spacing: 0.16em; text-transform: uppercase; color: var(--hp-muted); }

        /* ── Cast (BH.2/BH.4): grid 6 kartu acak + chip filter kategori, tanpa carousel ── */
        .cast-section { padding-block: 46px; border-top: 1px solid var(--hp-line); }
        .cast-chips { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 18px; }
        .cast-filter { position: relative; flex: 0 0 auto; }
        .cast-filter summary { list-style: none; display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 999px; border: 1px solid var(--border); background: var(--card); color: var(--fg); font-size: 13px; font-weight: 600; cursor: pointer; white-space: nowrap; }
        .cast-filter summary::-webkit-details-marker { display: none; }
        .cast-filter[open] summary { border-color: var(--primary); color: var(--primary); }
        .cast-filter-menu { position: absolute; top: calc(100% + 6px); left: 0; z-index: 20; display: flex; flex-direction: column; gap: 2px; padding: 6px; border-radius: 14px; border: 1px solid var(--border); background: var(--card); box-shadow: var(--md-shadow-ambient, 0 8px 24px rgba(0,0,0,.12)); min-width: 180px; max-height: 280px; overflow-y: auto; }
        .cast-filter-group-label { display: block; padding: 8px 12px 2px; font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: var(--muted-fg); }
        .cast-chip { display: flex; align-items: center; min-height: 44px; padding: 8px 12px; border-radius: 8px; border: none; background: none; color: var(--fg); font-size: 13px; font-weight: 600; text-decoration: none; white-space: nowrap; }
        .cast-chip:hover { background: var(--accent-soft); }
        .cast-chip.is-active { background: var(--primary); color: var(--on-primary); }
        .cast-shuffle { flex: 0 0 auto; margin-left: auto; display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 999px; border: 1px solid var(--border); background: var(--card); color: var(--fg); font-size: 13px; font-weight: 600; cursor: pointer; }
        .cast-shuffle:hover { border-color: var(--primary); color: var(--primary); }
        .cast-section #cast-fragment { max-width: 1180px; margin-inline: auto; padding-inline: 5%; }
        .cast-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 16px; }
        .cast-card { display: block; color: inherit; text-decoration: none; }
        .cast-card:focus-visible { outline: 2px solid var(--hp-accent); outline-offset: 4px; }
        .cast-photo-wrap { aspect-ratio: 3 / 4; overflow: hidden; position: relative; border-radius: 24px; background: linear-gradient(110deg, var(--hp-card) 40%, var(--hp-line) 50%, var(--hp-card) 60%); background-size: 200% 100%; animation: foto-skeleton 1.4s ease-in-out infinite; }
        @keyframes foto-skeleton { from { background-position: 120% 0; } to { background-position: -80% 0; } }
        @media (prefers-reduced-motion: reduce) { .cast-photo-wrap { animation: none; } }
        .cast-photo { width: 100%; height: 100%; object-fit: cover; display: block; }
        .lp-collage-img { transition: opacity .45s ease; }
        .lp-collage-img.is-rotating { opacity: 0; }
        @media (prefers-reduced-motion: reduce) { .lp-collage-img { transition: none; } }
        .cast-featured-label { position: absolute; top: 10px; left: 10px; z-index: 1; display: inline-flex; align-items: center; min-height: 30px; padding: 0 10px; border-radius: 999px; background: var(--hp-accent); color: var(--hp-accent-on); font-size: 12px; font-weight: 700; }
        .cast-name { font-family: var(--font-editorial, 'Newsreader', Georgia, 'Times New Roman', serif); font-size: 1.1rem; letter-spacing: -0.03em; margin-top: 12px; color: var(--hp-fg); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .cast-tags { display: flex; gap: 6px; margin-top: 6px; flex-wrap: wrap; }
        .cast-tag-pill { padding: 3px 10px; border-radius: 999px; background: var(--accent-soft); color: var(--on-accent-soft); font-size: 11px; font-weight: 700; }
        .cast-empty { text-align: center; padding: 40px 0; color: var(--muted-fg); }
        .cast-empty a { color: var(--primary); font-weight: 700; }
        @media (max-width: 1023px) { .cast-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 599px) { .cast-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; } }

        .section-title { font-size: 18px; font-weight: 700; margin: 0 0 16px; color: var(--hp-fg); }
        .section-body { font-size: 14px; color: var(--hp-muted); line-height: 1.75; margin: 0; }

        /* ── Cara Kerja (CK.2.3 + Stitch 3-Langkah) ── */
        .services-section { padding-block: 46px; border-top: 1px solid var(--hp-line); }
        .services-inner { max-width: 1080px; margin: 0 auto; padding-inline: 5%; }
        .services-split-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; flex-wrap: wrap; margin-bottom: 26px; }
        .services-left-title { font-family: var(--font-editorial, 'Newsreader', Georgia, 'Times New Roman', serif); font-weight: 400; letter-spacing: -0.02em; margin: 8px 0 0; color: var(--hp-fg); }
        .services-list { border-top: 1px solid var(--hp-line); }
        .services-item { display: flex; gap: 20px; align-items: flex-start; padding: 20px 0; border-bottom: 1px solid var(--hp-line); }
        .services-num { font-family: var(--font-editorial, 'Newsreader', Georgia, 'Times New Roman', serif); font-size: 13px; color: var(--hp-muted); flex-shrink: 0; padding-top: 2px; letter-spacing: 1px; min-width: 28px; }
        .services-body p { font-size: 13.5px; color: var(--hp-muted); margin: 0; line-height: 1.65; }

        /* ── Lowongan list ala loker & kartu editorial (AK.9 + Stitch) ── */
        .lowongan-section { padding-block: 46px; border-top: 1px solid var(--hp-line); }
        .lowongan-inner { max-width: 1080px; margin: 0 auto; padding-inline: 5%; }
        .lowongan-list { display: flex; flex-direction: column; border-top: 1px solid var(--hp-line); margin-top: 2.5rem; }
        .lowongan-item { border-bottom: 1px dashed var(--hp-line); }
        .lowongan-summary {
            display: flex; align-items: center; gap: 16px;
            padding: 18px 0; cursor: pointer; list-style: none;
        }
        .lowongan-summary::-webkit-details-marker { display: none; }
        .lowongan-summary::marker { display: none; }
        .lowongan-thumb {
            width: 56px; height: 56px; border-radius: 10px; overflow: hidden;
            flex-shrink: 0; display: flex; align-items: center; justify-content: center;
            background: color-mix(in srgb, var(--hp-accent) 18%, var(--hp-card));
        }
        .lowongan-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .lowongan-thumb-mono { font-size: 22px; font-weight: 700; color: var(--hp-accent); line-height: 1; }
        .lowongan-summary-info { flex: 1; min-width: 0; }
        .lowongan-summary-title { font-size: 15px; font-weight: 600; color: var(--hp-fg); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .lowongan-summary-meta { font-size: 12.5px; color: var(--hp-muted); margin-top: 3px; }
        .lowongan-summary-badges { display: flex; gap: 6px; align-items: center; flex-shrink: 0; }
        .badge-dibuka { display: inline-block; font-size: var(--fs-xs); font-weight: 700; letter-spacing: 0.5px; background: var(--hp-accent); color: var(--hp-accent-on); padding: 2px 8px; border-radius: 3px; }
        .lowongan-summary-badges .badge-urgent { padding: 2px 8px; border-radius: 3px; letter-spacing: 0.5px; }
        .lowongan-chevron { font-size: 18px; color: var(--hp-muted); flex-shrink: 0; transition: transform .2s; line-height: 1; }
        .lowongan-item[open] { border-left: 3px solid var(--hp-accent); background: color-mix(in srgb, var(--hp-accent) 8%, transparent); padding-left: 10px; margin-left: -13px; }
        .lowongan-item[open] .lowongan-chevron { transform: rotate(45deg); }
        .lowongan-item[open] .lowongan-summary-title { font-weight: 700; }
        @media (prefers-reduced-motion: reduce) { .lowongan-chevron { transition: none; } }
        /* CU.8: HP - judul baris sendiri (penuh, tidak terjepit badge), badge baris
           kedua, deadline baris ketiga (lewat grid, thumb span 3 baris di kiri). */
        @media (max-width: 767px) {
            .lowongan-summary {
                display: grid;
                grid-template-columns: 56px 1fr auto;
                grid-template-areas: "thumb title chevron" "thumb badges badges" "thumb meta meta";
                column-gap: 16px; row-gap: 4px;
            }
            .lowongan-thumb { grid-area: thumb; }
            .lowongan-summary-info { display: contents; }
            .lowongan-summary-title { grid-area: title; }
            .lowongan-chevron { grid-area: chevron; }
            .lowongan-summary-badges { grid-area: badges; justify-self: start; }
            .lowongan-summary-meta { grid-area: meta; margin-top: 0; }
        }
        .lowongan-detail { padding: 4px 0 20px 72px; display: flex; flex-direction: column; gap: 12px; }
        .lowongan-roles { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 6px; }
        .lowongan-roles li { font-size: 13px; color: var(--hp-muted); display: flex; justify-content: space-between; gap: 8px; }
        .lowongan-empty { text-align: center; color: var(--hp-muted); font-size: 14px; padding: 40px; border: 1px dashed var(--hp-line); border-radius: 12px; margin-top: 2.5rem; }

        /* ── Kontak (AK.10) ── */
        .contact-section { padding-block: 46px; border-top: 1px solid var(--hp-line); }
        .contact-inner { max-width: 1080px; margin: 0 auto; padding-inline: 5%; display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 2fr); gap: 56px; align-items: start; }
        .contact-left-title { font-family: var(--font-editorial, 'Newsreader', Georgia, 'Times New Roman', serif); font-weight: 400; letter-spacing: -0.02em; margin: 8px 0 0; color: var(--hp-fg); }
        .contact-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 32px 40px; }
        .contact-block strong { display: block; font-size: var(--fs-xs); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: var(--hp-muted); margin-bottom: 8px; }
        .contact-block p { font-size: 14px; color: var(--hp-fg); margin: 0; line-height: 1.6; }
        .contact-block a { font-size: 14px; color: var(--hp-fg); text-decoration: none; border-bottom: 1px solid var(--hp-line); }
        .contact-block a:hover { color: var(--hp-accent); border-color: var(--hp-accent); }

        /* ── Portofolio (BH.3) ── */
        .porto-section { padding-block: 46px; border-top: 1px solid var(--hp-line); overflow: hidden; }
        .porto-card { flex: 0 0 380px; margin: 0; }
        .porto-static-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 380px)); gap: 24px; max-width: 1080px; margin: 24px auto 0; padding-inline: 5%; }
        .porto-static-grid .porto-card { min-width: 0; }
        .porto-img { aspect-ratio: 3 / 4; overflow: hidden; border-radius: 24px; position: relative; background: linear-gradient(135deg, color-mix(in srgb, var(--hp-accent) 35%, var(--hp-card)), var(--hp-card) 70%); transition: box-shadow .3s ease; }
        .porto-card:hover .porto-img { box-shadow: 0 10px 24px rgba(0, 0, 0, 0.25); }
        .porto-img img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .4s cubic-bezier(0.2, 0, 0, 1), filter .3s ease; }
        .porto-card:hover .porto-img img { transform: scale(1.06); filter: brightness(1.04); }
        .porto-img .ti { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 44px; color: var(--hp-muted); }
        .porto-title { font-family: var(--font-editorial, 'Newsreader', Georgia, 'Times New Roman', serif); font-size: 1.5rem; font-weight: 400; letter-spacing: -0.03em; line-height: 1.15; margin: 16px 0 0; color: var(--hp-fg); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .porto-sub { margin-top: 6px; font-size: 12px; letter-spacing: 0.14em; text-transform: uppercase; color: var(--hp-muted); }
        @media (prefers-reduced-motion: reduce) { .porto-img img { transition: none; } .porto-card:hover .porto-img img { transform: none; } }
        @media (max-width: 767px) {
            .porto-card { flex-basis: 280px; }
            .hp-hero-visual .lp-collage-item:nth-child(n+3) { display: none; }
        }
        @media (prefers-reduced-motion: reduce) {
            .porto-img, .porto-img img { transition: none; }
            .porto-card:hover .porto-img { box-shadow: none; }
            .porto-card:hover .porto-img img { transform: none; filter: none; }
        }

        .cta-row { display: flex; gap: 12px; flex-wrap: wrap; }

        /* ── Responsive ── */
        @media (max-width: 768px) {
            .cast-section, .services-section, .lowongan-section, .porto-section, .contact-section { padding-block: 36px; }
            .services-inner { grid-template-columns: 1fr; gap: 28px; }
            .contact-inner { grid-template-columns: 1fr; gap: 32px; }
            .contact-grid { grid-template-columns: 1fr; gap: 24px; }
        }
    </style>
    @include('partials.landing-sections-style')
</head>
<body id="atas">
    @include('partials.pill-nav', ['page' => 'home', 'landingSections' => $landingSections])

    <button type="button" class="theme-toggle-btn theme-toggle-float" id="theme-toggle" aria-label="Ganti tema" aria-pressed="false">
        <i class="ti ti-moon" id="theme-icon"></i>
    </button>

    <main>
    {{-- Hero 2-Kolom (Faktual, Bahasa Sehari-hari, Foto Roster Nyata) --}}
    @if ($landingSections['hero'] ?? true)
    @php
        $heroRosterPhoto = $castExtras->first();
        $heroRosterPhotoUrl = $heroRosterPhoto ? route('public.extras.foto', $heroRosterPhoto->share_token).'?thumb=1' : null;
        $heroRosterPhotoUrls = $castExtras->map(fn ($profile) => route('public.extras.foto', $profile->share_token).'?thumb=1')->values()->all();
    @endphp
    <div class="hero" id="beranda" @if ($heroRosterPhotoUrl) style="--hero-roster-image: url('{{ e($heroRosterPhotoUrl) }}')" @endif>
        <div class="hero-inner">
            <div class="lp-hero-grid{{ $castExtras->isEmpty() ? ' lp-hero-grid-no-photos' : '' }}">
                <div>
                    <span class="hp-eyebrow-pill"><span class="dot" aria-hidden="true"></span>{{ $landingCopy['hero_eyebrow'] }}</span>
                    @php
                        $heroTitleRaw = $landingCopy['hero_title'];
                        $heroTitleHtml = preg_replace('/\*(.+?)\*/', '<span class="hp-accent-serif">$1</span>', e($heroTitleRaw));
                    @endphp
                    <h1 class="lp-hero-title"><span class="lp-hero-greeting" data-auth-greeting>Selamat datang</span>{!! $heroTitleHtml !!}</h1>
                    <p class="lp-hero-desc">
                        {{ $landingCopy['hero_description'] }}
                    </p>
                    @if ($totalCastingDibuka > 0)
                        <div class="hp-hero-float" style="position:static;margin-top:18px;display:inline-flex;flex-direction:column;gap:2px;">
                            <strong>Sedang dibuka {{ $totalCastingDibuka }} casting, {{ $totalPeranDibuka }} peran</strong>
                            @if ($rentangDeadline)
                                <span>Batas daftar {{ $rentangDeadline }}</span>
                            @endif
                        </div>
                    @endif
                </div>

                @if ($castExtras->isNotEmpty())
                    <div class="hp-hero-visual" aria-hidden="true">
                        <span class="orb orb-a"></span>
                        <span class="orb orb-b"></span>
                        <div class="lp-hero-collage" data-motion-stagger="hero-roster" data-roster-photos="{{ e(json_encode($heroRosterPhotoUrls)) }}">
                            @foreach ($castExtras->take(3) as $ex)
                                <div class="lp-collage-item" data-motion-stagger-item>
                                    <img src="{{ route('public.extras.foto', $ex->share_token) . '?thumb=1' }}" alt="" class="lp-collage-img" loading="{{ $loop->first ? 'eager' : 'lazy' }}" width="300" height="400">
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
    @endif

    @if ($totalCastingDibuka > 0 || $totalPeranDibuka > 0 || $totalTalentTerdaftar > 0 || $proyekTerbuka->isNotEmpty())
    <section class="landing-signal-section" aria-labelledby="landing-signal-title">
        @if ($totalCastingDibuka > 0 || $totalPeranDibuka > 0 || $totalTalentTerdaftar > 0)
            <div class="landing-signal-stats">
                <h2 class="hp-stat-heading" id="landing-signal-title">{{ $landingCopy['stats_title'] }}</h2>
                <div class="hp-stats">
                    @if ($totalCastingDibuka > 0)<div><span class="hp-stat-num" data-motion-roll>{{ $totalCastingDibuka }}</span><span class="hp-stat-label">Casting dibuka</span></div>@endif
                    @if ($totalPeranDibuka > 0)<div><span class="hp-stat-num" data-motion-roll>{{ $totalPeranDibuka }}</span><span class="hp-stat-label">Peran dibuka</span></div>@endif
                    @if (($totalKuotaDibutuhkan ?? 0) > 0)<div><span class="hp-stat-num" data-motion-roll>{{ $totalKuotaDibutuhkan }}</span><span class="hp-stat-label">Kuota talent dibutuhkan</span></div>@endif
                    @if ($totalTalentTerdaftar > 0)<div><span class="hp-stat-num" data-motion-roll>{{ $totalTalentTerdaftar }}</span><span class="hp-stat-label">Talent terdaftar</span></div>@endif
                </div>
            </div>
        @endif
        @if ($proyekTerbuka->isNotEmpty())
            <div class="lp-hero-jobs" id="hero-lowongan" aria-label="Lowongan aktif">
                <div class="lp-hero-jobs-head">
                    <strong>{{ $totalCastingDibuka }} lowongan aktif</strong>
                    <a href="{{ route('public.casting.index') }}">Semua lowongan</a>
                </div>
                @foreach ($proyekTerbuka->take(2) as $proyek)
                    <a class="lp-hero-job" href="{{ route('public.casting.show', $proyek->slugPublik()) }}">
                        <span>{{ $proyek->nama_produksi }}</span><i class="ti ti-arrow-up-right" aria-hidden="true"></i>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
    @endif

    {{-- Roster talent, featured profiles are marked in the same grid. --}}
    @if (($landingSections['roster'] ?? true) && $castTampil)
    <section class="cast-section" id="cast" aria-labelledby="cast-judul">
        <div class="hp-sec-head">
            <div>
                <h2 class="hp-sec-title font-editorial" id="cast-judul">{{ $landingCopy['roster_title'] }}</h2>
            </div>
            <div class="cast-info-wrap">
                <button type="button" class="cast-info-button" aria-label="Info tentang roster publik" aria-expanded="false" aria-controls="cast-info-note">i</button>
                <p class="cast-info-note" id="cast-info-note" hidden>{{ $landingCopy['roster_note'] }}</p>
            </div>
        </div>
        @include('partials.cast-fragment')
        @if ($castAdaLebih)
            <div style="text-align: center; margin-top: 24px;">
                @guest
                    <a href="{{ route('register') }}" class="btn-outline">Daftar untuk melihat lebih banyak talent</a>
                @endguest
            </div>
        @endif
    </section>
    @endif

    {{-- Cara Kerja (3 Kolom Faktual) --}}
    @if ($landingSections['how_it_works'] ?? true)
    <div class="services-section" id="cara-kerja">
        <div class="services-inner">
            <div class="services-split-head">
                <div>
                    <h2 class="services-left-title font-editorial">{{ $landingCopy['services_title'] }}</h2>
                </div>
                <p class="section-body">{{ $landingCopy['services_description'] }}</p>
            </div>
            <div class="lp-chapters-grid">
                @foreach ($landingCopy['services'] as $index => $service)
                    <div class="lp-chapter-col">
                        <span class="services-num">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="lp-chapter-title">{{ $service['title'] }}</h3>
                        <button type="button" class="lp-service-note" aria-label="Info {{ $service['title'] }}" aria-expanded="false"><span aria-hidden="true">!</span></button>
                        <p class="lp-service-tooltip" role="tooltip">{{ $service['body'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    {{-- Lowongan Casting --}}
    @if ($landingSections['jobs'] ?? true)
    <div class="lowongan-section" id="lowongan">
        <div class="lowongan-inner">
            <div class="lp-lowongan-header">
                <div>
                    <h2 class="section-title font-editorial">{{ $landingCopy['jobs_title'] }}</h2>
                </div>
                <div class="lp-lowongan-right">
                    <span class="lp-count-pill">{{ $proyekTerbuka->count() }} lowongan sedang menerima pendaftaran</span>
                    <div class="lp-filter-pills" role="group" aria-label="Filter lowongan">
                        <button type="button" class="lp-filter-pill is-active" data-filter="all" aria-pressed="true">Semua lowongan</button>
                        <button type="button" class="lp-filter-pill" data-filter="urgent" aria-pressed="false"><i class="ti ti-bolt"></i> Butuh mendadak</button>
                    </div>
                </div>
            </div>

            @if ($proyekTerbuka->isEmpty())
                <div class="lowongan-empty">Belum ada lowongan casting yang terbuka saat ini.</div>
            @else
                <div class="lp-jobs-grid" data-motion-stagger="lowongan">
                    @foreach ($proyekTerbuka as $proyek)
                        <div class="lp-job-card" data-motion-stagger-item data-urgent="{{ $proyek->isUrgent() ? '1' : '0' }}">
                            <a href="{{ route('public.casting.show', $proyek->slugPublik()) }}" style="display:block;aspect-ratio:16/10;border-radius:12px;overflow:hidden;margin-bottom:14px;" aria-label="Detail {{ $proyek->nama_produksi }}">@include('partials.poster-casting', ['project' => $proyek])</a>
                            <div>
                                <div class="lp-job-top">
                                    <div class="lp-job-meta-item">
                                        <span class="badge-dibuka">Dibuka</span>
                                        @if ($proyek->isUrgent())
                                            <span class="badge badge-urgent"><i class="ti ti-bolt"></i> Butuh mendadak</span>
                                        @endif
                                    </div>
                                    <span class="lp-lowongan-count">
                                        <i class="ti ti-calendar"></i> Batas {{ $proyek->deadline->translatedFormat('d M Y') }}
                                    </span>
                                </div>
                                <h3 class="lp-job-title"><a href="{{ route('public.casting.show', $proyek->slugPublik()) }}" style="color:inherit;text-decoration:none;">{{ $proyek->nama_produksi }}</a></h3>
                                <div class="lp-job-meta">
                                    <span class="lp-job-meta-item"><i class="ti ti-users"></i> Kebutuhan: {{ $proyek->totalKuota() }} orang</span>
                                    @if ($proyek->shootingDates->isNotEmpty())
                                        <span class="lp-job-meta-item"><i class="ti ti-video"></i> {{ $proyek->shootingDates->count() }} hari syuting</span>
                                    @endif
                                </div>
                                @if ($proyek->classes->isNotEmpty())
                                    <div class="lp-job-roles">
                                        @foreach ($proyek->classes as $kelas)
                                            <span class="lp-role-pill">
                                                <span>{{ $kelas->nama_kelas }}</span>
                                                <span style="color: var(--hp-muted); margin-left: 4px;">({{ $kelas->kuota_kelas }} orang)</span>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <div class="lp-job-footer">
                                @guest
                                    <a href="{{ route('public.casting.show', $proyek->slugPublik()) }}" class="btn-brand lp-btn-block">
                                        Lihat detail dan lamar <i class="ti ti-arrow-right"></i>
                                    </a>
                                @endguest
                                @auth
                                    @if (auth()->user()->role === 'extras')
                                        <a href="{{ route('extras.projects.show', $proyek) }}" class="btn-brand lp-btn-block">
                                            Lihat detail lowongan <i class="ti ti-arrow-right"></i>
                                        </a>
                                    @else
                                        <span style="font-size: 12px; color: var(--hp-muted); display: block; text-align: center; padding: 6px 0;">Masuk sebagai extras untuk melamar</span>
                                    @endif
                                @endauth
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="lowongan-empty" id="lp-filter-empty" style="display: none;">Tidak ada lowongan yang butuh mendadak saat ini.</div>
                @if ($adaLebih)
                    <div style="text-align: center; margin-top: 24px;">
                        <a href="{{ route('public.casting.index') }}" class="btn-outline">Lihat semua lowongan</a>
                        @auth
                            @if (auth()->user()->role === 'extras')
                                <a href="{{ route('extras.projects.index') }}" class="btn-outline">Lihat semua lowongan</a>
                            @endif
                        @endauth
                    </div>
                @endif
            @endif
        </div>
    </div>
    @endif

    {{-- Portofolio --}}
    @if (($landingSections['portfolio'] ?? true) && $portofolio->isNotEmpty())
    <section class="porto-section" id="portofolio" aria-labelledby="porto-judul">
        <div class="hp-sec-head">
            <div>
                <h2 class="hp-sec-title font-editorial" id="porto-judul">{{ $landingCopy['portfolio_title'] }}</h2>
            </div>
        </div>
        <div class="porto-static-grid" data-motion-stagger="portfolio">
                    @foreach ($portofolio as $p)
                        @php $gambar = $landingPortfolioPoster ?: $p->poster_path; @endphp
                        <article class="porto-card" data-motion-stagger-item>
                            <div class="porto-img">
                                <img src="{{ \App\Support\MediaDisk::publicUrl($gambar) }}" alt="" loading="lazy">
                                <div class="porto-caption">
                                    <h3 class="porto-title font-editorial">{{ $p->portofolio_judul ?: $p->nama_produksi }}</h3>
                                    <div class="porto-sub">{{ implode(' · ', array_filter([$p->portofolio_jenis, $p->portofolio_tahun, $p->tampilkan_nama_client ? $p->namaClient() : null])) }}</div>
                                </div>
                            </div>
                        </article>
                    @endforeach
        </div>
    </section>
    @endif

    {{-- FAQ (4 Accordion Bersih) --}}
    @if ($landingSections['faq'] ?? true)
    <div class="lowongan-section" id="faq" aria-label="Pertanyaan umum">
        <div class="lowongan-inner" style="max-width: 780px;">
            <div style="text-align: center; margin-bottom: 28px;">
                <h2 class="section-title font-editorial">{{ $landingCopy['faq_title'] }}</h2>
            </div>
            <div class="lowongan-list">
                @foreach ($landingFaqs as $faq)
                    <details class="lowongan-item">
                        <summary class="lowongan-summary">
                            <span style="flex: 1; font-size: 15px; font-weight: 600; color: var(--hp-fg);">{{ $faq['question'] }}</span>
                            <span class="lowongan-chevron" aria-hidden="true"><i class="ti ti-plus"></i></span>
                        </summary>
                        <div class="lowongan-detail">
                            <p class="section-body" style="margin: 0;">{{ $faq['answer'] }}</p>
                        </div>
                    </details>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    {{-- Kolaborasi (Dua Jalur Inquiries) --}}
    @if ($landingSections['collaboration'] ?? true)
    <div class="lp-dual-section" style="padding: 0 5% 56px;">
        <div style="max-width: 1100px; margin: 0 auto;">
            <div class="lp-inquiry-box">
                <div class="lp-inquiry-grid">
                    {{-- Kolom Kiri: Calon Extras --}}
                    <div class="lp-inquiry-col lp-inquiry-col-left">
                        <div>
                            <h3 class="lp-inquiry-title">
                                {{ $landingCopy['collaboration_title'] }}
                            </h3>
                            <p class="lp-inquiry-desc">{{ $landingCopy['collaboration_description'] }}</p>
                        </div>
                        <div>
                            @guest
                                <a href="{{ route('register') }}" class="btn-brand" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                                    Daftar jadi extras <i class="ti ti-arrow-right"></i>
                                </a>
                                <p style="margin: 10px 0 0; font-size: 12.5px; color: rgba(244, 243, 238, 0.72);">Data KTP dan rekening disimpan terenkripsi, tidak terlihat oleh Client.</p>
                            @else
                                <a href="{{ ($landingSections['jobs'] ?? true) ? '#lowongan' : route('extras.projects.index') }}" class="btn-brand" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                                    Lihat lowongan casting <i class="ti ti-arrow-right"></i>
                                </a>
                            @endguest
                        </div>
                    </div>

                    {{-- Kolom Kanan: Production House & Client --}}
                    <div class="lp-inquiry-col">
                        <div>
                            <h3 class="lp-inquiry-title">
                                {{ $landingCopy['client_title'] }}
                            </h3>
                            <p class="lp-inquiry-desc">{{ $landingCopy['client_description'] }}</p>
                        </div>
                        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                            @guest
                                <a href="{{ route('login') }}" class="btn-brand" style="background: var(--accent); color: var(--accent-on); display: inline-flex; align-items: center; gap: 8px; text-decoration: none; border-color: var(--accent);">
                                    <i class="ti ti-user-check"></i> Masuk
                                </a>
                            @endguest
                            @if ($landingSections['contact'] ?? true)
                                <a href="#kontak" class="btn-outline" style="color: #F4F3EE; border-color: rgba(255,255,255,0.25); text-decoration: none;">Hubungi agensi</a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Contact Section --}}
    @if ($landingSections['contact'] ?? true)
    @php
        $kontakWa = config('app.kontak.wa');
        $kontakEmail = config('app.kontak.email');
    @endphp
    <section class="contact-section" id="kontak" aria-label="Hubungi kami">
        <div class="contact-inner">
            <div>
                <div class="contact-left-title">{{ $landingCopy['contact_title'] }}</div>
            </div>
            <div class="contact-grid">
                <div class="contact-block">
                    <strong>Alamat</strong>
                    <p>Pamulang, Tangerang Selatan,<br>Banten, Indonesia</p>
                </div>
                @if ($kontakWa)
                <div class="contact-block">
                    <strong>WhatsApp</strong>
                    <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/\D/', '', $kontakWa)) }}" target="_blank" rel="noopener">{{ $kontakWa }}</a>
                </div>
                @endif
                <div class="contact-block">
                    <strong>Instagram</strong>
                    <a href="https://instagram.com/jbtb.casting" target="_blank" rel="noopener">@jbtb.casting</a>
                </div>
                @if ($kontakEmail)
                <div class="contact-block">
                    <strong>Email</strong>
                    <a href="mailto:{{ $kontakEmail }}">{{ $kontakEmail }}</a>
                </div>
                @endif
            </div>
        </div>
    </section>
    @endif
    </main>

    @include('partials.landing-footer', ['page' => 'home', 'landingSections' => $landingSections])

    <script>
    <script>
    // Cast (BH.4): klik chip kategori/"Acak lagi" -> fetch fragmen, ganti grid+chip tanpa reload.
    // Gagal fetch -> fallback navigasi penuh ke href asal (chip tetap jalan sebagai <a> biasa).
    (function () {
        function muat(url, cariFokus) {
            var frag = document.getElementById('cast-fragment');
            if (!frag) { location.href = url; return; }
            frag.style.minHeight = frag.getBoundingClientRect().height + 'px';
            frag.setAttribute('aria-busy', 'true');
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { if (!r.ok) throw r; return r.text(); })
                .then(function (html) {
                    var dok = new DOMParser().parseFromString(html, 'text/html');
                    var baru = dok.getElementById('cast-fragment');
                    if (!baru) { location.href = url; return; }
                    frag.replaceWith(baru);
                    history.replaceState(null, '', url);
                    var fokus = cariFokus(baru);
                    if (fokus) fokus.focus();
                })
                .catch(function () { location.href = url; });
        }

        document.addEventListener('click', function (e) {
            var chip = e.target.closest('[data-cast-chip]');
            if (chip) {
                e.preventDefault();
                var kategori = chip.dataset.kategori;
                muat(chip.getAttribute('href'), function (root) {
                    var all = root.querySelectorAll('[data-cast-chip]');
                    for (var i = 0; i < all.length; i++) if (all[i].dataset.kategori === kategori) return all[i];
                });
                return;
            }
            if (e.target.closest('[data-cast-shuffle]')) {
                e.preventDefault();
                var ids = Array.prototype.map.call(document.querySelectorAll('#cast-fragment [data-cast-id]'), function (el) {
                    return el.getAttribute('data-cast-id');
                }).filter(Boolean).join(',');
                var sep = location.search ? '&' : '?';
                var url = location.pathname + location.search + (ids ? sep + 'exclude=' + encodeURIComponent(ids) : '');
                muat(url, function (root) { return root.querySelector('[data-cast-shuffle]'); });
            }
        });
    })();
    </script>
    <script>
    (function () {
        var authGreeting = document.querySelector('[data-auth-greeting]');
        if (authGreeting) {
            var authHour = new Date().getHours();
            authGreeting.textContent = authHour < 11 ? 'Selamat pagi' : (authHour < 15 ? 'Selamat siang' : (authHour < 18 ? 'Selamat sore' : 'Selamat malam'));
        }

        var castInfoButton = document.querySelector('.cast-info-button');
        var castInfoNote = document.getElementById('cast-info-note');
        if (castInfoButton && castInfoNote) {
            castInfoButton.addEventListener('click', function () {
                castInfoNote.hidden = !castInfoNote.hidden;
                castInfoButton.setAttribute('aria-expanded', String(!castInfoNote.hidden));
            });
        }

        var icon = document.getElementById('theme-icon');
        var tema = document.getElementById('theme-toggle');
        function ikon(t) { icon.className = t === 'dark' ? 'ti ti-sun' : 'ti ti-moon'; tema.setAttribute('aria-pressed', t === 'dark'); }
        ikon(document.documentElement.getAttribute('data-theme'));

        tema.addEventListener('click', function () {
            var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            var updateTheme = function () {
                document.documentElement.setAttribute('data-theme', next);
                try { localStorage.setItem('jbtb-theme-v2', next); } catch (e) {}
                ikon(next);
            };
            if (window.sicastiThemeTransition) window.sicastiThemeTransition(next, tema, updateTheme);
            else updateTheme();
        });

        var userMenu = document.getElementById('navbar-user-menu');
        if (userMenu) {
            document.addEventListener('click', function (e) { if (!userMenu.contains(e.target)) userMenu.removeAttribute('open'); });
        }

        var filterPills = document.querySelectorAll('.lp-filter-pill');
        var filterEmpty = document.getElementById('lp-filter-empty');
        if (filterPills.length > 0) {
            filterPills.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    filterPills.forEach(function (b) { b.classList.remove('is-active'); b.setAttribute('aria-pressed', 'false'); });
                    btn.classList.add('is-active');
                    btn.setAttribute('aria-pressed', 'true');
                    var filter = btn.getAttribute('data-filter');
                    var tampil = 0;
                    document.querySelectorAll('.lp-job-card').forEach(function (card) {
                        var cocok = filter === 'all' || (filter === 'urgent' && card.getAttribute('data-urgent') === '1');
                        card.style.display = cocok ? '' : 'none';
                        if (cocok) tampil++;
                    });
                    if (filterEmpty) filterEmpty.style.display = tampil === 0 ? '' : 'none';
                });
            });
        }

        document.querySelectorAll('.lp-service-note').forEach(function (button) {
            button.addEventListener('click', function () {
                var card = button.closest('.lp-chapter-col');
                var expanded = button.getAttribute('aria-expanded') === 'true';
                button.setAttribute('aria-expanded', String(!expanded));
                card.classList.toggle('is-note-open', !expanded);
            });
        });

        var rosterCollage = document.querySelector('.lp-hero-collage[data-roster-photos]');
        var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        if (rosterCollage && !reducedMotion.matches) {
            var rosterPhotos = [];
            try { rosterPhotos = JSON.parse(rosterCollage.getAttribute('data-roster-photos') || '[]'); } catch (e) {}
            var collageImages = Array.from(rosterCollage.querySelectorAll('.lp-collage-img'));
            var nextPhoto = collageImages.length;
            var activeImage = 0;
            if (rosterPhotos.length > collageImages.length && collageImages.length > 0) {
                window.setInterval(function () {
                    var image = collageImages[activeImage++ % collageImages.length];
                    var next = rosterPhotos[nextPhoto++ % rosterPhotos.length];
                    image.classList.add('is-rotating');
                    window.setTimeout(function () {
                        image.src = next;
                        window.requestAnimationFrame(function () { image.classList.remove('is-rotating'); });
                    }, 180);
                }, 2400);
            }
        }
    })();
    </script>
    @include('partials.motion-ui')
    <script>
        if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
            navigator.serviceWorker.register('/sw.js');
        }
    </script>
</body>
</html>
