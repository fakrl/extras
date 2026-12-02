@extends('layouts.app')

@section('title', $castingProject->nama_produksi)

@section('content')
@php
    $p = $castingProject;
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $tahap = $p->tahap();
    $korlap = $p->adminAssignments->filter(fn ($a) => $a->user?->isKorlap());
    $stafLain = $p->adminAssignments->reject(fn ($a) => $a->user?->isKorlap());
    // QA: "Lowongan: Dibuka" bisa menyesatkan kalau sebenarnya tidak tampil ke Extras.
    $alasanLowonganTakTerima = match (true) {
        $p->status !== 'dibuka' => null,
        $p->client_request_status !== 'disetujui' => 'client belum menyetujui',
        $p->deadline && $p->deadline->isBefore(today()) => 'deadline sudah lewat',
        $p->kuotaPenuh() => 'kuota penuh',
        default => null,
    };
@endphp

<div style="margin-bottom: 12px;">
    <a href="{{ route('admin.projects.index') }}" class="btn btn-sm btn-tonal" style="display: inline-flex; align-items: center; gap: 6px;">
        <i class="ti ti-arrow-left"></i> Daftar Proyek
    </a>
</div>

<div class="card-header-row" style="flex-wrap: wrap; gap: 10px;">
    <div>
        <div style="font-size: 18px; font-weight: 700;">
            {{ $p->nama_produksi }}
            <span class="kode-proyek">{{ $p->kode_proyek }}</span>
            @if ($tahap)
                <span class="badge {{ \App\Models\CastingProject::TAHAP_BADGES[$tahap] }}">{{ \App\Models\CastingProject::TAHAP[$tahap] }}</span>
            @endif
        </div>
        <div style="font-size: var(--fs-sm); color: var(--text-secondary);">
            {{ $p->client?->name ?? '-' }} · PIC {{ $p->admin?->name ?? '-' }} · Shooting {{ $p->rentangShooting() }}
        </div>
    </div>
    <div class="admin-project-header-actions" style="display: flex; gap: 8px; flex-wrap: wrap;">
        @can('kelola', $p)
        <a href="{{ route('admin.projects.edit', $p) }}" class="btn btn-sm btn-tonal"><i class="ti ti-pencil"></i> Edit Proyek</a>
        @endcan
        <a href="{{ route('admin.projects.applicants', $p) }}" class="btn btn-sm btn-brand"><i class="ti ti-users-group"></i> Kelola Lineup <i class="ti ti-arrow-right"></i></a>
        <a href="{{ route('invoices.show', $p) }}" class="btn btn-sm btn-tonal"><i class="ti ti-receipt"></i> Dokumen Invoice</a>
    </div>
</div>

@php $bolehKelola = auth()->user()->can('kelola', $p); @endphp
@unless ($bolehKelola)
    <div role="status" style="display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-left: 4px solid var(--warning); border-radius: var(--radius-md); background: var(--md-custom-warning-container, rgba(245,158,11,0.12)); color: var(--text-primary); font-size: var(--fs-sm); margin-bottom: 14px;">
        <i class="ti ti-lock" style="font-size: 18px; color: var(--warning);"></i>
        <div>
            <strong>Mode Lihat saja:</strong> {{ $p->admin ? "Proyek ini ditugaskan kepada {$p->admin->name}." : 'Proyek ini belum memiliki PIC.' }}
        </div>
    </div>
@endunless

@php
    $totalKuota = $p->kuota ?: 1;
    $pendaftarCount = $p->applications_count ?? $p->applications()->count();
    $negoCount = $p->applications()->where('status_partisipasi', 'nego_fee')->count();
    $dealLolosCount = $p->applications()->whereIn('status_partisipasi', ['deal', 'diajukan_ke_client', 'lolos', 'kontrak_ditandatangani', 'selesai_produksi'])->count();
    $pctFulfillment = min(100, round(($dealLolosCount / $totalKuota) * 100));
@endphp
<div class="project-quota-strip">
    <div class="pqs-stats">
        <div>
            <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Total Kuota</div>
            <div style="font-size: 18px; font-weight: 700; color: var(--text-primary);">{{ $p->kuota }} <span style="font-size: 12px; font-weight: 400; color: var(--text-muted);">orang</span></div>
        </div>
        <div>
            <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Pendaftar Masuk</div>
            <div style="font-size: 18px; font-weight: 700; color: var(--accent);">{{ $pendaftarCount }}</div>
        </div>
        <div>
            <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Diproses / Nego</div>
            <div style="font-size: 18px; font-weight: 700; color: var(--warning, #D97706);">{{ $negoCount }}</div>
        </div>
        <div>
            <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Deal / Lolos</div>
            <div style="font-size: 18px; font-weight: 700; color: var(--accent-strong, #0A4F56);">{{ $dealLolosCount }}</div>
        </div>
    </div>
    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 11.5px; color: var(--text-muted); margin-bottom: 4px;">
        <span>Progress Keterisian Kuota Proyek</span>
        <strong>{{ $pctFulfillment }}% ({{ $dealLolosCount }}/{{ $p->kuota }})</strong>
    </div>
    <div class="pqs-progress" aria-hidden="true">
        <div style="width: {{ $pctFulfillment }}%; background: var(--accent, #0F6B73); transition: width .3s ease;"></div>
    </div>
</div>

<div class="xfilter" role="tablist" aria-label="Bagian detail proyek">
    @foreach (['info' => 'Info', 'pendaftar' => 'Pendaftar', 'keuangan' => 'Keuangan', 'lampiran' => 'Lampiran', 'riwayat' => 'Riwayat'] as $key => $label)
        <a href="{{ route('admin.projects.show', [$p, 'tab' => $key === 'info' ? null : $key]) }}" role="tab"
           class="btn btn-sm {{ $tab === $key ? 'btn-brand' : '' }}" @if ($tab === $key) aria-selected="true" @endif>{{ $label }}</a>
    @endforeach
</div>

@if ($tab === 'info')
    <div class="detail-grid">
        <div class="card">
            <div class="card-title">Proyek</div>
            @foreach ([
                'Client (akun)' => $p->client ? $p->client->name.($p->client->username ? ' (@'.$p->client->username.')' : '') : '-',
                'Nama Client / PH' => $p->client?->nama_perusahaan ?: '-',
                'Admin PIC' => $p->admin?->name ?? '-',
                'Korlap' => $korlap->map(fn ($a) => $a->user->name)->implode(', ') ?: '-',
                'Staf lain' => $stafLain->map(fn ($a) => $a->user?->name)->filter()->implode(', ') ?: '-',
                'Deadline daftar' => $p->deadline?->translatedFormat('d M Y') ?? '-',
                'Kuota total' => $p->kuota.' orang',
                'Lowongan' => $p->label(),
                'Pengajuan' => ['draft' => 'Draf', 'menunggu_acc' => 'Menunggu ACC', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'][$p->client_request_status] ?? $p->client_request_status,
                'Urgent' => $p->is_urgent ? 'Ya' : 'Tidak',
                'Fee' => $p->nego_terbuka ? 'Terbuka untuk nego fee' : 'Fee tetap',
            ] as $label => $value)
                <div class="entity-card-row">
                    <span class="entity-card-row-label">{{ $label }}</span>
                    <span class="entity-card-row-value">
                        {{ $value }}
                        @if ($label === 'Lowongan' && $alasanLowonganTakTerima)
                            <span style="font-size: var(--fs-xs); color: var(--text-muted);">({{ $alasanLowonganTakTerima }})</span>
                        @endif
                    </span>
                </div>
            @endforeach
            @foreach (['Grup koordinasi' => $p->link_grup] as $label => $link)
                @if ($link)
                    <div class="entity-card-row">
                        <span class="entity-card-row-label">{{ $label }}</span>
                        <span class="entity-card-row-value"><a href="{{ $link }}" target="_blank" rel="noopener">Buka link</a></span>
                    </div>
                @endif
            @endforeach
            @if ($p->brief_catatan)
                <div style="margin-top: 10px; font-size: var(--fs-sm);"><strong>Brief:</strong> {{ $p->brief_catatan }}</div>
            @endif
        </div>

        <div class="card">
            <div class="card-title">Jadwal Shooting</div>
            @php $bolehCallsheet = auth()->user()->isSuperAdmin() || $bolehKelola; @endphp
            @forelse ($p->shootingDates as $d)
                <div class="entity-card-row">
                    <span class="entity-card-row-label">{{ $d->tanggal->translatedFormat('D, d M Y') }}</span>
                    <span class="entity-card-row-value" style="display: flex; align-items: center; gap: 8px;">
                        {{ implode(' · ', array_filter([$d->jam_mulai ? substr($d->jam_mulai, 0, 5).($d->jam_selesai ? '–'.substr($d->jam_selesai, 0, 5) : '') : null, $d->lokasi])) ?: '-' }}
                        @if ($bolehCallsheet)
                            <a href="{{ route('admin.callsheet.show', [$p, $d->tanggal->toDateString()]) }}" class="btn btn-sm">Callsheet</a>
                        @endif
                    </span>
                </div>
            @empty
                <div style="color: var(--text-muted); font-size: var(--fs-sm);">Belum ada jadwal.</div>
            @endforelse
        </div>
    </div>

    @if ($p->bisaPortofolio() && $bolehKelola)
        <div class="card" style="margin-top: 14px;">
            <div class="card-title">Portofolio di beranda</div>
            <form method="POST" action="{{ route('admin.projects.portofolio', $p) }}">
                @csrf @method('PATCH')
                <label style="display: flex; gap: 8px; align-items: center; font-weight: 600;">
                    <input type="checkbox" name="tampil_portofolio" value="1" style="width: auto; min-height: auto; margin: 0;" @checked($p->tampil_portofolio)>
                    Tampilkan proyek ini di "Pernah dikerjakan" beranda
                </label>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0 12px; margin-top: 10px;">
                    <div>
                        <label for="portofolio_judul">Judul tampil</label>
                        <input type="text" id="portofolio_judul" name="portofolio_judul" maxlength="150" value="{{ old('portofolio_judul', $p->portofolio_judul) }}" placeholder="{{ $p->nama_produksi }}">
                    </div>
                    <div>
                        <label for="portofolio_jenis">Jenis</label>
                        <input type="text" id="portofolio_jenis" name="portofolio_jenis" maxlength="80" list="jenis-produksi" value="{{ old('portofolio_jenis', $p->portofolio_jenis) }}" placeholder="Film layar lebar">
                        <datalist id="jenis-produksi"><option value="Film layar lebar"><option value="Series"><option value="Iklan TV"><option value="FTV"><option value="Video klip"></datalist>
                    </div>
                    <div>
                        <label for="portofolio_tahun">Tahun</label>
                        <input type="number" id="portofolio_tahun" name="portofolio_tahun" min="2000" max="{{ now()->year + 1 }}" inputmode="numeric" value="{{ old('portofolio_tahun', $p->portofolio_tahun ?? $p->shootingDates->max('tanggal')?->year) }}">
                    </div>
                </div>
                @foreach (['portofolio_judul', 'portofolio_jenis', 'portofolio_tahun'] as $f)
                    @error($f)<span class="field-error">{{ $message }}</span>@enderror
                @endforeach
                <label style="display: flex; gap: 8px; align-items: center;">
                    <input type="checkbox" name="tampilkan_nama_client" value="1" style="width: auto; min-height: auto; margin: 0;" @checked($p->tampilkan_nama_client)>
                    Tampilkan nama client ({{ $p->namaClient() }})
                </label>
                <p style="font-size: var(--fs-xs); color: var(--text-muted); margin: 4px 0 10px;">Nama client default disembunyikan. Centang hanya kalau client sudah setuju.</p>
                <button type="submit" class="btn btn-sm btn-brand">Simpan portofolio</button>
            </form>
        </div>
    @endif

    <div class="card" style="margin-top: 14px;">
        <div class="card-title">Peran</div>
        <div class="table-container">
            <table>
                <thead><tr><th>Peran</th><th>Kuota</th><th>Budget Client</th><th>Jam panggil</th><th>Tag dicari</th></tr></thead>
                <tbody>
                    @forelse ($p->classes as $k)
                        <tr>
                            <td><strong>{{ $k->nama_kelas }}</strong>
                                @if ($k->kriteria)<div style="font-size: var(--fs-xs); color: var(--text-secondary);">{{ $k->kriteria }}</div>@endif</td>
                            <td>{{ $k->kuota_kelas }}</td>
                            <td>{{ $k->budget_client !== null ? $rp($k->budget_client) : 'Belum diatur' }}</td>
                            <td>{{ $k->jam_callingan ? substr($k->jam_callingan, 0, 5) : '-' }}</td>
                            <td>
                                <div class="xcard-tags">
                                    @forelse ($k->categories as $tag)
                                        <span class="xtag">#{{ $tag->nama }}</span>
                                    @empty
                                        <span style="color: var(--text-muted);">-</span>
                                    @endforelse
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align: center; color: var(--text-muted);">Belum ada peran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif ($tab === 'pendaftar')
    @php
        $listPendaftar = $pendaftar instanceof \Illuminate\Support\Collection && $pendaftar->first() instanceof \Illuminate\Support\Collection ? $pendaftar->flatten() : $pendaftar;
    @endphp
    <div style="background: var(--md-surface-container, var(--bg-card)); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 12px 16px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div>
            <div style="font-size: 13.5px; font-weight: 600; color: var(--text-primary);"><i class="ti ti-info-circle"></i> Ringkasan Pendaftar ({{ $listPendaftar->count() }} orang / kuota {{ $p->kuota }})</div>
            <div style="font-size: var(--fs-xs); color: var(--text-secondary); margin-top: 2px;">
                Menampilkan ringkasan pendaftar. Untuk memfilter tag, mengatur grade, dan memproses seleksi massal, gunakan tombol <strong>[Kelola Lineup]</strong>.
            </div>
        </div>
        <a href="{{ route('admin.projects.applicants', $p) }}" class="btn btn-sm btn-brand"><i class="ti ti-users-group"></i> Kelola Lineup <i class="ti ti-arrow-right"></i></a>
    </div>

    @if ($listPendaftar->isNotEmpty())
        <div class="xgrid">
            @foreach ($listPendaftar as $app)
                @include('partials.extras-card', [
                    'profile' => $app->extras,
                    'aplikasi' => $app,
                    'favorit' => true,
                    'sub' => implode(' · ', array_filter([$app->extras->user->name ?? null, $app->grade ? 'Grade '.$app->grade : null])),
                    'lihat' => ['href' => route('admin.extras.profil', $app->extras->user_id), 'data-profil-modal' => true, 'data-aksi-url' => $diLineup = route('admin.projects.applicants', [$p, 'status' => $app->status_partisipasi]).'#app-'.$app->id, 'data-aksi-label' => 'Proses'],
                    'aksi' => ['label' => 'Proses', 'href' => $diLineup],
                ])
            @endforeach
        </div>
    @else
        <div class="card" style="text-align: center; color: var(--text-muted); padding: 30px 0;">Belum ada pendaftar.</div>
    @endif

@elseif ($tab === 'lampiran')
    @include('partials.project-attachments', ['project' => $p])

@elseif ($tab === 'riwayat')
    <div class="card">
        <div class="card-title">Riwayat Aktivitas</div>
        @forelse ($riwayat as $log)
            @php $url = $log->subjectUrl(); @endphp
            <{{ $url ? 'a' : 'div' }} @if ($url) href="{{ $url }}" @endif class="dash-row" style="color: inherit; text-decoration: none; flex-wrap: wrap;">
                <div style="min-width: 0;">
                    <div>{{ $log->description }}</div>
                    <div class="dash-sub">
                        {{ $log->user ? ($log->user->username ? '@'.$log->user->username : $log->user->name) : 'Sistem' }}
                        &middot; {{ \App\Models\ActivityLog::actionLabel($log->action) }}
                        &middot; {{ $log->created_at->locale('id')->diffForHumans() }}
                    </div>
                </div>
            </{{ $url ? 'a' : 'div' }}>
        @empty
            <x-kosong teks="Belum ada aktivitas tercatat untuk proyek ini." />
        @endforelse
        <x-pagination-bar :paginator="$riwayat" :pilihan="\App\Support\PerHalaman::TABEL" />
    </div>

@else
    @php
        $inv = $p->invoices->first();
        $lunas = $inv?->isLunas();
        $nominalInv = (int) ($inv?->nominal ?? $usulanInvoice);
    @endphp
    <div class="card cf-seksi">
        <div class="card-title">Invoice Client</div>
        <div class="table-container">
            <table>
                <thead><tr><th>Invoice</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    <tr>
                        <td>
                            <a href="{{ route('invoices.show', $p) }}">Invoice {{ $p->nama_produksi }}</a>
                            @if ($inv?->pdf_path)
                                · <a href="{{ route('invoices.download-pdf', [$p, 'preview' => 1]) }}" target="_blank" title="Pratinjau PDF">PDF</a> (<a href="{{ route('invoices.download-pdf', $p) }}" title="Unduh PDF"><i class="ti ti-download" style="font-size: 0.8rem;"></i></a>)
                            @endif
                            @if (! $inv?->nominal && ! $lunas)
                                <div style="font-size: var(--fs-xs); color: var(--text-muted);">Nominal belum diisi · usulan dari rincian peran, bisa diedit</div>
                            @endif
                        </td>
                        <td>
                            @if ($lunas)
                                {{ $rp($inv->nominal) }}
                            @elseif ($bolehKelola)
                                <form method="POST" action="{{ route('admin.projects.invoice-nominal', $p) }}" style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    @csrf @method('PATCH')
                                    <input type="number" name="nominal" value="{{ old('nominal', $nominalInv) }}" min="0" step="1" required aria-label="Nominal invoice" style="width: 140px; margin: 0; min-height: 32px;">
                                    <button type="submit" class="btn btn-sm">Simpan Nominal</button>
                                </form>
                            @else
                                <span class="tp-kosong">Rahasia · bukan proyek Anda</span>
                            @endif
                        </td>
                        <td>
                            @if ($lunas)
                                <span class="badge badge-aktif">Lunas</span>
                                <div style="font-size: var(--fs-xs); color: var(--text-muted);">{{ $inv->dibayar_at?->translatedFormat('d M Y H:i') }}</div>
                            @else
                                <span class="badge badge-info">Belum lunas</span>
                            @endif
                        </td>
                        <td>
                            @if (! $lunas && $bolehKelola)
                                <x-confirm-form :action="route('admin.projects.invoice-lunas', $p)" method="PATCH" message="Tandai invoice ini lunas? Nominal tersimpan dan tidak bisa dibatalkan dari sini.">
                                    <input type="hidden" name="nominal" value="{{ $nominalInv }}">
                                    <button type="submit" class="btn btn-sm btn-brand">Tandai Lunas</button>
                                </x-confirm-form>
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card cf-seksi">
        <div class="card-title">Honor Extras</div>
        <p style="font-size: var(--fs-xs); color: var(--text-muted); margin: 0 0 8px;">{{ $p->payments->whereNotNull('ditransfer_at')->count() }} dari {{ $p->payments->count() }} sudah ditransfer · Total {{ $rp($p->payments->sum(fn ($x) => $x->nominalTotal())) }}</p>
        @php $shootingTerakhir = $p->shootingDates->max('tanggal'); @endphp
        <div class="table-container">
            <table>
                <thead><tr><th>Extras</th><th>Peran</th><th>Nominal (pokok + add-on)</th><th>Status</th><th>Usia</th><th></th></tr></thead>
                <tbody>
                    @forelse ($p->payments as $pay)
                        @php $app = $pay->projectApplication; @endphp
                        <tr>
                            <td>{{ $app?->extras?->user?->username ? '@'.$app->extras->user->username : ($app?->extras?->user?->name ?? '-') }}</td>
                            <td>{{ $app?->castingProjectClass?->nama_kelas ?: ($app?->karakter ?: '-') }}</td>
                            <td>{{ $rp($pay->nominalTotal()) }}</td>
                            <td><x-status-badge :model="$pay" /></td>
                            <td>
                                @if ($pay->status === 'belum_dibayar' && $shootingTerakhir)
                                    @php $usiaHari = (int) floor(max(0, \Illuminate\Support\Carbon::parse($shootingTerakhir)->diffInDays(now()))); @endphp
                                    <span class="badge {{ $usiaHari >= 14 ? 'badge-urgent' : ($usiaHari >= 7 ? 'badge-pending' : 'badge-netral') }}">H+{{ $usiaHari }}</span>
                                @else
                                    <span style="color: var(--text-muted);">-</span>
                                @endif
                            </td>
                            <td>@if ($app)<a href="{{ route('payments.show', $app) }}" class="btn btn-sm {{ $pay->bisaDitransfer() && $bolehKelola ? 'btn-brand' : '' }}">{{ $pay->bisaDitransfer() && $bolehKelola ? 'Transfer' : 'Lihat' }}</a>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align: center; color: var(--text-muted);">Belum ada honor Extras.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card cf-seksi">
        <div class="card-title">Honor Staf <span style="font-weight: 400; font-size: var(--fs-xs); color: var(--text-muted);">· Total {{ $rp($p->payrolls->sum(fn ($x) => $x->nominalTotal())) }}</span></div>
        <div class="table-container">
            <table>
                <thead><tr><th>Staf</th><th>Peran</th><th>Nominal</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($p->payrolls as $payroll)
                        @php $staf = $payroll->assignment?->user; @endphp
                        <tr>
                            <td>{{ $staf?->name ?? '-' }}</td>
                            <td>{{ $staf?->label() ?? '-' }}</td>
                            <td>{{ $rp($payroll->nominalTotal()) }}</td>
                            <td>
                                @if ($payroll->isDibayar())
                                    <span class="badge badge-aktif">Sudah Dibayar</span>
                                    <div style="font-size: var(--fs-xs); color: var(--text-muted);">{{ $payroll->dibayar_at?->translatedFormat('d M Y H:i') }}</div>
                                @else
                                    <span class="badge badge-netral">Belum Dibayar</span>
                                @endif
                            </td>
                            <td>
                                @if ($payroll->pdf_slip_path)
                                    <div style="display: inline-flex; gap: 4px; margin-bottom: 4px;">
                                        <a href="{{ route('admin.payrolls.slip.viewer', $payroll) }}" class="btn btn-sm btn-tonal" title="Pratinjau Slip"><i class="ti ti-eye"></i></a>
                                        <a href="{{ route('admin.payrolls.slip', $payroll) }}" class="btn btn-sm" title="Unduh Slip"><i class="ti ti-download"></i> Slip</a>
                                    </div>
                                @endif
                                @unless ($payroll->isDibayar())
                                    @if ($payroll->assignment?->user_id === auth()->id() && ! auth()->user()->isSuperAdmin())
                                        <span style="font-size: var(--fs-xs); color: var(--text-muted);">Honor sendiri, dibayar oleh Super Admin.</span>
                                    @elseif (auth()->user()->isSuperAdmin())
                                        <x-confirm-form :action="route('super-admin.payrolls.tandai-dibayar', $payroll)" method="PATCH" message="Tandai honor {{ $staf?->name }} sebesar {{ $rp($payroll->nominalTotal()) }} sudah dibayarkan?">
                                            <button type="submit" class="btn btn-sm btn-brand">Tandai Dibayar</button>
                                        </x-confirm-form>
                                    @endif
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align: center; color: var(--text-muted);">Belum ada honor staf.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (auth()->user()->isSuperAdmin() && ! auth()->user()->modeSa())
            <div style="margin-top: 16px; font-weight: 600; font-size: var(--fs-sm);">Penugasan Staf</div>
            <div class="table-container">
                <table>
                    <thead><tr><th>Staf</th><th>Penugasan</th><th>Komponen Tambahan</th></tr></thead>
                    <tbody>
                        @forelse ($p->adminAssignments as $a)
                            @php $gaji = $p->payrolls->firstWhere('admin_project_assignment_id', $a->id); @endphp
                            <tr>
                                <td>{{ $a->user?->name ?? '-' }}<div style="font-size: var(--fs-xs); color: var(--text-muted);">{{ $a->user?->label() }}</div></td>
                                <td>
                                    @if ($a->status_log === 'selesai')
                                        <span class="badge badge-aktif">Selesai</span>
                                    @else
                                        <span class="badge badge-info">Berjalan</span>
                                        <x-confirm-form :action="route('super-admin.assignments.complete', $a)" message="Tandai penugasan {{ $a->user?->name }} selesai? Slip honor {{ $rp($a->user?->honor_nominal ?? 0) }} akan dibuat.">
                                            <button type="submit" class="btn btn-sm btn-brand" style="margin-top: 6px;">Tandai Selesai</button>
                                        </x-confirm-form>
                                    @endif
                                </td>
                                <td>
                                    @if ($gaji)
                                        @foreach ($gaji->addons as $addon)
                                            <div style="font-size: var(--fs-xs);">{{ $addon->label }}: {{ $rp($addon->nominal) }}</div>
                                        @endforeach
                                        <x-confirm-form :action="route('super-admin.payrolls.addon', $gaji)" message="Tambah komponen honor untuk {{ $a->user?->name }}?" style="display: flex; gap: 6px; flex-wrap: wrap; margin-top: 6px;">
                                            <input type="text" name="label" placeholder="Label" maxlength="255" required style="margin: 0; flex: 1; min-width: 120px;">
                                            <input type="number" name="nominal" placeholder="Rp" min="0" required style="margin: 0; width: 110px;">
                                            <button type="submit" class="btn btn-sm">Tambah</button>
                                        </x-confirm-form>
                                    @else
                                        <span style="color: var(--text-muted); font-size: var(--fs-xs);">Tersedia setelah ditandai selesai.</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" style="text-align: center; color: var(--text-muted);">Belum ada staf ditugaskan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($stafTersedia->isNotEmpty())
                <x-confirm-form :action="route('super-admin.assignments.assign', $p)" message="Tugaskan staf terpilih ke proyek ini?" style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px;">
                    <select name="user_id" required style="margin: 0; flex: 1; min-width: 180px;">
                        <option value="">Pilih Admin/Korlap</option>
                        @foreach ($stafTersedia as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->label() }})</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-brand">Tugaskan</button>
                </x-confirm-form>
            @endif
        @endif
    </div>

    <div class="card cf-seksi">
        <div class="card-title">Biaya Lain-lain <span style="font-weight: 400; font-size: var(--fs-xs); color: var(--text-muted);">· Total {{ $rp($p->expenses->sum("nominal")) }}</span></div>
        <div class="table-container">
            <table>
                <thead><tr><th>Tanggal</th><th>Keterangan</th><th>Nominal</th><th>Dicatat</th><th></th></tr></thead>
                <tbody>
                    @forelse ($p->expenses as $b)
                        <tr>
                            <td>{{ $b->tanggal->translatedFormat('d M Y') }}</td>
                            <td>{{ $b->label }}</td>
                            <td>{{ $rp($b->nominal) }}</td>
                            <td>{{ $b->pembuat?->name ?? '-' }}</td>
                            <td>
                                @if ($bolehKelola && (auth()->user()->isSuperAdmin() || (int) $b->created_by === auth()->id()))
                                    <x-confirm-form :action="route('admin.expenses.destroy', $b)" method="DELETE" :message="'Hapus biaya '.$b->label.'?'">
                                        <button type="submit" class="btn btn-sm btn-danger-outline">Hapus</button>
                                    </x-confirm-form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align: center; color: var(--text-muted);">Belum ada biaya lain-lain.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($p->client_request_status === 'disetujui' && $bolehKelola)
            <form method="POST" action="{{ route('admin.projects.expenses.store', $p) }}" class="form-row" style="margin-top: 12px; align-items: flex-end;">
                @csrf
                <div><label for="biaya-label">Keterangan <span class="wajib" aria-hidden="true">*</span></label><input type="text" id="biaya-label" name="label" maxlength="255" required placeholder="mis. Konsumsi, transport" value="{{ old('label') }}"></div>
                <div><label for="biaya-nominal">Nominal (Rp) <span class="wajib" aria-hidden="true">*</span></label><input type="number" id="biaya-nominal" name="nominal" min="1" step="1" required value="{{ old('nominal') }}"></div>
                <div><label for="biaya-tanggal">Tanggal <span class="wajib" aria-hidden="true">*</span></label><input type="date" id="biaya-tanggal" name="tanggal" required value="{{ old('tanggal', today()->toDateString()) }}"></div>
                <div style="flex: 0 0 auto;"><button type="submit" class="btn btn-brand">+ Tambah Biaya</button></div>
            </form>
        @endif
    </div>
@endif

<style>
    .detail-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 14px; }
    .cf-seksi { margin-bottom: 14px; }
    .cf-seksi td { white-space: nowrap; }
</style>
@endsection
