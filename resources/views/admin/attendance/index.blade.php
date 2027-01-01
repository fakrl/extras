@extends('layouts.app')

@section('title', 'Absensi Lapangan')

@push('styles')
<style>
.absen-layout { display: grid; gap: 16px; align-items: start; grid-template-areas: "controls" "jadwal" "perlu" "main"; }
.absen-layout > * { min-width: 0; }
.absen-controls { grid-area: controls; }
.absen-main { grid-area: main; }
.absen-perlu { grid-area: perlu; max-height: none; }
.absen-jadwal { grid-area: jadwal; }
.absen-control-fields { display: grid; gap: 10px; }
.absen-control-fields > div { display: grid; gap: 5px; }
.absen-control-fields label { margin: 0; }
.absen-roster { border: 1px solid var(--border-color); border-radius: 14px; overflow: hidden; }
.absen-roster-head, .absen-roster-row { display: grid; grid-template-columns: minmax(220px, 1.5fr) minmax(110px, .7fr) minmax(150px, auto); gap: 12px; align-items: center; }
.absen-roster-head { padding: 9px 12px; background: var(--bg-card-hover); color: var(--text-muted); font-size: 11px; font-weight: 600; text-transform: uppercase; }
.absen-roster .extras-row { margin: 0 !important; padding: 10px 12px; border: 0; border-bottom: 1px solid var(--border-color); border-radius: 0; box-shadow: none; }
.absen-roster-row > [role="cell"] { min-width: 0; }
.absen-roster-actions { display: flex; gap: 5px; flex-wrap: wrap; align-items: center; justify-content: flex-end; }
.absen-roster-actions form { margin: 0; }
.absen-roster-actions .btn-icon { width: 34px; height: 34px; min-width: 34px; padding: 0; }
@media (min-width: 1100px) {
    .absen-layout { grid-template-columns: repeat(3, minmax(0, 1fr)); grid-template-areas: "controls jadwal perlu" "main main main"; }
}
@media (max-width: 760px) {
    .absen-roster-head { display: none; }
    .absen-roster-row { grid-template-columns: minmax(0, 1fr) auto; gap: 8px; }
    .absen-roster-row [data-label]::before { content: attr(data-label) ": "; display: block; margin-bottom: 4px; color: var(--text-muted); font-size: 10px; font-weight: 600; text-transform: uppercase; }
    .absen-roster-row [data-label="Foto Selfie"] { grid-column: 1; }
    .absen-roster-actions { grid-column: 2; grid-row: 1 / span 2; }
}
</style>
@endpush

@section('content')
<div style="margin-bottom: 12px;">
    <a href="{{ request('project') ? route('admin.projects.show', request('project')) : route('admin.projects.index') }}" class="btn btn-sm btn-tonal" style="display: inline-flex; align-items: center; gap: 6px;">
        <i class="ti ti-arrow-left"></i> Kembali
    </a>
</div>
<div style="font-size: 16px; font-weight: 600; margin-bottom: 2px;">Absensi Lapangan</div>
<p style="color: var(--text-secondary); margin: 0 0 16px; font-size: 13.5px;">
    Tandai hadir/tidak hadir Extras per tanggal shooting.
</p>

<div class="absen-layout">
<form method="GET" action="{{ route('admin.attendance.index') }}" class="card absen-controls" style="margin: 0;">
    <div class="absen-control-fields">
    <div>
        <label for="pilih-proyek">Proyek</label>
        <select name="project" id="pilih-proyek" onchange="this.form.submit()">
            @foreach ($projects as $p)
                <option value="{{ $p->id }}" @selected($castingProject?->id === $p->id)>{{ $p->kode_proyek }} · {{ $p->nama_produksi }} {{ $p->client ? "({$p->namaClient()})" : "" }}</option>
            @endforeach
        </select>
    </div>
    @if ($castingProject && $castingProject->shootingDates->isNotEmpty())
        <div>
            <label for="pilih-tanggal">Tanggal Shooting</label>
            <select name="tanggal" id="pilih-tanggal" onchange="this.form.submit()">
                @foreach ($castingProject->shootingDates as $tgl)
                    <option value="{{ $tgl->id }}" @selected($shootingDate?->id === $tgl->id)>
                        {{ $tgl->tanggal->translatedFormat('d M Y') }}{{ match ($tgl->tanggal->toDateString()) { $today => ' (Hari Ini)', now()->subDay()->toDateString() => ' (Kemarin)', now()->addDay()->toDateString() => ' (Besok)', default => '' } }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif
    </div>
</form>

<div class="absen-main">
@if (! $castingProject)
    <div class="card" style="text-align:center; color: var(--text-muted); padding: 30px 0;">Belum ada proyek dengan jadwal shooting mulai kemarin.</div>
@elseif (! $shootingDate)
    <div class="card" style="text-align:center; color: var(--text-muted); padding: 30px 0;">Proyek ini belum punya tanggal shooting.</div>
@else
    @php
        $perluValidasi = $applicants->filter(fn ($a) => $a->absen?->status_validasi === 'menunggu');
        $belumDiabsen = $applicants->filter(fn ($a) => ! $a->absen);
        $bolehKelola = auth()->user()->can('kelola', $castingProject);
    @endphp
    <label for="search-extras">Cari Extras</label>
    <input type="search" id="search-extras" placeholder="Nama atau username..."
        style="width: 100%; max-width: 320px; padding: 7px 12px; border: 1px solid var(--border-color); border-radius: 7px; margin-bottom: 10px; font-size: 16px; background: var(--bg-card); color: var(--text-primary); display: block;">
    <div class="absen-roster" role="table" aria-label="Daftar absensi extras">
    <div class="absen-roster-head" role="row"><span role="columnheader">Extras dan status</span><span role="columnheader">Foto selfie</span><span role="columnheader">Aksi</span></div>
    @forelse ($applicants as $app)
        @php
            $absen = $app->absen;
            $karakter = $app->karakter;
            $callingan = $app->jam_callingan ?: $app->castingProjectClass?->jam_callingan;
            $scene = $app->keterangan_scene ?: $app->castingProjectClass?->keterangan_scene;
        @endphp
        <div class="entity-card extras-row" role="row" id="app-{{ $app->id }}" data-nama="{{ strtolower(($app->extras->user->name ?? '').' '.($app->extras->user->username ?? '')) }}" style="scroll-margin-top: 80px;">
            <div class="absen-roster-row">
                <div role="cell" data-label="Extras dan status" style="display: flex; gap: 12px; align-items: center;">
                    @if ($app->extras->foto_profil_path)
                        <img src="{{ route('extras.media.foto', $app->extras) }}" alt="Foto" style="width: 48px; height: 48px; border-radius: 8px; object-fit: cover; border: 1px solid var(--border-color);">
                    @else
                        <div style="width: 48px; height: 48px; border-radius: 8px; background: var(--bg-secondary, #eee); display: flex; align-items: center; justify-content: center; color: var(--text-muted);">
                            <i class="ti ti-user" style="font-size: 20px;"></i>
                        </div>
                    @endif

                    <div>
                        <div class="entity-card-title">{{ $app->extras->user->username ?? '(belum isi username)' }}</div>
                        <div style="font-size: 12.5px; color: var(--text-secondary); margin-top: 2px;">
                            Peran: <strong>{{ $karakter ?: ($app->castingProjectClass->nama_kelas ?? 'Umum') }}</strong>
                            @if ($callingan)
                                · Jam panggil: <span class="badge badge-urgent">{{ $callingan }} WIB</span>
                            @endif
                            @if ($scene)
                                · Scene: <em>{{ $scene }}</em>
                            @endif
                        </div>

                        <div style="display: flex; gap: 6px; margin-top: 6px; flex-wrap: wrap; align-items: center;">
                            @if ($absen)
                                @if ($absen->status_validasi === 'menunggu')
                                    <span class="badge badge-pending">Selfie menunggu validasi</span>
                                @else
                                    <span class="badge {{ $absen->status === 'hadir' ? 'badge-aktif' : 'badge-tolak' }}">
                                        {{ $absen->status === 'hadir' ? 'Hadir' : 'Tidak Hadir' }}
                                    </span>
                                    @if ($absen->status_validasi === 'tervalidasi')
                                        <span style="font-size: var(--fs-xs); color: var(--text-muted);">divalidasi {{ $absen->divalidasiOleh?->name ?? 'staf' }}</span>
                                    @endif
                                @endif
                                <span style="font-size: var(--fs-xs); color: var(--text-muted);">dicatat {{ $absen->created_at->format('H:i') }} WIB</span>
                            @else
                                <span class="badge badge-pending">Belum diabsen</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Kolom Foto Selfie Hybrid --}}
                @if ($absen && $absen->foto_path)
                    <div role="cell" data-label="Foto Selfie" style="text-align: center; font-size: var(--fs-xs);">
                        <a href="{{ route('admin.absensi.foto', $absen) }}" target="_blank" style="display: block;">
                            <img src="{{ route('admin.absensi.foto', $absen) }}" alt="Selfie" loading="lazy" onerror="this.outerHTML='<span style=&quot;display:inline-flex;width:120px;height:120px;align-items:center;justify-content:center;border-radius:8px;background:var(--bg-card-hover);color:var(--text-muted);&quot; role=&quot;img&quot; aria-label=&quot;Foto selfie gagal dimuat&quot;><i class=&quot;ti ti-photo-off&quot; style=&quot;font-size:28px;&quot;></i></span>'" style="width: 120px; height: 120px; border-radius: 8px; object-fit: cover; border: 2px solid var(--accent, #3b82f6); background: var(--bg-card-hover);">
                        </a>
                        <span style="color: var(--text-muted);">Selfie Extras</span>
                    </div>
                @else
                    <div role="cell" data-label="Foto Selfie" class="dash-sub">Belum ada foto</div>
                @endif

                {{-- Action Buttons --}}
                <div role="cell" data-label="Aksi" class="absen-roster-actions">
                    @if ($bolehKelola)
                    @if ($absen && $absen->status_validasi === 'menunggu')
                        <div class="korlap-validasi-aksi">
                        <form method="POST" action="{{ route('admin.absensi.validasi', $absen) }}">
                            @csrf
                            <button class="btn btn-sm btn-brand btn-icon" aria-label="Setujui selfie kehadiran" title="Setujui selfie kehadiran extras"><i class="ti ti-check"></i></button>
                        </form>
                        <button type="button" class="btn btn-sm btn-danger-outline btn-icon" aria-label="Tolak selfie" title="Tolak selfie" onclick="document.getElementById('tolak-dialog-{{ $absen->id }}').showModal()"><i class="ti ti-x"></i></button>
                        </div>
                        <dialog id="tolak-dialog-{{ $absen->id }}" style="border: 1px solid var(--border-color); border-radius: 10px; padding: 0; max-width: 360px; width: 90%;">
                            <form method="POST" action="{{ route('admin.absensi.tolak', $absen) }}" style="padding: 18px;">
                                @csrf
                                <div style="font-size: 14px; font-weight: 600; margin-bottom: 8px;">Tolak selfie ini? Extras akan dicatat tidak hadir.</div>
                                <label for="alasan-{{ $absen->id }}" style="font-size: 12.5px;">Alasan penolakan <span class="wajib" aria-hidden="true">*</span></label>
                                <textarea name="alasan" id="alasan-{{ $absen->id }}" rows="3" required placeholder="Tulis alasan penolakan..." style="width: 100%; margin-bottom: 12px;"></textarea>
                                <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                    <button type="button" class="btn" onclick="this.closest('dialog').close()">Batal</button>
                                    <button type="submit" class="btn btn-danger-outline">Tolak (tidak hadir)</button>
                                </div>
                            </form>
                        </dialog>
                    @else
                        @if ($absen)
                            <button type="button" class="btn btn-sm btn-icon" aria-label="Ubah status absensi" title="Ubah status absensi" onclick="this.nextElementSibling.hidden = false; this.hidden = true;"><i class="ti ti-edit"></i></button>
                        @endif
                        <div style="display: flex; gap: 6px; flex-wrap: wrap;" @if ($absen) hidden @endif>
                            <form method="POST" action="{{ route('admin.attendance.store', $app) }}">
                                @csrf
                                <input type="hidden" name="event_shooting_date_id" value="{{ $shootingDate->id }}">
                                <input type="hidden" name="status" value="hadir">
                                <button class="btn btn-sm btn-brand btn-icon" aria-label="Tandai hadir" title="Hadir"><i class="ti ti-check"></i></button>
                            </form>
                            <x-confirm-form action="{{ route('admin.attendance.store', $app) }}" message="Tandai {{ $app->extras->user->username ?? 'extras ini' }} Tidak Hadir? Ini memengaruhi perhitungan honor.">
                                <input type="hidden" name="event_shooting_date_id" value="{{ $shootingDate->id }}">
                                <input type="hidden" name="status" value="tidak_hadir">
                                <button type="submit" class="btn btn-sm btn-danger-outline btn-icon" aria-label="Tandai tidak hadir" title="Tidak hadir"><i class="ti ti-x"></i></button>
                            </x-confirm-form>
                        </div>
                    @endif

                    <button type="button" class="btn btn-sm btn-icon" aria-label="Foto lokasi" style="margin-left: 12px;" onclick="document.getElementById('foto-dialog-{{ $app->id }}').showModal()" title="Foto onsite langsung oleh Korlap">
                        <i class="ti ti-camera"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-icon" aria-label="Catatan lapangan" title="Catatan lapangan" onclick="document.getElementById('catatan-dialog-{{ $app->id }}').showModal()"><i class="ti ti-notes"></i></button>
                    @endif
                </div>
            </div>

        {{-- Dialog Foto Korlap Onsite --}}
        <dialog id="foto-dialog-{{ $app->id }}" style="border: 1px solid var(--border-color); border-radius: 10px; padding: 0; max-width: 380px; width: 90%;">
            <form method="POST" action="{{ route('admin.attendance.store', $app) }}" enctype="multipart/form-data" style="padding: 18px;" onsubmit="var b = this.querySelector('[type=submit]'); b.disabled = true; b.textContent = 'Mengunggah…';">
                @csrf
                <input type="hidden" name="event_shooting_date_id" value="{{ $shootingDate->id }}">
                <input type="hidden" name="status" value="hadir">
                <div style="font-size: 14px; font-weight: 600; margin-bottom: 10px;">Foto Lokasi: {{ $app->extras->user->username ?? 'Extras' }}</div>
                <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px;">Foto extras di lokasi syuting sebagai bukti kehadiran untuk Client / PH. Maks. 10MB.</p>
                <input type="file" name="foto" accept="image/*" capture="environment" required style="width: 100%; margin-bottom: 12px;">
                <textarea name="catatan" rows="2" placeholder="Catatan kehadiran..." style="width: 100%; margin-bottom: 12px;"></textarea>
                <div style="display: flex; gap: 8px; justify-content: flex-end;">
                    <button type="button" class="btn" onclick="this.closest('dialog').close()">Batal</button>
                    <button type="submit" class="btn btn-brand">Simpan & Tandai Hadir</button>
                </div>
            </form>
        </dialog>

        {{-- Dialog Catatan Lapangan --}}
        <dialog id="catatan-dialog-{{ $app->id }}" style="border: 1px solid var(--border-color); border-radius: 10px; padding: 0; max-width: 360px; width: 90%;">
            <form method="POST" action="{{ route('admin.applications.catatan', $app) }}" style="padding: 18px;">
                @csrf
                <div style="font-size: 14px; font-weight: 600; margin-bottom: 10px;">Catatan Lapangan: {{ $app->extras->user->username ?? 'kandidat' }}</div>
                <label for="jenis-{{ $app->id }}">Jenis</label>
                <select name="jenis" id="jenis-{{ $app->id }}" required style="width: 100%; margin-bottom: 4px;">
                    <option value="catatan">Catatan</option>
                    <option value="sanksi">Sanksi</option>
                </select>
                <p style="font-size: var(--fs-xs); color: var(--text-muted); margin: 0 0 10px;">Catatan: info biasa. Sanksi: teguran yang tercatat di riwayat Extras dan bisa dilihat Admin; tidak mengubah status pendaftaran.</p>
                <label for="isi-{{ $app->id }}">Isi <span class="wajib" aria-hidden="true">*</span></label>
                <textarea name="isi" id="isi-{{ $app->id }}" rows="3" required style="width: 100%; margin-bottom: 12px;"></textarea>
                <div style="display: flex; gap: 8px; justify-content: flex-end;">
                    <button type="button" class="btn" onclick="this.closest('dialog').close()">Batal</button>
                    <button type="submit" class="btn btn-brand">Simpan</button>
                </div>
            </form>
        </dialog>
        </div>
    @empty
        <div class="card" style="text-align:center; color: var(--text-muted); padding: 30px 0;">Belum ada extras pada proyek ini.</div>
    @endforelse
    </div>
    <div id="search-extras-kosong" class="card" style="display: none; text-align:center; color: var(--text-muted); padding: 30px 0;">Tidak ada extras yang cocok dengan pencarian.</div>
@endif
</div>

@if ($rekap)
    <div class="card dash-perlu absen-perlu {{ $rekap['menunggu'] ? '' : 'is-aman' }}">
        <div class="card-title">
            <i class="ti ti-clipboard-list"></i> Perlu Tindakan
            @if ($rekap['menunggu'])
                <span class="badge badge-netral" style="margin-left: 8px;">{{ $rekap['menunggu'] }}</span>
            @endif
        </div>
        <div style="font-size: var(--fs-md); font-weight: 600; margin-bottom: 6px;">{{ $rekap['hadir'] }}/{{ $rekap['total'] }} hadir · {{ $rekap['menunggu'] }} menunggu</div>
        <div class="dash-sub" style="margin-bottom: 4px;">{{ $shootingDate->tanggal->translatedFormat('l, d M Y') }}</div>
        @if ($perluValidasi->isNotEmpty())
            <a href="#app-{{ $perluValidasi->first()->id }}" class="dash-row">
                <div><span class="badge badge-pending">Menunggu validasi</span> <strong>{{ $perluValidasi->count() }} selfie</strong></div>
                <span class="dash-sub">Cek <i class="ti ti-arrow-right"></i></span>
            </a>
        @endif
        @if ($belumDiabsen->isNotEmpty())
            <a href="#app-{{ $belumDiabsen->first()->id }}" class="dash-row">
                <div><span class="badge badge-netral">Belum diabsen</span> <strong>{{ $belumDiabsen->count() }} Extras</strong></div>
                <span class="dash-sub">Cek <i class="ti ti-arrow-right"></i></span>
            </a>
        @endif
        @if ($rekap['total'] === 0)
            <div class="dash-sub" role="status">Belum ada extras pada proyek ini.</div>
        @elseif ($belumDiabsen->count() === $rekap['total'])
            <div class="dash-sub" role="status">Belum ada absensi masuk (0/{{ $rekap['total'] }}).</div>
        @elseif (! $rekap['menunggu'] && $belumDiabsen->isEmpty())
            <div class="dash-aman" role="status"><i class="ti ti-circle-check"></i> Semua extras sudah tervalidasi ({{ $rekap['total'] }}/{{ $rekap['total'] }}).</div>
        @endif
    </div>
@endif

<div class="card absen-jadwal">
    <div class="card-title" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
        <span>Jadwal Shooting</span>
    </div>
    <x-navigasi-timeline :dari="$dari" :sampai="$sampai" :skala="$skala" :action="route('admin.attendance.index')" />
    <x-agenda :events="$agendaEvents" />
</div>
</div>

@push('scripts')
<script>
document.getElementById('search-extras')?.addEventListener('input', function () {
    var q = this.value.toLowerCase();
    var tampil = 0;
    document.querySelectorAll('.extras-row').forEach(function (el) {
        var cocok = el.dataset.nama.includes(q);
        el.style.display = cocok ? '' : 'none';
        if (cocok) tampil++;
    });
    var kosong = document.getElementById('search-extras-kosong');
    if (kosong) kosong.style.display = tampil ? 'none' : '';
});
</script>
@endpush
@endsection
