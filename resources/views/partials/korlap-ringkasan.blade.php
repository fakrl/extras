@php
    $absensi = fn ($projectId, $tanggalId) => route('admin.attendance.index', ['project' => $projectId, 'tanggal' => $tanggalId], false);
    $tag = $masuk ? 'button' : 'a';
    $klik = fn ($url) => $masuk ? 'type="submit" form="mon-masuk" name="ke" value="'.e($url).'"' : 'href="'.e($url).'"';
    $adaAntrean = ! empty($menunggu) && $menunggu->isNotEmpty();

    $statKorlap = $statKorlap ?? [
        'proyek_aktif_count' => ($hari['Hari ini'] ?? collect())->concat($hari['Besok'] ?? collect())->count(),
        'total_panggilan' => (int) ($hari['Hari ini'] ?? collect())->concat($hari['Besok'] ?? collect())->sum(fn ($sd) => $sd->rekap['total'] ?? 0),
        'total_hadir' => (int) ($hari['Hari ini'] ?? collect())->concat($hari['Besok'] ?? collect())->sum(fn ($sd) => $sd->rekap['hadir'] ?? 0),
        'total_menunggu_val' => (int) ($hari['Hari ini'] ?? collect())->concat($hari['Besok'] ?? collect())->sum(fn ($sd) => $sd->rekap['menunggu_validasi'] ?? 0),
        'total_tidak_hadir' => (int) ($hari['Hari ini'] ?? collect())->concat($hari['Besok'] ?? collect())->sum(fn ($sd) => $sd->rekap['tidak_hadir'] ?? 0),
        'total_belum_absen' => (int) ($hari['Hari ini'] ?? collect())->concat($hari['Besok'] ?? collect())->sum(fn ($sd) => $sd->rekap['belum'] ?? 0),
        'tingkat_kehadiran' => (($hari['Hari ini'] ?? collect())->concat($hari['Besok'] ?? collect())->sum(fn ($sd) => $sd->rekap['total'] ?? 0) > 0)
            ? (int) round((($hari['Hari ini'] ?? collect())->concat($hari['Besok'] ?? collect())->sum(fn ($sd) => $sd->rekap['hadir'] ?? 0) / ($hari['Hari ini'] ?? collect())->concat($hari['Besok'] ?? collect())->sum(fn ($sd) => $sd->rekap['total'] ?? 0)) * 100)
            : 0,
        'menunggu_count' => count($menunggu ?? []),
        'catatan_count' => count($catatan ?? []),
        'catatan_sanksi' => collect($catatan ?? [])->where('jenis', 'sanksi')->count(),
        'catatan_info' => collect($catatan ?? [])->where('jenis', '!=', 'sanksi')->count(),
    ];
@endphp

@once
@push('styles')
<style>
.korlap-dash-grid { display: grid; gap: 16px; grid-template-areas: "stats" "shooting" "menunggu" "catatan"; }
.korlap-dash-grid.has-antrean { grid-template-areas: "menunggu" "stats" "shooting" "catatan"; }
.korlap-dash-grid > * { min-width: 0; }
@media (min-width: 1100px) {
    .korlap-dash-grid, .korlap-dash-grid.has-antrean {
        grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
        grid-template-areas: "stats stats" "shooting menunggu" "shooting catatan";
    }
}
@media (max-width: 640px) {
    .korlap-pulse-strip {
        display: flex !important;
        flex-wrap: nowrap !important;
        overflow-x: auto !important;
        gap: 10px !important;
        padding-bottom: 4px !important;
        -webkit-overflow-scrolling: touch;
    }
    .korlap-pulse-strip > .dash-stat-card {
        flex: 0 0 230px !important;
    }
}
</style>
@endpush
@endonce

@if ($adaAntrean)
    <div class="korlap-alert-strip">
        <span style="display: inline-flex; align-items: center; gap: 8px;">
            <i class="ti ti-camera-check" style="font-size: 18px;"></i>
            <strong>{{ $menunggu->count() }} Presensi Selfie Menunggu Validasi Lapangan</strong>
        </span>
        <span class="label-editorial-sm" style="background: rgba(0,0,0,0.06); padding: 3px 8px; border-radius: 999px;">
            Prioritas Set
        </span>
    </div>
@endif

<div class="korlap-dash-grid {{ $adaAntrean ? 'has-antrean' : '' }}">
{{-- 4 Kartu Metrik Lapangan Korlap --}}
<div class="dash-pulse-strip korlap-pulse-strip" style="grid-area: stats; margin-bottom: 0;">
    <div class="dash-stat-card" tabindex="0">
        <div>
            <div style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); font-weight: 600;">
                <i class="ti ti-movie"></i> Proyek Lapangan Aktif
            </div>
            <div style="font-size: 22px; font-weight: 700; color: var(--text-primary); margin: 4px 0 2px;">
                {{ $statKorlap['proyek_aktif_count'] }} Jadwal
            </div>
            <div style="font-size: 12px; color: var(--text-secondary);">
                Hari ini &amp; besok ditugaskan
            </div>
        </div>
    </div>

    <div class="dash-stat-card" tabindex="0">
        <div>
            <div style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); font-weight: 600;">
                <i class="ti ti-user-check"></i> Tingkat Kehadiran
            </div>
            @php
                $kehadiranPct = min(100, max(0, $statKorlap['tingkat_kehadiran']));
                $ringKehadiranLen = round(($kehadiranPct / 100) * 188.5, 1);
                $colorKehadiran = $kehadiranPct >= 80 ? '#15803D' : ($kehadiranPct >= 50 ? '#D97706' : '#DC2626');
            @endphp
            <div class="dash-viz-body">
                <div class="viz-ring-wrap" title="Tingkat Kehadiran: {{ $kehadiranPct }}%">
                    <svg class="viz-ring-svg" viewBox="0 0 76 76" aria-hidden="true">
                        <circle cx="38" cy="38" r="30" stroke="var(--surface-2, rgba(0,0,0,0.06))" stroke-width="7" fill="none" />
                        <circle cx="38" cy="38" r="30" stroke="{{ $colorKehadiran }}" stroke-width="7" stroke-dasharray="{{ $ringKehadiranLen }} 188.5" stroke-linecap="round" fill="none" />
                    </svg>
                    <div class="viz-center-label">
                        <span class="viz-center-num">{{ $kehadiranPct }}%</span>
                        <span class="viz-center-sub">Hadir</span>
                    </div>
                </div>
                <div class="viz-legend">
                    <div class="viz-legend-row">
                        <span class="viz-legend-label"><span class="viz-dot" style="background: #15803D;"></span>Hadir</span>
                        <strong class="viz-legend-val">{{ $statKorlap['total_hadir'] }}/{{ $statKorlap['total_panggilan'] }}</strong>
                    </div>
                    <div class="viz-legend-row">
                        <span class="viz-legend-label"><span class="viz-dot" style="background: #D97706;"></span>Validasi</span>
                        <strong class="viz-legend-val">{{ $statKorlap['total_menunggu_val'] }}</strong>
                    </div>
                    <div class="viz-legend-row">
                        <span class="viz-legend-label"><span class="viz-dot" style="background: #DC2626;"></span>Tidak Hadir</span>
                        <strong class="viz-legend-val">{{ $statKorlap['total_tidak_hadir'] }}</strong>
                    </div>
                    <div class="viz-legend-row">
                        <span class="viz-legend-label"><span class="viz-dot" style="background: #64748B;"></span>Belum Absen</span>
                        <strong class="viz-legend-val">{{ $statKorlap['total_belum_absen'] }}</strong>
                    </div>
                </div>
            </div>
        </div>
        <span class="info-hint" title="Klik untuk rincian / kunci pop-up"><i class="ti ti-info-circle"></i></span>
        <div class="dash-hover-popover">
            <div class="dash-popover-header">
                <span class="dash-popover-title">Rincian Kehadiran Lapangan</span>
                <button type="button" class="dash-popover-close" aria-label="Tutup"><i class="ti ti-x"></i></button>
            </div>
            <div class="popover-row"><span>Hadir Tervalidasi</span><strong>{{ $statKorlap['total_hadir'] }}</strong></div>
            <div class="popover-row"><span>Menunggu Validasi</span><strong>{{ $statKorlap['total_menunggu_val'] }}</strong></div>
            <div class="popover-row"><span>Tidak Hadir</span><strong>{{ $statKorlap['total_tidak_hadir'] }}</strong></div>
            <div class="popover-row"><span>Belum Diabsen</span><strong>{{ $statKorlap['total_belum_absen'] }}</strong></div>
        </div>
    </div>

    <div class="dash-stat-card" tabindex="0" style="{{ $statKorlap['menunggu_count'] > 0 ? 'border-color: var(--warning, #D97706);' : '' }}">
        <div>
            <div style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); font-weight: 600;">
                <i class="ti ti-camera"></i> Antrean Validasi Selfie
            </div>
            <div data-motion-roll style="font-size: 22px; font-weight: 700; color: {{ $statKorlap['menunggu_count'] > 0 ? 'var(--warning, #D97706)' : 'var(--text-primary)' }}; margin: 4px 0 2px;">
                {{ $statKorlap['menunggu_count'] }}
            </div>
            <div style="font-size: 12px; color: var(--text-secondary);">
                {{ $statKorlap['menunggu_count'] > 0 ? 'Perlu diverifikasi sekarang' : 'Semua presensi beres' }}
            </div>
        </div>
    </div>

    <div class="dash-stat-card" tabindex="0">
        <div>
            <div style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); font-weight: 600;">
                <i class="ti ti-notes"></i> Catatan Lapangan
            </div>
            <div data-motion-roll style="font-size: 22px; font-weight: 700; color: var(--text-primary); margin: 4px 0 2px;">
                {{ $statKorlap['catatan_count'] }}
            </div>
            <div style="font-size: 12px; color: var(--text-secondary);">
                {{ $statKorlap['catatan_sanksi'] }} Peringatan/Sanksi · {{ $statKorlap['catatan_info'] }} Info
            </div>
        </div>
        <span class="info-hint" title="Klik untuk rincian / kunci pop-up"><i class="ti ti-info-circle"></i></span>
        <div class="dash-hover-popover">
            <div class="dash-popover-header">
                <span class="dash-popover-title">Distribusi Catatan Lapangan</span>
                <button type="button" class="dash-popover-close" aria-label="Tutup"><i class="ti ti-x"></i></button>
            </div>
            <div class="popover-row"><span>Peringatan / Sanksi</span><strong>{{ $statKorlap['catatan_sanksi'] }}</strong></div>
            <div class="popover-row"><span>Informasi / Catatan Umum</span><strong>{{ $statKorlap['catatan_info'] }}</strong></div>
        </div>
    </div>
</div>

    <div class="card" style="grid-area: shooting; margin: 0;">
        <div class="card-title">Shooting hari ini &amp; besok</div>
        @foreach ($hari as $judul => $jadwal)
            <div style="font-size: 13px; font-weight: 600; margin: {{ $loop->first ? '0' : '14px' }} 0 4px;">
                {{ $judul }} <span class="dash-sub">&middot; {{ ($loop->first ? today() : today()->addDay())->translatedFormat('l, d M Y') }}</span>
            </div>
            @forelse ($jadwal as $sd)
                @php
                    $r = $sd->rekap;
                    $pct = fn ($n) => $r['total'] ? round($n / $r['total'] * 100, 1) : 0;
                    $korlap = $sd->castingProject->adminAssignments->filter(fn ($a) => $a->user?->isKorlap())->map(fn ($a) => $a->user->name);
                @endphp
                <{{ $tag }} {!! $klik($absensi($sd->casting_project_id, $sd->id)) !!} class="dash-row mon-row" data-shooting="{{ $sd->id }}">
                    <div style="min-width: 0; flex: 1;">
                        <strong>{{ $sd->castingProject->nama_produksi }}</strong>
                        <div class="dash-sub">
                            <i class="ti ti-map-pin"></i> {{ $sd->lokasi ?: 'Lokasi belum diisi' }}
                            &bull; <i class="ti ti-clock"></i> {{ $sd->jam_mulai ? substr($sd->jam_mulai, 0, 5) : '--:--' }}{{ $sd->jam_selesai ? '-'.substr($sd->jam_selesai, 0, 5) : '' }}
                            &bull; Korlap: {{ $korlap->isNotEmpty() ? $korlap->join(', ') : 'belum ditugaskan' }}
                        </div>
                        <div style="font-size: 13px; margin-top: 4px;">
                            <strong>{{ $r['hadir'] }}/{{ $r['total'] }} hadir</strong> &middot; {{ $r['menunggu_validasi'] }} menunggu validasi &middot; {{ $r['tidak_hadir'] }} tidak hadir
                            @if ($r['belum'])<span class="dash-sub">&middot; {{ $r['belum'] }} belum diabsen</span>@endif
                        </div>
                        @if ($r['total'] > 0)
                            <div class="dash-sub" style="margin-top: 3px; font-size: 11.5px;">
                                <i class="ti ti-activity"></i> Kesiapan Set: <strong>{{ $pct($r['hadir']) }}%</strong> Siap
                            </div>
                        @endif
                        <div class="mon-bar" aria-hidden="true">
                            <span class="is-hadir" style="width: {{ $pct($r['hadir']) }}%;"></span>
                            <span class="is-tunggu" style="width: {{ $pct($r['menunggu_validasi']) }}%;"></span>
                            <span class="is-absen" style="width: {{ $pct($r['tidak_hadir']) }}%;"></span>
                        </div>
                    </div>
                </{{ $tag }}>
                @unless ($masuk)
                    <div style="padding: 0 0 10px; display: flex; justify-content: flex-end; gap: 8px;">
                        <a href="{{ route('admin.attendance.index', ['project' => $sd->casting_project_id, 'tanggal' => $sd->id]) }}" class="btn btn-sm btn-brand">
                            <i class="ti ti-clipboard-check"></i> Kelola Absensi Extras
                        </a>
                        <a href="{{ route('admin.callsheet.show', [$sd->castingProject, $sd->tanggal->toDateString()]) }}" class="btn btn-sm">
                            <i class="ti ti-file-text"></i> Callsheet
                        </a>
                    </div>
                @endunless
            @empty
                <div class="dash-sub" style="padding: 8px 0;">
                    Tidak ada shooting {{ strtolower($judul) }}.
                    @if ($loop->first && $terdekat)
                        Shooting terdekat: <strong>{{ $terdekat->castingProject?->nama_produksi }}</strong>, {{ $terdekat->tanggal->translatedFormat('l, d M Y') }}.
                    @endif
                </div>
            @endforelse
        @endforeach
    </div>

    <div class="card" style="grid-area: menunggu; margin: 0;">
            <div class="card-title">Menunggu validasi @if ($menunggu->isNotEmpty())<span class="badge badge-netral" style="margin-left: 8px;">{{ $menunggu->count() }}</span>@endif</div>
            <div style="display: flex; flex-direction: column; gap: 8px; margin-top: 8px;">
            @forelse ($menunggu as $a)
                <{{ $tag }} {!! $klik($absensi($a->projectApplication?->casting_project_id, $a->event_shooting_date_id).'#app-'.$a->project_application_id) !!} class="dash-row mon-row korlap-selfie-card" style="justify-content: flex-start; flex-wrap: nowrap; gap: 12px; align-items: center; text-decoration: none; padding: 12px;">
                    @if ($a->foto_path)
                        <img src="{{ route('admin.absensi.foto', $a) }}" alt="Selfie" class="mon-foto" loading="lazy" style="border-radius: var(--radius-sm); border: 1px solid var(--md-outline-hairline); flex-shrink: 0;">
                    @else
                        <span class="mon-foto" style="display: flex; align-items: center; justify-content: center; color: var(--text-muted); border-radius: var(--radius-sm); border: 1px solid var(--md-outline-hairline); flex-shrink: 0;"><i class="ti ti-user"></i></span>
                    @endif
                    <div style="min-width: 0; flex: 1;">
                        <strong style="color: var(--text-primary); display: block; font-size: 13.5px;">{{ $a->projectApplication?->extras?->user?->name ?? 'Extras' }}</strong>
                        <div class="dash-sub" style="font-size: 12px;">{{ $a->projectApplication?->castingProject?->nama_produksi }}</div>
                        <div style="display: flex; align-items: center; gap: 6px; margin-top: 4px; flex-wrap: wrap;">
                            <span class="dash-sub" style="font-size: 11px;">{{ $a->created_at->format('H:i') }} &middot; {{ $a->created_at->translatedFormat('d M') }}</span>
                        </div>
                    </div>
                    <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 4px; flex-shrink: 0;">
                        <span class="btn btn-sm btn-tonal" style="min-height: 44px; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; padding: 0 12px; pointer-events: none;">Validasi <i class="ti ti-arrow-right" style="margin-left: 4px;"></i></span>
                    </div>
                </{{ $tag }}>
            @empty
                <div class="dash-aman" role="status"><i class="ti ti-circle-check"></i> Tidak ada selfie yang menunggu validasi.</div>
            @endforelse
            </div>
        </div>

        <div class="card" style="grid-area: catatan; margin: 0;">
            <div class="card-title">Catatan lapangan terbaru</div>
            @forelse ($catatan as $c)
                <div class="dash-row">
                    <div style="min-width: 0; flex: 1;">
                        <span class="badge {{ $c->jenis === 'sanksi' ? 'badge-tolak' : 'badge-info' }}">{{ ucfirst($c->jenis) }}</span>
                        {{ \Illuminate\Support\Str::limit($c->isi, 90) }}
                        <div class="dash-sub">{{ $c->korlap?->name ?? 'Staf' }} <i class="ti ti-arrow-right"></i> {{ $c->projectApplication?->extras?->user?->name ?? 'Extras' }} &bull; {{ $c->projectApplication?->castingProject?->nama_produksi }} &bull; {{ $c->created_at->diffForHumans() }}</div>
                    </div>
                </div>
            @empty
                <div class="dash-sub" style="padding: 8px 0;">Belum ada catatan lapangan.</div>
            @endforelse
        </div>
</div>
