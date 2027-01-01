<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="dark light">
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#0F6B73" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#131110" media="(prefers-color-scheme: dark)">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon-180.png') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon.svg') }}">
    <link rel="icon" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}" type="image/png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <title>@yield('title', config('brand.name'))</title>
    <link rel="icon" href="{{ asset('images/brand/favicon.png') }}" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@@tabler/icons-webfont@3.48.0/dist/tabler-icons.min.css">
    <script>try { document.documentElement.setAttribute('data-theme', localStorage.getItem('jbtb-theme-v2') || 'light'); } catch (e) {}</script>
    @include('partials.theme-style')
    @include('partials.brand-tokens')
    <style>
        body { display: block; min-height: 100vh; padding: 0; }
        .auth-theme-toggle { position: fixed; z-index: 5; top: 20px; right: 20px; width: 44px; height: 44px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid var(--border-color); border-radius: 50%; background: var(--bg-card); color: var(--text-primary); box-shadow: 0 4px 16px rgba(0,0,0,.12); cursor: pointer; }
        .auth-theme-toggle:hover { background: var(--bg-card-hover); }
        @media (prefers-reduced-motion: reduce) { .auth-theme-toggle { transition: none; } }
        .auth-shell { min-height: 100vh; min-height: 100dvh; display: grid; place-items: center; padding: clamp(16px, 4vw, 48px); overflow-x: hidden; overflow-y: auto; background: var(--bg-page); }
        .auth-card { position: relative; width: min(100%, 1160px); height: min(820px, calc(100dvh - 48px)); min-height: 680px; overflow: hidden; isolation: isolate; border: 1px solid var(--border-color); border-radius: 28px; background: var(--bg-card); box-shadow: 0 24px 80px rgba(0,0,0,.16); }
        .auth-shell--register .auth-brand-panel { transform: translateX(138.1%); }
        .auth-shell--register .auth-form-panel { transform: translateX(-72.5%); }
        .auth-brand-panel {
            position: absolute; inset-block: 0; left: 0; width: 42%; z-index: 1;
            display: flex; flex-direction: column; justify-content: space-between;
            gap: 32px; padding: clamp(32px, 5vw, 72px);
            background: var(--bg-sidebar); color: var(--text-primary);
            border-inline: 1px solid var(--border-color);
            transition: transform 600ms cubic-bezier(.22, .75, .2, 1);
            will-change: transform;
        }
        .auth-brand-panel .auth-brand { color: inherit; margin: 0; min-height: 44px; }
        .auth-brand-panel .logo { width: 40px; height: 40px; }
        .auth-brand-panel .auth-brand span:last-child { font-size: 17px; }
        .auth-brand-copy { max-width: 470px; margin-block: auto; padding-block: 48px; }
        .auth-brand-copy h2 { max-width: 12ch; margin: 0 0 14px; font-size: clamp(30px, 4vw, 52px); line-height: 1.08; letter-spacing: -0.04em; }
        .auth-brand-copy p { margin: 0; color: var(--text-secondary); font-size: 16px; line-height: 1.6; }
        .auth-quote { margin-top: 30px !important; color: var(--text-primary) !important; font-size: 15px !important; font-weight: 600; }
        .auth-trustbar { display: flex; flex-wrap: wrap; gap: 8px; }
        .auth-trust-chip {
            display: inline-flex; align-items: center; gap: 7px; min-height: 44px;
            padding: 0 14px; border: 1px solid var(--border-color); border-radius: 999px;
            color: var(--text-secondary); font-size: 13px; font-weight: 600; text-decoration: none;
        }
        .auth-trust-chip strong { color: var(--text-primary); }
        .auth-form-panel { position: absolute; inset-block: 0; left: 42%; width: 58%; display: flex; flex-direction: column; align-items: center; justify-content: center; min-width: 0; padding: 32px; transition: transform 600ms cubic-bezier(.22, .75, .2, 1); will-change: transform; }
        .auth-wave { position: absolute; z-index: 2; top: 0; left: 42%; width: 48px; height: 100%; transform: translateX(-1px); pointer-events: none; transition: transform 600ms cubic-bezier(.22, .75, .2, 1); }
        .auth-wave path {
            fill: var(--bg-sidebar);
            d: path('M0 0 C34 120 14 230 31 350 C47 470 14 560 30 690 C42 790 20 900 0 1000 L0 0 Z');
            transition: d 600ms cubic-bezier(.22, .75, .2, 1);
        }
        .auth-shell--register .auth-wave path { d: path('M0 0 C20 120 38 230 18 350 C6 470 37 560 17 690 C8 790 34 900 0 1000 L0 0 Z'); }
        .auth-shell--register .auth-wave { transform: translateX(calc(min(1160px, 100vw - 32px) * .16)) scaleX(-1); }
        a { color: var(--accent-strong); }
        .auth-mode-content { width: 100%; max-width: 480px; margin: auto; }
        .auth-mode-content[hidden] { display: none; }
        .auth-mode-content.is-entering { animation: auth-mode-fade 180ms ease-out both; }
        @keyframes auth-mode-fade { from { opacity: .72; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
        .auth-brand .logo {
            width: 32px; height: 32px; flex-shrink: 0; display: block;
            -webkit-mask-image: url('{{ asset(config('brand.logo')) }}');
            mask-image: url('{{ asset(config('brand.logo')) }}');
            -webkit-mask-size: contain; mask-size: contain;
            -webkit-mask-repeat: no-repeat; mask-repeat: no-repeat;
            -webkit-mask-position: center; mask-position: center;
            background-color: currentColor;
        }
        .auth-brand span { font-weight: 600; font-size: 15px; }
        h1.auth-title { font-size: 19px; font-weight: 600; margin: 0 0 4px; }
        p.auth-subtitle { font-size: 13px; color: var(--text-secondary); margin: 0 0 20px; }
        label { font-size: 13px; color: var(--text-secondary); display: block; margin-bottom: 4px; }
        input {
            width: 100%;
            background: var(--bg-page); color: var(--text-primary);
            border: 1px solid var(--border-color); border-radius: 8px;
            padding: 10px 12px; font-size: 16px; min-height: 44px;
            font-family: inherit; margin-bottom: 14px;
        }
        input:focus { border-color: var(--accent); }
        :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
        .field-hint { font-size: var(--fs-xs); color: var(--text-muted); margin: -10px 0 14px; }
        .field-error { color: var(--danger); font-size: 12px; margin: -10px 0 14px; display: block; }
        .input-error { border-color: var(--danger) !important; }
        .btn-brand {
            width: 100%; min-height: 46px;
            background: var(--accent); color: var(--accent-on);
            border: none; border-radius: 10px;
            font-size: 14px; font-weight: 600; cursor: pointer;
            display: block; text-align: center; text-decoration: none; line-height: 46px; padding: 0;
        }
        a.btn-brand { color: var(--accent-on); }
        .btn-brand:hover { filter: brightness(1.08); }
        .btn-google {
            display: flex; align-items: center; justify-content: center; gap: 10px;
            width: 100%; min-height: 44px; box-sizing: border-box;
            background: var(--bg-page); color: var(--text-primary);
            border: 1px solid var(--border-color); border-radius: 10px;
            font-size: 14px; font-weight: 600; text-decoration: none;
        }
        .btn-google:hover { border-color: var(--accent); }
        .auth-atau { display: flex; align-items: center; gap: 10px; margin: 16px 0; color: var(--text-muted); font-size: var(--fs-xs); }
        .auth-atau::before, .auth-atau::after { content: ''; flex: 1; border-top: 1px solid var(--border-color); }
        .auth-footer { text-align: center; font-size: 13px; color: var(--text-secondary); margin-top: 18px; }
        .checkbox-row { margin-bottom: 16px; }
        .checkbox-row label { display: flex; align-items: flex-start; gap: 10px; min-height: 44px; margin: 0; padding: 4px 0; font-size: 13px; line-height: 1.5; cursor: pointer; }
        input[type="checkbox"] { width: 22px; height: 22px; min-height: 0; flex-shrink: 0; margin: 0; accent-color: var(--accent); }
        .auth-opsi { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 4px 12px; margin: -8px 0 16px; font-size: 13px; }
        .auth-opsi label { display: flex; align-items: center; gap: 10px; min-height: 44px; margin: 0; font-weight: 400; cursor: pointer; }
        .auth-opsi a { display: inline-flex; align-items: center; min-height: 44px; }
        hr { border: none; border-top: 1px solid var(--border-color); margin: 20px 0; }
        .auth-back {
            display: inline-flex; align-items: center; gap: 6px;
            min-height: 44px; padding: 0 4px; margin: -8px 0 8px -4px;
            font-size: 13px; font-weight: 600; color: var(--text-secondary);
            text-decoration: none;
        }
        .auth-back:hover { color: var(--accent); }
        .auth-form-panel > .auth-back { align-self: flex-start; width: min(100%, 480px); }
        .auth-footer a { display: inline-flex; align-items: center; min-height: 44px; }
        @media (max-width: 1023px) {
            .auth-shell { display: block; padding: 16px; overflow: auto; }
            .auth-card { width: min(100%, 620px); height: auto; min-height: 0; margin: 0 auto; border-radius: 24px; overflow: hidden; }
            .auth-wave { display: none; }
            .auth-brand-panel, .auth-form-panel { position: relative; inset: auto; left: auto; width: auto; transform: none !important; transition: none; will-change: auto; }
            .auth-brand-panel { gap: 14px; padding: 22px 24px; border-inline: 0; border-bottom: 1px solid var(--border-color); }
            .auth-brand-copy { max-width: 760px; padding: 0; }
            .auth-brand-copy h2 { max-width: none; margin-bottom: 6px; font-size: 24px; }
            .auth-brand-copy p { font-size: 14px; }
            .auth-quote { margin-top: 8px !important; }
            .auth-trustbar { margin-top: 4px; }
            .auth-form-panel { padding: 24px; align-items: flex-start; }
            .auth-card { transition: height 280ms cubic-bezier(.2, .75, .2, 1); }
            .auth-shell--register .auth-brand-panel { order: 0; }
            .auth-mode-content.is-entering { animation: auth-mode-fade 180ms ease-out both; }
        }
        @media (max-width: 767px) {
            .auth-shell { padding: 12px; }
            .auth-brand-panel { gap: 16px; padding: 20px 20px 16px; }
            .auth-brand-copy { padding: 8px 0 0; }
            .auth-brand-copy h2 { font-size: 25px; }
            .auth-trustbar { gap: 8px; }
            .auth-trust-chip { flex: 1 1 140px; justify-content: center; }
            .auth-form-panel { padding: 20px; }
            .auth-card { border-radius: 20px; }
        }
        @media (min-width: 1024px) and (prefers-reduced-motion: reduce) { .auth-brand-panel, .auth-form-panel, .auth-wave, .auth-wave path { transition-duration: 0.01ms; } }
        @media (prefers-reduced-motion: reduce) {
            .auth-card { transition: none !important; }
            *, *::before, *::after { scroll-behavior: auto !important; transition-duration: 0.01ms !important; animation-duration: 0.01ms !important; animation-iteration-count: 1 !important; }
        }
    </style>
</head>
<body>
    <button type="button" class="auth-theme-toggle" data-theme-toggle aria-label="Ganti tema" aria-pressed="false" title="Ganti tema"><i class="ti ti-moon" aria-hidden="true"></i></button>
    <div class="auth-shell @if (($authMode ?? (request()->routeIs('register') ? 'register' : 'login')) === 'register') auth-shell--register @endif" data-auth-shell data-auth-mode="{{ $authMode ?? (request()->routeIs('register') ? 'register' : 'login') }}">
        <section class="auth-card" aria-label="Akun SiCasti">
        <aside class="auth-brand-panel">
            <a href="{{ route('home') }}" class="auth-brand" style="text-decoration: none;" aria-label="{{ config('brand.name') }}, ke beranda">
                <span class="logo" role="img" aria-label="Logo {{ config('brand.name') }}"></span>
                <span>{{ config('brand.name') }}</span>
            </a>
            <div class="auth-brand-copy">
                <h2><span data-auth-greeting>Selamat datang</span> di dunia cerita.</h2>
                <p>Temukan kesempatan casting, kelola perjalananmu, dan bersiap untuk cerita berikutnya.</p>
                <p class="auth-quote">“{{ $authQuote }}”</p>
            </div>
            <div class="auth-trustbar" aria-label="Ringkasan komunitas SiCasti">
                <a class="auth-trust-chip" href="{{ route('home') }}#lowongan"><strong>{{ number_format($authStats['lowongan']) }}</strong> lowongan aktif</a>
                <a class="auth-trust-chip" href="{{ route('home') }}#lowongan"><strong>{{ number_format($authStats['talent']) }}</strong> talent terdaftar</a>
            </div>
        </aside>
        <svg class="auth-wave" viewBox="0 0 48 1000" preserveAspectRatio="none" aria-hidden="true" focusable="false">
            <path d="M0 0 C34 120 14 230 31 350 C47 470 14 560 30 690 C42 790 20 900 0 1000 L0 0 Z"></path>
        </svg>
        <main class="auth-form-panel" id="auth-form-panel">
                <a href="{{ route('home') }}" class="auth-back"><i class="ti ti-arrow-left" aria-hidden="true"></i> Beranda</a>
                @if (session('status'))
                    <div class="alert-success flash-banner" role="status" aria-live="polite">
                        <i class="ti ti-circle-check" aria-hidden="true"></i>
                        <span class="flash-msg">{{ session('status') }}</span>
                        <button type="button" class="flash-close" aria-label="Tutup" data-flash-close>&times;</button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert-danger flash-banner" role="alert">
                        <i class="ti ti-alert-circle" aria-hidden="true"></i>
                        <span class="flash-msg">{{ session('error') }}</span>
                        <button type="button" class="flash-close" aria-label="Tutup" data-flash-close>&times;</button>
                    </div>
                @endif
                @yield('content')
        </main>
        </section>
    </div>
    @stack('scripts')
    @include('partials.motion-ui')
    <script>
        (function () {
            var button = document.querySelector('[data-theme-toggle]');
            if (!button) return;
            var syncThemeToggle = function (theme) {
                button.setAttribute('aria-pressed', theme === 'dark');
                button.querySelector('i').className = theme === 'dark' ? 'ti ti-sun' : 'ti ti-moon';
            };
            syncThemeToggle(document.documentElement.getAttribute('data-theme'));
            button.addEventListener('click', function () {
                var theme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', theme);
                try { localStorage.setItem('jbtb-theme-v2', theme); } catch (e) {}
                syncThemeToggle(theme);
            });
        }());
    </script>
    <script>
        (function () {
            var shell = document.querySelector('[data-auth-shell]');
            if (!shell) return;
            var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
            var mobileLayout = window.matchMedia('(max-width: 1023px)');
            var card = shell.querySelector('.auth-card');
            var cardTransitionToken = 0;
            var urls = { login: @json(route('login')), register: @json(route('register')) };
            var panels = Array.from(document.querySelectorAll('[data-auth-mode-content]'));
            function setMode(mode, updateHistory) {
                if (!urls[mode]) return;
                var startingCardHeight = mobileLayout.matches && card ? card.getBoundingClientRect().height : 0;
                if (startingCardHeight) card.style.height = startingCardHeight + 'px';
                shell.classList.toggle('auth-shell--register', mode === 'register');
                shell.dataset.authMode = mode;
                panels.forEach(function (panel) {
                    var active = panel.dataset.authModeContent === mode;
                    panel.hidden = !active;
                    panel.classList.toggle('is-entering', active && !reducedMotion.matches);
                    panel.setAttribute('aria-hidden', String(!active));
                    if (active) window.setTimeout(function () { panel.classList.remove('is-entering'); }, 220);
                    if (active) {
                        var heading = panel.querySelector('h1');
                        if (heading) {
                            heading.setAttribute('tabindex', '-1');
                            heading.focus({ preventScroll: true });
                        }
                    }
                });
                if (card && mobileLayout.matches) {
                    var transitionToken = ++cardTransitionToken;
                    if (reducedMotion.matches) {
                        card.style.height = 'auto';
                    } else {
                        var targetCardHeight = card.scrollHeight;
                        window.requestAnimationFrame(function () {
                            if (transitionToken !== cardTransitionToken) return;
                            card.style.height = targetCardHeight + 'px';
                        });
                        var finishCardHeight = function (event) {
                            if (event && (event.target !== card || event.propertyName !== 'height')) return;
                            if (transitionToken !== cardTransitionToken) return;
                            card.removeEventListener('transitionend', finishCardHeight);
                            card.style.height = 'auto';
                        };
                        card.addEventListener('transitionend', finishCardHeight);
                        window.setTimeout(finishCardHeight, 320);
                    }
                } else if (card) {
                    card.style.height = '';
                }
                document.title = mode === 'register' ? @json('Daftar Extras | '.config('brand.name')) : @json('Masuk | '.config('brand.name'));
                if (updateHistory) {
                    var next = new URL(urls[mode], window.location.href);
                    var currentParams = new URL(window.location.href).searchParams;
                    ['event', 'casting'].forEach(function (key) {
                        var value = currentParams.get(key);
                        if (value) next.searchParams.set(key, value);
                    });
                    window.history.pushState({ authMode: mode }, '', next.pathname + next.search);
                }
            }
            document.addEventListener('click', function (event) {
                var link = event.target.closest('a');
                if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                var destination = new URL(link.href, window.location.href);
                if (destination.origin !== window.location.origin) return;
                var mode = Object.keys(urls).find(function (key) { return destination.pathname === new URL(urls[key], window.location.href).pathname; });
                if (!mode) return;
                event.preventDefault();
                setMode(mode, true);
            });
            window.addEventListener('popstate', function () {
                var mode = window.location.pathname === new URL(urls.register, window.location.href).pathname ? 'register' : 'login';
                setMode(mode, false);
            });
        }());
    </script>
    <script>
        var authGreeting = document.querySelector('[data-auth-greeting]');
        if (authGreeting) {
            var authHour = new Date().getHours();
            authGreeting.textContent = authHour < 11 ? 'Selamat pagi' : (authHour < 15 ? 'Selamat siang' : (authHour < 18 ? 'Selamat sore' : 'Selamat malam'));
        }
    </script>
    <script>
        if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
            navigator.serviceWorker.register('/sw.js');
        }
    </script>
</body>
</html>
