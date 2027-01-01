<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <script>try { document.documentElement.setAttribute('data-theme', localStorage.getItem('jbtb-theme-v2') || 'light'); } catch (e) {}</script>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark light">
    <title>Lowongan Casting | {{ config('brand.name') }}</title>
    @include('partials.og-meta', ['ogTitle' => 'Lowongan Casting '.config('brand.name'), 'ogDesc' => 'Casting extras yang sedang dibuka, urut batas daftar terdekat.'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@@tabler/icons-webfont@3.48.0/dist/tabler-icons.min.css">
    @include('partials.theme-style')
    @include('partials.brand-tokens')
    <style>
        a { color: var(--accent-strong); }
        :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
        .pub-top, .pub-foot { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:8px 20px; border-bottom:1px solid var(--border-color); }
        .pub-foot { border-bottom:none; border-top:1px solid var(--border-color); font-size:var(--fs-xs); color:var(--text-muted); flex-wrap:wrap; }
        .pub-brand { display:flex; align-items:center; gap:10px; min-height:44px; font-weight:700; font-size:15px; color:var(--text-primary) !important; text-decoration:none; }
        .logo { width:32px; height:32px; border-radius:8px; background:var(--accent); color:var(--accent-on); display:flex; align-items:center; justify-content:center; font-weight:700; }
        .wrap { max-width:980px; margin:0 auto; padding:32px 20px 64px; }
        h1 { font-size:26px; margin:0 0 6px; }
        .sub { color:var(--text-secondary); margin:0 0 20px; }
        .filter-row { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:20px; }
        .filter-row a { min-height:40px; display:inline-flex; align-items:center; padding:0 14px; border:1px solid var(--border-color); border-radius:999px; text-decoration:none; color:var(--text-primary); font-size:13.5px; font-weight:600; }
        .filter-row a.is-active { background:var(--accent); color:var(--accent-on); border-color:var(--accent); }
        .grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(260px,1fr)); gap:16px; }
        .kartu { display:block; background:var(--bg-card); border:1px solid var(--border-color); border-radius:16px; overflow:hidden; text-decoration:none; color:var(--text-primary); transition:transform .2s ease-out, box-shadow .2s ease-out; }
        .kartu:hover { transform:translateY(-3px); }
        .kartu-poster { aspect-ratio:16/10; overflow:hidden; }
        .kartu-isi { padding:16px; }
        .kartu h2 { font-size:16px; margin:0 0 6px; }
        .meta { font-size:13px; color:var(--text-secondary); display:grid; gap:3px; }
        .peran { display:flex; flex-wrap:wrap; gap:6px; margin-top:10px; }
        .peran span { font-size:12px; padding:3px 8px; border-radius:999px; background:var(--bg-page); border:1px solid var(--border-color); }
        .kosong { text-align:center; color:var(--text-muted); padding:48px 16px; border:1px dashed var(--border-color); border-radius:16px; }
        @media (prefers-reduced-motion: reduce) { .kartu { transition:none; } .kartu:hover { transform:none; } }
    </style>
</head>
<body>
    <header class="pub-top">
        <a href="{{ route('home') }}" class="pub-brand"><span class="logo" aria-hidden="true">S</span> {{ config('brand.name') }}</a>
        <a href="{{ route('home') }}">Beranda</a>
    </header>
    <main class="wrap">
        <h1>Lowongan casting terbuka</h1>
        <p class="sub">{{ $projects->count() }} casting sedang menerima pendaftaran, urut batas daftar terdekat.</p>
        <nav class="filter-row" aria-label="Filter lowongan">
            <a href="{{ route('public.casting.index') }}" class="{{ $urgentSaja ? '' : 'is-active' }}">Semua lowongan</a>
            <a href="{{ route('public.casting.index', ['urgent' => 1]) }}" class="{{ $urgentSaja ? 'is-active' : '' }}">Butuh mendadak</a>
        </nav>
        @if ($projects->isEmpty())
            <div class="kosong">Belum ada lowongan casting yang terbuka saat ini.</div>
        @else
            <div class="grid">
                @foreach ($projects as $project)
                    <a class="kartu" href="{{ route('public.casting.show', $project->slugPublik()) }}">
                        <div class="kartu-poster">@include('partials.poster-casting', ['project' => $project])</div>
                        <div class="kartu-isi">
                            <h2>{{ $project->nama_produksi }}</h2>
                            <div class="meta">
                                @if ($project->tampilkan_nama_client && $project->namaClient())<span>{{ $project->namaClient() }}</span>@endif
                                <span>Batas daftar {{ $project->deadline->translatedFormat('d M Y') }}</span>
                                <span>Kebutuhan {{ $project->totalKuota() }} orang</span>
                                @if ($project->shootingDates->isNotEmpty())<span>{{ $project->shootingDates->count() }} hari syuting</span>@endif
                            </div>
                            @if ($project->classes->isNotEmpty())
                                <div class="peran">
                                    @foreach ($project->classes as $kelas)<span>{{ $kelas->nama_kelas }} ({{ $kelas->kuota_kelas }})</span>@endforeach
                                </div>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </main>
    <footer class="pub-foot">
        <span>&copy; {{ date('Y') }} {{ config('brand.name') }}</span>
        <a href="{{ route('privacy-policy') }}">Kebijakan Privasi</a>
    </footer>
</body>
</html>
