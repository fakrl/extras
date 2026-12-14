{{-- BA.4: kartu Extras. Param: profile, user?, aplikasi?, badge? [label, class], secondaryBadge?, highlight?, check? [name, class, form], lihat [href (+ data-profil-modal, data-aksi-*)|onclick], aksi? [label, href|onclick|post (+method, confirm)], sub?, peringatan?, attrs?, favorit? (bintang Admin/SA), wa? + pesanWa? (tombol WA Admin/SA), undang? (tombol Undang ke proyek, Admin/SA) --}}
@php
    $aplikasi ??= null;
    $secondaryBadge ??= null;
    $favorit = ($favorit ?? false) && $profile && auth()->user()?->bisaSebagaiAdmin();
    $user ??= $profile?->user;
    $nama = $user?->username;
    $label = $nama ? '@'.$nama : '(belum isi username)';
    $badge ??= $aplikasi ? [$aplikasi->label(), $aplikasi->badgeClass()] : null;
    $persen = $aplikasi?->persenCocok();
    $dicari = $aplikasi?->castingProjectClass?->categories?->modelKeys() ?? [];
    $tags = ($profile?->categories ?? collect())->sortByDesc(fn ($t) => in_array($t->id, $dicari))->values();
    $peran = $aplikasi ? ($aplikasi->karakter ?: ($aplikasi->castingProjectClass->nama_kelas ?? 'Umum')) : null;
    $fisik = array_filter([
        $profile?->usia ? $profile->usia.' th' : null,
        $profile?->tinggi_badan ? $profile->tinggi_badan.' cm' : null,
        $profile?->genderLabel(),
    ]);
    $selesai = $profile?->proyek_selesai_count;
    $lihatTag = isset($lihat['href']) ? 'a' : 'button';
    $lihatAttr = isset($lihat['href']) ? $lihat : ['type' => 'button'] + $lihat;
    $bisaAdmin = auth()->user()?->bisaSebagaiAdmin();
    $tombolUndang = ($undang ?? false) && $bisaAdmin && $user?->extrasProfile && ! $user->diblokir() && $user->extrasProfile->profilLengkap();
    $tombolWa = ($wa ?? false) && $bisaAdmin && $user?->nomorWaInternasional();
    $perluTindakanAdmin = $aplikasi && in_array($aplikasi->status_partisipasi, ['diajukan', 'direview_admin', 'nego_fee']);
    $gradeTampil = $bisaAdmin ? ($profile?->grade_saat_ini ?? $aplikasi?->grade) : null;
    $lookbook = $lookbook ?? false;
    $clientReviewGrade = $aplikasi?->clientReviews?->first()?->grade_client;
@endphp
<article {{ (new \Illuminate\View\ComponentAttributeBag($attrs ?? []))->class(['xcard', 'ecard-v2', 'lookbook-card' => $lookbook, 'is-highlight' => $highlight ?? false, 'has-ring' => $persen !== null, 'perlu-tindakan-admin' => $perluTindakanAdmin]) }}>
    @if ($aplikasi)
        <div class="ecard-top-bar status-{{ $aplikasi->status_partisipasi }}"></div>
    @endif
    <div class="xcard-ph {{ $lookbook ? 'lookbook-media-2-3' : '' }}" style="--h: {{ crc32((string) $nama) % 360 }};">
        <{{ $lihatTag }} {{ new \Illuminate\View\ComponentAttributeBag($lihatAttr) }} class="xcard-ph-btn" aria-label="Lihat profil {{ $label }}">
            @if ($profile?->foto_profil_path)
                <img src="{{ route('extras.media.foto', $profile) }}?thumb=1" alt="" loading="lazy">
            @else
                <span class="xcard-inisial" aria-hidden="true">{{ $nama ? strtoupper(mb_substr($nama, 0, 2)) : '?' }}</span>
            @endif
        </{{ $lihatTag }}>
        @if ($lookbook)
            <div class="lookbook-overlay-top">
                @if ($badge)
                    <span class="badge {{ $badge[1] }} lookbook-status-pill">{{ $badge[0] }}</span>
                @endif
                <div class="lookbook-overlay-top-row">
                    @if ($clientReviewGrade)
                        <span class="lookbook-glass-pill"><i class="ti ti-certificate"></i> Grade {{ strtoupper($clientReviewGrade) }}</span>
                    @elseif ($gradeTampil)
                        <span class="lookbook-glass-pill"><i class="ti ti-certificate"></i> Grade {{ $gradeTampil }}</span>
                    @else
                        <span></span>
                    @endif
                    @if ($persen !== null)
                        <span class="lookbook-glass-pill">{{ $persen }}% cocok</span>
                    @endif
                </div>
            </div>
            <div class="lookbook-overlay-bottom">
                <span class="lookbook-glass-pill" title="Identitas dan kontak pribadi dilindungi sistem JBTB">
                    <span class="font-editorial">{{ $label }}</span>
                    <i class="ti ti-lock" style="font-size: 13px; color: var(--text-muted);" aria-hidden="true"></i>
                </span>
                @if ($profile?->video_profil_path)
                    <span class="lookbook-glass-pill"><i class="ti ti-player-play"></i> Video</span>
                @endif
            </div>
        @else
            @if ($gradeTampil)
                <span class="ecard-grade-pill">Grade {{ $gradeTampil }}</span>
            @endif
            @if ($persen !== null)
                <div class="xcard-ring" style="--p: {{ $persen }}%;" role="img" aria-label="Cocok {{ $persen }}% dengan tag peran"><span>{{ $persen }}%</span></div>
            @endif
        @endif
        @if ($badge && ! $lookbook)
            <span class="badge {{ $badge[1] }} xcard-st">{{ $badge[0] }}</span>
        @endif
        @if (! empty($check))
            <label class="xcard-ck">
                <input type="checkbox" name="{{ $check['name'] }}" value="{{ $aplikasi?->id }}" class="{{ $check['class'] }}" @isset($check['form']) form="{{ $check['form'] }}" @endisset>
                <span class="sr-only">Pilih {{ $label }}</span>
            </label>
        @endif
        @if ($favorit)
            <form method="POST" action="{{ route('admin.extras.favorit', $profile->user_id) }}" class="xcard-fav" id="fav-{{ $profile->id }}">
                @csrf @method('PATCH')
                <button type="submit" @class(['is-on' => $profile->apresiasi]) aria-pressed="{{ $profile->apresiasi ? 'true' : 'false' }}"
                        aria-label="{{ $profile->apresiasi ? 'Hapus '.$label.' dari Favorit' : 'Jadikan '.$label.' Favorit' }}"
                        title="{{ $profile->apresiasi ? 'Favorit'.($profile->apresiasi_catatan ? ': '.$profile->apresiasi_catatan : '') : 'Jadikan Favorit' }}">@if ($profile->apresiasi)<svg width="1em" height="1em" viewBox="0 0 24 24" fill="#f59e0b" aria-hidden="true"><path d="M12 1.5l3.09 6.26 6.91 1-5 4.87 1.18 6.88L12 17.27l-6.18 3.24L7 13.63l-5-4.87 6.91-1z"/></svg>@else<i class="ti ti-star" aria-hidden="true"></i>@endif</button>
            </form>
        @endif
    </div>

    <div class="xcard-body">
        <div class="xcard-name" title="{{ $label }}">{{ $label }}</div>
        @if ($secondaryBadge)
            <div style="margin-top: 6px;"><span class="badge badge-netral">{{ $secondaryBadge }}</span></div>
        @endif
        @if (! empty($sub))
            <div class="xcard-sub">{{ $sub }}</div>
        @endif

        {{-- Spesifikasi Fisik 3-Kotak --}}
        @if ($profile)
            <div class="ecard-specs-grid">
                <div class="ecard-spec-item">
                    <span class="spec-lbl">Usia</span>
                    <span class="spec-val">{{ $profile->usia ? $profile->usia.' th' : '-' }}</span>
                </div>
                <div class="ecard-spec-item">
                    <span class="spec-lbl">Tinggi</span>
                    <span class="spec-val">{{ $profile->tinggi_badan ? $profile->tinggi_badan.' cm' : '-' }}</span>
                </div>
                <div class="ecard-spec-item">
                    <span class="spec-lbl">Gender</span>
                    <span class="spec-val">{{ $profile->gender === 'pria' ? 'L' : ($profile->gender === 'wanita' ? 'P' : '-') }}</span>
                </div>
                @if ($lookbook && $profile->ukuran_baju)
                    <div class="ecard-spec-item">
                        <span class="spec-lbl">Baju</span>
                        <span class="spec-val">{{ $profile->ukuran_baju }}</span>
                    </div>
                @endif
            </div>
        @endif

        @if ($peran)
            <div class="xcard-line"><i class="ti ti-masks-theater" aria-hidden="true"></i><span>{{ $peran }}</span></div>
        @endif
        @if ($tags->isNotEmpty())
            <div class="xcard-tags">
                @foreach ($tags->take(3) as $tag)
                    <span @class(['xtag', 'is-hit' => in_array($tag->id, $dicari)])>#{{ $tag->nama }}</span>
                @endforeach
                @if ($tags->count() > 3)
                    <span class="xtag" title="{{ $tags->slice(3)->map(fn ($t) => '#'.$t->nama)->implode(' ') }}">+{{ $tags->count() - 3 }}</span>
                @endif
            </div>
        @endif
        @if ($selesai !== null)
            <div class="xcard-line"><i class="ti ti-movie" aria-hidden="true"></i><span>{{ $selesai ? $selesai.' proyek selesai' : 'Belum pernah ikut proyek' }}</span></div>
        @endif
        @if (! empty($peringatan))
            <div class="xcard-line is-warn"><i class="ti ti-alert-triangle" aria-hidden="true"></i><span>{{ $peringatan }}</span></div>
        @endif

        <div class="xcard-btns">
            <{{ $lihatTag }} {{ new \Illuminate\View\ComponentAttributeBag($lihatAttr) }} class="btn btn-outline-brand" aria-label="Lihat profil {{ $label }}">Lihat Profil</{{ $lihatTag }}>
            @if (! empty($aksi['post']))
                <x-confirm-form :action="$aksi['post']" :method="$aksi['method'] ?? 'POST'" :message="$aksi['confirm'] ?? 'Yakin?'">
                    <button type="submit" class="btn btn-brand">{{ $aksi['label'] }}</button>
                </x-confirm-form>
            @elseif (! empty($aksi['href']))
                <a href="{{ $aksi['href'] }}" class="btn btn-brand">{{ $aksi['label'] }}</a>
            @elseif (! empty($aksi['onclick']))
                <button type="button" class="btn btn-brand" onclick="{{ $aksi['onclick'] }}">{{ $aksi['label'] }}</button>
            @endif
        </div>
        @if ($tombolWa || $tombolUndang)
            <div class="xcard-btns xcard-btns-2">
                @if ($tombolWa)
                    @include('partials.tombol-wa', ['user' => $user, 'pesanWa' => $pesanWa ?? null])
                @endif
                @if ($tombolUndang)
                    @include('partials.tombol-undang', ['user' => $user])
                @endif
            </div>
        @endif
    </div>
</article>
