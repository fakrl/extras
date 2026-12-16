@extends('layouts.app')

@section('title', 'Pilih Kandidat: ' . $castingProject->nama_produksi)

@section('content')
<div style="margin-bottom: 12px;">
    <a href="{{ route('client.reviews.index') }}" class="btn btn-sm btn-tonal" style="display: inline-flex; align-items: center; gap: 6px;"><i class="ti ti-arrow-left"></i> Daftar Proyek Review</a>
</div>

<div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 8px; margin-bottom: 14px;">
    <div>
        <span class="label-editorial-sm">Kurasi Talenta · Pilih Kandidat & Lookbook</span>
        <div class="font-editorial" style="font-size: 20px; font-weight: 600; margin-bottom: 2px;">
            {{ $castingProject->nama_produksi }}
            @if ($castingProject->kode_proyek)
                <span class="kode-proyek" style="margin-left: 6px; font-family: 'Inter', sans-serif;">{{ $castingProject->kode_proyek }}</span>
            @endif
        </div>
        <p style="color: var(--text-secondary); margin: 0; font-size: 13.5px;">Semua kandidat di proyek ini (menunggu keputusan Anda dan yang sudah diputus).</p>
        @if ($castingProject->link_grup)
            <a href="{{ $castingProject->link_grup }}" target="_blank" style="font-size: 12.5px;">Link Grup Koordinasi</a>
        @endif
    </div>
    <div class="client-review-export-actions" style="display: flex; gap: 8px; flex-wrap: wrap;">
        <a href="{{ route('client.riwayat.export.xlsx', $castingProject) }}" class="btn btn-sm">Ekspor Excel</a>
        <a href="{{ route('client.riwayat.export.pdf.viewer', $castingProject) }}" class="btn btn-sm btn-tonal"><i class="ti ti-eye"></i> Pratinjau PDF</a>
        <a href="{{ route('client.riwayat.export.pdf', $castingProject) }}" class="btn btn-sm"><i class="ti ti-download"></i> Ekspor PDF</a>
    </div>
</div>

<div style="background: var(--md-surface-container, var(--bg-card)); border-left: 4px solid var(--accent); border-radius: var(--radius-md); padding: 12px 16px; margin-bottom: 14px; display: flex; align-items: flex-start; gap: 10px;">
    <i class="ti ti-info-circle" style="font-size: 18px; color: var(--accent); margin-top: 1px;"></i>
    <div style="font-size: 13px; color: var(--text-secondary); line-height: 1.45;">
        <strong>Panduan Pemilihan:</strong> Pilih kandidat yang sesuai dengan kebutuhan produksi Anda. Kandidat yang disetujui akan langsung dijadwalkan untuk tanda tangan kontrak oleh tim Admin JBTB.
    </div>
</div>

@php
    $totalKuota = $castingProject->kuota ?: 1;
    $pctClient = min(100, round(($terpilihCount / $totalKuota) * 100));
@endphp
<div class="client-quota-banner">
    <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap; flex: 1; min-width: 260px;">
        <div>
            <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Kandidat Terpilih</div>
            <div style="font-size: 18px; font-weight: 700; color: var(--accent-strong, #15803D);">
                {{ $terpilihCount }} <span style="font-size: 13px; font-weight: 500; color: var(--text-muted);">/ {{ $castingProject->kuota }} kuota</span>
            </div>
        </div>
        <div style="min-width: 140px; flex: 1;">
            <div style="display: flex; justify-content: space-between; font-size: 11px; color: var(--text-muted); margin-bottom: 3px;">
                <span>Keterisian Kuota</span>
                <strong>{{ $pctClient }}%</strong>
            </div>
            <div style="height: 6px; background: var(--border-color); border-radius: 999px; overflow: hidden;">
                <div style="width: {{ $pctClient }}%; height: 100%; background: var(--accent, #15803D);"></div>
            </div>
        </div>
    </div>
    <div style="font-size: 12px; color: var(--text-muted);">
        <i class="ti ti-circle-check"></i> Kandidat terpilih langsung maju ke proses kontrak JBTB
    </div>
</div>

<div class="xfilter" aria-label="Filter status">
    @foreach (['' => 'Semua', 'menunggu' => 'Menunggu', 'approved' => 'Dipilih', 'rejected' => 'Ditolak'] as $val => $label)
        <a href="{{ route('client.reviews.show', array_filter(['castingProject' => $castingProject->id, 'status' => $val ?: null])) }}"
           class="btn btn-sm {{ ($statusFilter ?? '') === $val ? 'btn-brand' : '' }}">{{ $label }}</a>
    @endforeach
</div>

{{-- AU.7: Filter demografis (server-side: gender, usia) + Live Search & filter klien (ukuran baju, warna kulit) --}}
<form method="GET" action="{{ route('client.reviews.show', $castingProject) }}" class="xtoolbar">
    @if($statusFilter) <input type="hidden" name="status" value="{{ $statusFilter }}"> @endif
    <input type="search" id="filter-candidate-search" name="q" value="{{ $cari }}" class="xtoolbar-cari" placeholder="Cari username atau peran…" aria-label="Cari kandidat">
    <details class="xtoolbar-more" @if($genderFilter || $usiaMin || $usiaMax) open @endif>
    <summary class="btn btn-sm"><i class="ti ti-adjustments-horizontal"></i> Filter</summary>
    <div class="xtoolbar-more-isi">
    <select name="gender" id="filter-gender" aria-label="Gender">
        <option value="">Semua gender</option>
        <option value="laki-laki" @selected(($genderFilter ?? '') === 'laki-laki')>Laki-laki</option>
        <option value="perempuan" @selected(($genderFilter ?? '') === 'perempuan')>Perempuan</option>
    </select>
    <label for="filter-usia-min">Usia</label>
    <input type="number" name="usia_min" id="filter-usia-min" placeholder="Min" value="{{ $usiaMin ?? '' }}" style="width: 70px;">
    <input type="number" name="usia_max" id="filter-usia-max" placeholder="Max" value="{{ $usiaMax ?? '' }}" style="width: 70px;" aria-label="Usia maksimal">
    <button type="submit" class="btn btn-sm">Terapkan</button>
    @if($genderFilter || $usiaMin || $usiaMax)
        <a href="{{ route('client.reviews.show', array_filter(['castingProject' => $castingProject->id, 'status' => $statusFilter ?: null])) }}" class="btn btn-sm">Reset</a>
    @endif
    <select id="filter-ukuran-baju" aria-label="Ukuran baju">
        <option value="">Semua ukuran</option>
        <option value="S">S</option><option value="M">M</option>
        <option value="L">L</option><option value="XL">XL</option><option value="XXL">XXL</option>
    </select>
    </div>
    </details>
</form>

{{-- BA.5: filter tag (client-side, cocok salah satu) + urutkan --}}
<div class="xfilter">
    @if ($tagDicari->isNotEmpty())
        <span class="xfilter-label">Tag dicari</span>
        @foreach ($tagDicari as $tag)
            <button type="button" class="btn btn-sm gl-tag" data-tag="{{ $tag->id }}" aria-pressed="false">#{{ $tag->nama }}</button>
        @endforeach
    @endif
    <label for="gl-urut" class="xfilter-label" style="margin: 0 0 0 auto;">Urutkan</label>
    <select id="gl-urut" style="width: auto; min-height: 36px; margin: 0; padding: 4px 10px; font-size: var(--fs-sm);">
        <option value="">Terbaru</option>
        <option value="cocok">Paling cocok</option>
    </select>
</div>
@if ($tagDicari->isNotEmpty())
    <p class="xfilter-note">Menampilkan yang punya <strong>salah satu</strong> tag<span id="gl-urut-note" hidden>, diurutkan paling cocok</span></p>
@endif

<label style="margin: 0 0 10px; display: inline-flex; align-items: center; gap: 8px; min-height: 36px; cursor: pointer;">
    <input type="checkbox" id="check-all-outer"> Pilih semua yang menunggu
</label>
<div id="gl-kosong" class="card" style="display: none; text-align: center; color: var(--text-muted); padding: 24px; margin-bottom: 14px;">Tidak ada kandidat yang cocok dengan filter.</div>

<form method="POST" action="{{ route('client.reviews.review') }}" id="form-review">
    @csrf
    <input type="hidden" name="grade_client" id="hidden-grade-client">
    <input type="hidden" name="keputusan" id="hidden-keputusan">

    <div class="xgrid client-candidate-grid">
        @forelse ($applications as $app)
            @php
                $review = $app->clientReviews->first();
                $isPending = $app->status_partisipasi === 'diajukan_ke_client';
                $isApproved = in_array($app->status_partisipasi, ['lolos', 'kontrak_ditandatangani', 'selesai_produksi']) || ($review?->keputusan === 'approve');
                $badge = [$app->labelClient(), $app->badgeClass()];
                $riwayatApprove = \App\Models\ClientReview::where('client_id', auth()->id())
                    ->whereHas('projectApplication', fn($q) => $q->where('extras_id', $app->extras->id))
                    ->where('keputusan', 'approve')
                    ->count();
                $riwayatReject = \App\Models\ClientReview::where('client_id', auth()->id())
                    ->whereHas('projectApplication', fn($q) => $q->where('extras_id', $app->extras->id))
                    ->where('keputusan', 'reject')
                    ->count();
            @endphp
            @include('partials.extras-card', [
                'lookbook' => true,
                'profile' => $app->extras,
                'aplikasi' => $app,
                'badge' => $badge,
                'highlight' => $isPending,
                'check' => $isPending ? ['name' => 'application_ids[]', 'class' => 'app-checkbox'] : null,
                'lihat' => ['href' => route('client.extras.profil', $app->extras->user_id), 'data-profil-modal' => true, 'data-aksi-fungsi' => 'bukaModalKandidat', 'data-aksi-arg' => $app->id, 'data-aksi-label' => $isPending ? 'Pilih / Tolak' : 'Detail review'],
                'aksi' => $isPending ? ['label' => 'Beri keputusan', 'onclick' => "bukaModalKandidat({$app->id}, true)"] : null,
                'attrs' => [
                    'class' => 'kandidat-card' . ($isApproved ? ' talent-card-approved' : ''),
                    'data-appid' => $app->id,
                    'data-tags' => implode(' ', $app->extras->categories->modelKeys()),
                    'data-cocok' => $app->persenCocok() ?? -1,
                    'data-urut' => $loop->index,
                    'data-alias' => $app->extras->user->username ?? '-',
                    'data-foto' => $app->extras->foto_profil_path ? route('extras.media.foto', $app->extras) : '',
                    'data-video' => auth()->user()?->isAnyAdmin() && $app->extras->video_profil_path ? route('extras.media.video', $app->extras) : '',
                    'data-video-embed' => auth()->user()?->isAnyAdmin() ? ($app->extras->videoEmbedUrl() ?? '') : '',
                    'data-usia' => $app->extras->usia ?? '',
                    'data-gender' => $app->extras->genderLabel() ?? '',
                    'data-tinggi' => $app->extras->tinggi_badan ?? '',
                    'data-ukuran-baju' => $app->extras->ukuran_baju ?? '',
                    'data-warna-kulit' => $app->extras->warnaKulit() ?? '',
                    'data-pengalaman' => $app->extras->pengalamanTeks(),
                    'data-bahasa' => $app->extras->bahasa ?? '',
                    'data-karakter' => $app->castingProjectClass->nama_kelas ?? '-',
                    'data-kriteria' => $app->castingProjectClass->kriteria ?? '',
                    'data-is-pending' => $isPending ? '1' : '0',
                    'data-status' => $badge[0],
                    'data-status-class' => $badge[1],
                    'data-review-keputusan' => $review?->keputusan ?? '',
                    'data-review-grade' => $review?->grade_client ?? '',
                    'data-review-tgl' => $review ? $review->created_at->translatedFormat('d M Y') : '',
                    'data-riwayat-approve' => $riwayatApprove,
                    'data-riwayat-reject' => $riwayatReject,
                    'data-fotos' => json_encode($app->extras->fotoTambahan()->keys()->map(fn ($slot) => route('extras.media.foto-tambahan', [$app->extras, $slot]))->values()),
                ],
            ])
            <template id="mk-tags-{{ $app->id }}">@include('partials.tag-cocok', ['profile' => $app->extras, 'aplikasi' => $app])</template>
        @empty
            <div style="grid-column: 1/-1; text-align: center; color: var(--text-muted); padding: 30px 0;">
                Tidak ada kandidat.
            </div>
        @endforelse
    </div>

    <div style="margin: 12px 0; display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
        <button type="button" id="btn-bulk-reject" class="btn btn-danger-outline">Tolak Terpilih</button>
    </div>
</form>

<style>
.client-candidate-grid{grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.client-candidate-grid .xcard-body{padding:10px;gap:4px}
.client-candidate-grid .xcard-name{font-size:var(--fs-sm)}
@media(max-width:1100px){.client-candidate-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:760px){.client-candidate-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:440px){.client-candidate-grid{grid-template-columns:1fr}}
.lightbox-thumbs { display:grid; grid-template-columns: repeat(auto-fill, minmax(72px, 1fr)); gap: 6px; }
.lightbox-thumbs img { width:100%; aspect-ratio:1/1; object-fit:cover; border-radius:8px; cursor:pointer; }
</style>

<dialog id="modal-kandidat" class="xmodal" aria-labelledby="mk-alias">
    <div class="xmodal-ph" id="mk-foto-wrap">
        <img id="mk-foto" src="" alt="" style="display: none;">
        <span id="mk-foto-empty" class="xcard-inisial" aria-hidden="true"></span>
        <button type="button" class="xmodal-x" onclick="document.getElementById('modal-kandidat').close()" aria-label="Tutup"><i class="ti ti-x"></i></button>
    </div>
    <div class="xmodal-body">
        <div class="xmodal-head">
            <div style="min-width: 0;">
                <div id="mk-alias" class="xmodal-name"></div>
                <div class="xmodal-sub" style="font-style: italic; color: var(--text-muted);">Nama asli & kontak dipegang JBTB</div>
            </div>
            <span id="mk-status" class="badge"></span>
        </div>

        <div id="mk-lightbox-slot" style="margin-top: 14px;"></div>

        <div id="mk-video-wrap" style="margin-top: 12px; display: none;">
            <video id="mk-video" controls style="width: 100%; border-radius: 10px; background: #000; aspect-ratio: 16/9; display: none;"></video>
            <iframe id="mk-video-iframe" style="width: 100%; border-radius: 10px; background: #000; aspect-ratio: 16/9; border: 0; display: none;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
        </div>

        <div class="xsec">Peran dilamar</div>
        <div id="mk-karakter" style="font-size: var(--fs-base); font-weight: 600;"></div>
        <div id="mk-kriteria" style="color: var(--text-secondary); font-size: var(--fs-sm); margin-top: 4px;"></div>

        <div id="mk-tags-slot"></div>

        <div class="xsec">Fisik & kemampuan</div>
        <div id="mk-atribut" class="xkv"></div>

        <div class="xsec">Riwayat Anda dengan talent ini</div>
        <div id="mk-riwayat" style="font-size: var(--fs-sm);"></div>
    </div>
    <div id="mk-form-area"></div>
</dialog>

{{-- Shared lightbox (sibling modal-kandidat, BUKAN nested di dalamnya) --}}
<dialog id="mk-lb-dialog"
    style="border:1px solid var(--border-color); border-radius:12px; padding:0; background:#000; max-width:95vw; position:relative;"
    data-fotos="[]" data-current="0">
    <img id="mk-lb-img" src="" alt="" style="max-width:90vw; max-height:90vh; object-fit:contain; display:block;">
    <button type="button" onclick="document.getElementById('mk-lb-dialog').close()" aria-label="Tutup"
        style="position:absolute; top:8px; right:8px; background:rgba(0,0,0,.6); color:#fff; border:none; border-radius:50%; width:28px; height:28px; cursor:pointer; font-size:16px; line-height:1;">×</button>
    <button type="button" id="mk-lb-prev" aria-label="Foto sebelumnya"
        style="position:absolute; top:50%; left:8px; transform:translateY(-50%); background:rgba(0,0,0,.6); color:#fff; border:none; border-radius:50%; width:32px; height:32px; cursor:pointer; font-size:20px; line-height:1; display:none;">‹</button>
    <button type="button" id="mk-lb-next" aria-label="Foto berikutnya"
        style="position:absolute; top:50%; right:8px; transform:translateY(-50%); background:rgba(0,0,0,.6); color:#fff; border:none; border-radius:50%; width:32px; height:32px; cursor:pointer; font-size:20px; line-height:1; display:none;">›</button>
</dialog>
@endsection

@push('scripts')
<script>
(function () {
    document.getElementById('check-all-outer')?.addEventListener('change', function (e) {
        document.querySelectorAll('.app-checkbox').forEach(function (cb) { if (cb.offsetParent !== null) cb.checked = e.target.checked; });
    });

    document.getElementById('btn-bulk-reject')?.addEventListener('click', function () {
        var jumlah = Array.from(document.querySelectorAll('.app-checkbox')).filter(function (cb) { return cb.checked; }).length;
        if (!jumlah) { alert('Centang minimal 1 kandidat.'); return; }
        if (!confirm('Tolak ' + jumlah + ' kandidat terpilih? Kandidat yang ditolak tidak bisa diajukan ulang ke proyek ini.')) return;
        this.disabled = true;
        this.textContent = 'Memproses…';
        document.getElementById('hidden-grade-client').value = '';
        document.getElementById('hidden-keputusan').value = 'reject';
        document.getElementById('form-review').submit();
    });

    var dlg = document.getElementById('modal-kandidat');
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    dlg.addEventListener('close', function () {
        var v = document.getElementById('mk-video'), vi = document.getElementById('mk-video-iframe');
        if (v) { v.pause(); v.src = ''; }
        if (vi) { vi.src = ''; }
    });

    var lbDlg = document.getElementById('mk-lb-dialog');
    var lbImg = document.getElementById('mk-lb-img');
    lbDlg.addEventListener('click', function (e) { if (e.target === lbDlg) lbDlg.close(); });
    document.getElementById('mk-lb-prev').addEventListener('click', function () {
        var fotos = JSON.parse(lbDlg.dataset.fotos);
        var idx = (parseInt(lbDlg.dataset.current) - 1 + fotos.length) % fotos.length;
        lbDlg.dataset.current = idx; lbImg.src = fotos[idx];
    });
    document.getElementById('mk-lb-next').addEventListener('click', function () {
        var fotos = JSON.parse(lbDlg.dataset.fotos);
        var idx = (parseInt(lbDlg.dataset.current) + 1) % fotos.length;
        lbDlg.dataset.current = idx; lbImg.src = fotos[idx];
    });

    function openMkLb(idx) {
        var fotos = JSON.parse(lbDlg.dataset.fotos);
        lbDlg.dataset.current = idx; lbImg.src = fotos[idx]; lbDlg.showModal();
    }

    window.bukaModalKandidat = function (appId, fokusPilih) {
        var kartu = document.querySelector('[data-appid="' + appId + '"]');
        if (!kartu) return;

        document.getElementById('mk-alias').textContent = kartu.dataset.alias ? '@' + kartu.dataset.alias : '-';
        var mkStatus = document.getElementById('mk-status');
        mkStatus.className = 'badge ' + (kartu.dataset.statusClass || '');
        mkStatus.textContent = kartu.dataset.status || '';

        var foto = kartu.dataset.foto;
        var mkFoto = document.getElementById('mk-foto');
        var mkEmpty = document.getElementById('mk-foto-empty');
        var ph = kartu.querySelector('.xcard-ph');
        document.getElementById('mk-foto-wrap').style.setProperty('--h', ph ? ph.style.getPropertyValue('--h') : '140');
        mkEmpty.textContent = (kartu.querySelector('.xcard-inisial') || {}).textContent || '';
        if (foto) { mkFoto.src = foto; mkFoto.alt = 'Foto ' + (kartu.dataset.alias || ''); mkFoto.style.display = ''; mkEmpty.style.display = 'none'; }
        else { mkFoto.removeAttribute('src'); mkFoto.style.display = 'none'; mkEmpty.style.display = ''; }

        var slot = document.getElementById('mk-lightbox-slot');
        slot.innerHTML = '';
        var fotosData = [];
        try { fotosData = JSON.parse(kartu.dataset.fotos || '[]'); } catch (e) { fotosData = []; }
        lbDlg.dataset.fotos = JSON.stringify(fotosData);
        lbDlg.dataset.current = '0';
        if (fotosData.length > 0) {
            var thumbGrid = document.createElement('div');
            thumbGrid.className = 'lightbox-thumbs';
            fotosData.forEach(function (url, i) {
                var img = document.createElement('img');
                img.src = url; img.alt = 'Foto ' + (i + 1);
                img.addEventListener('click', (function (idx) { return function () { openMkLb(idx); }; })(i));
                thumbGrid.appendChild(img);
            });
            slot.appendChild(thumbGrid);
            document.getElementById('mk-lb-prev').style.display = fotosData.length > 1 ? '' : 'none';
            document.getElementById('mk-lb-next').style.display = fotosData.length > 1 ? '' : 'none';
        }

        var video = kartu.dataset.video;
        var videoEmbed = kartu.dataset.videoEmbed;
        var vWrap = document.getElementById('mk-video-wrap');
        var vEl = document.getElementById('mk-video');
        var vIframe = document.getElementById('mk-video-iframe');
        if (videoEmbed) {
            vIframe.src = videoEmbed;
            vIframe.style.display = 'block';
            vEl.src = '';
            vEl.style.display = 'none';
            vWrap.style.display = '';
        } else if (video) {
            vEl.src = video;
            vEl.style.display = 'block';
            vIframe.src = '';
            vIframe.style.display = 'none';
            vWrap.style.display = '';
        } else {
            vEl.src = '';
            vEl.style.display = 'none';
            vIframe.src = '';
            vIframe.style.display = 'none';
            vWrap.style.display = 'none';
        }

        var attrs = [
            ['Usia', kartu.dataset.usia ? kartu.dataset.usia + ' tahun' : ''],
            ['Gender', kartu.dataset.gender],
            ['Tinggi', kartu.dataset.tinggi ? kartu.dataset.tinggi + ' cm' : ''],
            ['Ukuran Baju', kartu.dataset.ukuranBaju],
            ['Warna Kulit', kartu.dataset.warnaKulit],
            ['Bahasa', kartu.dataset.bahasa],
            ['Pengalaman', kartu.dataset.pengalaman, true],
        ];
        var atEl = document.getElementById('mk-atribut');
        atEl.innerHTML = '';
        attrs.forEach(function (pair) {
            var box = document.createElement('div');
            if (pair[2]) box.className = 'full';
            var lbl = document.createElement('span'); lbl.className = 'xkv-l'; lbl.textContent = pair[0];
            var val = document.createElement('b'); val.textContent = pair[1] || '-'; if (pair[2]) val.style.whiteSpace = 'pre-line';
            box.appendChild(lbl); box.appendChild(val); atEl.appendChild(box);
        });

        var tpl = document.getElementById('mk-tags-' + appId);
        document.getElementById('mk-tags-slot').innerHTML = tpl ? tpl.innerHTML : '';
        document.getElementById('mk-karakter').textContent = kartu.dataset.karakter || '-';
        document.getElementById('mk-kriteria').textContent = kartu.dataset.kriteria || '';
        document.getElementById('mk-riwayat').textContent =
            'Pernah dipilih ' + (kartu.dataset.riwayatApprove || '0') + ' kali, ditolak ' + (kartu.dataset.riwayatReject || '0') + ' kali';

        var formArea = document.getElementById('mk-form-area');
        formArea.innerHTML = '';
        formArea.className = '';
        if (kartu.dataset.isPending === '1') {
            formArea.className = 'xmodal-foot';
            formArea.innerHTML =
                '<label for="mk-grade-select" style="flex-basis: 100%; margin: 0; font-weight: 600;">Grade Anda (wajib untuk memilih)</label>' +
                '<select id="mk-grade-select" style="flex-basis: 100%; margin-bottom: 0;">' +
                '<option value="">Pilih Grade</option>' +
                '<option value="A">A</option>' +
                '<option value="B">B</option>' +
                '<option value="C">C</option>' +
                '</select>' +
                '<div style="flex-basis: 100%; font-size: var(--fs-xs); color: var(--text-muted);">A = terbaik/paling sesuai, B = sesuai, C = cukup (cadangan).</div>' +
                '<div style="flex-basis: 100%; font-size: 11px; color: var(--text-muted);">Grade Anda ditampilkan ke Admin sebagai bahan pertimbangan, tidak mengubah fee.</div>' +
                '<button type="button" class="btn btn-danger-outline" onclick="submitSingle(' + appId + ', \'reject\')">Tolak</button>' +
                '<button type="button" class="btn btn-brand" onclick="submitSingle(' + appId + ', \'approve\')">Pilih</button>';
        } else if (kartu.dataset.reviewKeputusan) {
            var kep = kartu.dataset.reviewKeputusan;
            var grClient = kartu.dataset.reviewGrade ? ' (Grade ' + kartu.dataset.reviewGrade + ')' : '';
            formArea.className = 'xmodal-foot';
            formArea.innerHTML =
                '<div style="font-size: 13px; color: var(--text-secondary);">' +
                'Keputusan: <strong>' + (kep === 'approve' ? 'Dipilih' : 'Ditolak') + grClient + '</strong><br>' +
                '<span style="font-size: var(--fs-xs);">' + (kartu.dataset.reviewTgl || '') + '</span></div>';
        }

        dlg.showModal();
        dlg.scrollTop = 0;
        if (fokusPilih) document.getElementById('mk-grade-select')?.focus();
    };

    (function () {
        function applyDemoFilter() {
            var search = (document.getElementById('filter-candidate-search')?.value || '').toLowerCase().trim();
            var ukuran = document.getElementById('filter-ukuran-baju').value.toUpperCase();
            var tags = Array.from(document.querySelectorAll('.gl-tag[aria-pressed="true"]')).map(function (b) { return b.dataset.tag; });
            var tampil = 0;
            document.querySelectorAll('.kandidat-card').forEach(function (card) {
                var u = (card.dataset.ukuranBaju || '').toUpperCase();
                var text = (card.textContent || '').toLowerCase();
                var matchSearch = !search || text.includes(search);
                var punya = (card.dataset.tags || '').split(' ');
                var matchTag = !tags.length || tags.some(function (t) { return punya.includes(t); });
                var visible = matchSearch && matchTag && (!ukuran || u === ukuran);
                card.style.display = visible ? '' : 'none';
                if (visible) tampil++;
            });
            document.getElementById('gl-kosong').style.display = tampil || !document.querySelector('.kandidat-card') ? 'none' : '';
        }
        document.querySelectorAll('.gl-tag').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var on = btn.getAttribute('aria-pressed') !== 'true';
                btn.setAttribute('aria-pressed', on);
                btn.classList.toggle('btn-brand', on);
                applyDemoFilter();
            });
        });
        document.getElementById('gl-urut').addEventListener('change', function () {
            var key = this.value === 'cocok' ? 'cocok' : 'urut';
            var note = document.getElementById('gl-urut-note');
            if (note) note.hidden = key !== 'cocok';
            var grid = document.querySelector('.xgrid');
            Array.from(grid.querySelectorAll('.kandidat-card'))
                .sort(function (a, b) { return key === 'cocok' ? (b.dataset.cocok - a.dataset.cocok) || (a.dataset.urut - b.dataset.urut) : a.dataset.urut - b.dataset.urut; })
                .forEach(function (card) { grid.appendChild(card); });
        });
        ['filter-candidate-search', 'filter-ukuran-baju'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) { el.addEventListener('change', applyDemoFilter); el.addEventListener('input', applyDemoFilter); }
        });
    }());

    window.submitSingle = function (appId, keputusan) {
        if (keputusan === 'approve') {
            var grade = document.getElementById('mk-grade-select')?.value;
            if (!grade) { alert('Pilih grade dulu sebelum memilih kandidat.'); return; }
            document.getElementById('hidden-grade-client').value = grade;
        } else {
            if (!confirm('Tolak kandidat ini? Kandidat yang ditolak tidak bisa diajukan ulang ke proyek ini.')) return;
            document.getElementById('hidden-grade-client').value = '';
        }
        document.querySelectorAll('.app-checkbox').forEach(function (cb) { cb.checked = false; });
        var cb = document.querySelector('input[type="checkbox"][value="' + appId + '"]');
        if (cb) {
            cb.checked = true;
        } else {
            var inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'application_ids[]';
            inp.value = appId;
            document.getElementById('form-review').appendChild(inp);
        }
        document.getElementById('hidden-keputusan').value = keputusan;
        document.getElementById('modal-kandidat').close();
        document.getElementById('form-review').submit();
    };
})();
</script>
@endpush
