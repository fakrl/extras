{{-- Modal Ringkasan Proyek (Material Design 3) --}}
@props(['project', 'id' => null, 'kuota' => null, 'terisi' => null])
@php
    $modalId = $id ?? 'modal-proyek-'.$project->id;
    $tahapProyek = $project->tahap();
    $kuota = $kuota ?? $project->totalKuota();
    $terisi = $terisi ?? $project->terisiKuota();
    $ket = $project->keteranganShooting();
    $bisaKelola = auth()->user()?->isSuperAdmin() || (auth()->user()?->isAdmin() && $project->dikelolaOleh(auth()->user()));
    $pics = $pics ?? \App\Models\User::where('role', \App\Models\User::ROLE_ADMIN)->where('status', 'aktif')->orderBy('name')->get();
    $korlaps = $korlaps ?? \App\Models\User::where('role', \App\Models\User::ROLE_KORLAP)->where('status', 'aktif')->orderBy('name')->get();
    $clients = $clients ?? \App\Models\User::where('role', \App\Models\User::ROLE_CLIENT)->where('status', 'aktif')->orderBy('name')->get();
    $currentKorlap = $project->korlap();
@endphp
<dialog id="{{ $modalId }}" class="modal-proyek-dialog" data-modal-proyek>
    <div class="mp-head">
        <div>
            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                <span class="kode-proyek">{{ $project->kode_proyek }}</span>
                @if ($project->isUrgent() && $project->status === 'dibuka')
                    <span class="badge badge-urgent">Urgent</span>
                @endif
                <span class="badge {{ \App\Models\CastingProject::TAHAP_BADGES[$tahapProyek] ?? 'badge-netral' }}">
                    {{ \App\Models\CastingProject::TAHAP[$tahapProyek] ?? ucfirst((string) $tahapProyek) }}
                </span>
            </div>
            <h3 style="margin: 4px 0 0; font-size: var(--fs-lg); font-weight: 600; color: var(--text-primary); line-height: 1.3;">{{ $project->nama_produksi }}</h3>
        </div>
        <button type="button" class="btn-ikon" data-tutup-modal aria-label="Tutup" style="border: none; background: transparent; cursor: pointer; font-size: 18px; color: var(--text-muted); display: inline-flex; align-items: center; justify-content: center;"><i class="ti ti-x"></i></button>
    </div>
    <div class="mp-body">
        @if ($bisaKelola)
            <form method="POST" action="{{ route('admin.projects.pengelola', $project) }}" class="mp-form-pengelola" data-form-pengelola>
                @csrf
                @method('PATCH')
                <div class="mp-card-box" style="margin-bottom: 12px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <span class="mp-label" style="margin-bottom: 0;"><i class="ti ti-building" style="margin-right: 4px;"></i> Client / PH</span>
                        <span class="mp-save-badge" role="status" style="font-size: 11px; font-weight: 600; color: var(--text-muted);"></span>
                    </div>
                    <select name="client_id" class="mp-select" disabled data-pengelola-select>
                        <option value="">-- Belum ada Client --</option>
                        @foreach ($clients as $c)
                            <option value="{{ $c->id }}" @selected($project->client_id === $c->id)>
                                {{ $c->nama_perusahaan ? $c->nama_perusahaan . ' (' . $c->name . ')' : $c->name }}
                            </option>
                        @endforeach
                    </select>
                    @if ($project->client?->telepon)
                        <div style="color: var(--text-muted); font-size: var(--fs-xs); margin-top: 6px;"><i class="ti ti-phone" style="font-size: 11px;"></i> {{ $project->client->telepon }}</div>
                    @endif
                </div>

                <div style="margin-bottom: 12px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <span class="mp-label" style="margin-bottom: 0;"><i class="ti ti-users" style="margin-right: 4px;"></i> Tim Pengelola</span>
                        <span class="mp-save-badge" role="status" style="font-size: 11px; font-weight: 600; color: var(--text-muted);"></span>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                        <div class="mp-card-box" style="padding: 8px 12px;">
                            <div style="font-size: var(--fs-xs); color: var(--text-muted); margin-bottom: 4px;">PIC (Admin)</div>
                            <select name="admin_id" class="mp-select" disabled data-pengelola-select>
                                <option value="">-- Belum ada PIC --</option>
                                @foreach ($pics as $p)
                                    <option value="{{ $p->id }}" @selected($project->admin_id === $p->id)>
                                        {{ $p->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mp-card-box" style="padding: 8px 12px;">
                            <div style="font-size: var(--fs-xs); color: var(--text-muted); margin-bottom: 4px;">Korlap</div>
                            <select name="korlap_id" class="mp-select" disabled data-pengelola-select>
                                <option value="">-- Belum ada Korlap --</option>
                                @foreach ($korlaps as $k)
                                    <option value="{{ $k->id }}" @selected($currentKorlap?->id === $k->id)>
                                        {{ $k->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:4px;">
                    <button type="button" class="btn btn-sm btn-tonal" data-ubah-pengelola>Ubah pengelola</button>
                    <button type="submit" class="btn btn-sm btn-brand" data-simpan-pengelola hidden>Simpan</button>
                    <button type="button" class="btn btn-sm" data-batal-pengelola hidden>Batal</button>
                    <span data-status-pengelola role="status" style="font-size:12px;color:var(--text-muted);"></span>
                </div>
            </form>
            @if (request()->routeIs('super-admin.monitoring.admin') && $project->client)
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0 0 12px;">
                    @include('partials.tombol-wa', ['user' => $project->client, 'pesanWa' => "Halo {$project->client->name}, saya ".auth()->user()->name.". Saya ingin koordinasi untuk proyek {$project->nama_produksi}."])
                    @if ($project->link_grup)
                        <a href="{{ $project->link_grup }}" class="btn btn-sm btn-tonal" target="_blank" rel="noopener"><i class="ti ti-brand-whatsapp" aria-hidden="true"></i> Grup WhatsApp Proyek</a>
                    @endif
                </div>
            @endif
        @else
            <div class="mp-card-box">
                <span class="mp-label"><i class="ti ti-building" style="margin-right: 4px;"></i> Client / PH</span>
                @if ($project->client)
                    <div style="font-weight: 600; color: var(--text-primary); font-size: var(--fs-base);">{{ $project->namaClient() }}</div>
                    @if ($project->client->nama_perusahaan && $project->client->name !== $project->client->nama_perusahaan)
                        <div style="color: var(--text-secondary); font-size: var(--fs-xs); margin-top: 2px;">{{ $project->client->name }}</div>
                    @endif
                    @if ($project->client?->telepon)
                        <div style="color: var(--text-muted); font-size: var(--fs-xs); margin-top: 4px;"><i class="ti ti-phone" style="font-size: 11px;"></i> {{ $project->client->telepon }}</div>
                    @endif
                @else
                    <span class="tp-kosong">Belum ada Client</span>
                @endif
            </div>

            <div>
                <span class="mp-label"><i class="ti ti-users" style="margin-right: 4px;"></i> Tim Pengelola</span>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                    <div class="mp-card-box" style="padding: 8px 12px;">
                        <div style="font-size: var(--fs-xs); color: var(--text-muted); margin-bottom: 2px;">PIC</div>
                        <div style="font-weight: 600; color: var(--text-primary); font-size: var(--fs-sm);">{{ $project->admin?->name ?? 'Belum ada PIC' }}</div>
                    </div>
                    <div class="mp-card-box" style="padding: 8px 12px;">
                        <div style="font-size: var(--fs-xs); color: var(--text-muted); margin-bottom: 2px;">Korlap</div>
                        <div style="font-weight: 600; color: var(--text-primary); font-size: var(--fs-sm);">{{ $project->korlap()?->name ?? 'Belum ada Korlap' }}</div>
                    </div>
                </div>
            </div>
        @endif

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
            <div class="mp-card-box" style="padding: 8px 12px;">
                <span class="mp-label"><i class="ti ti-calendar" style="margin-right: 4px;"></i> Jadwal Shooting</span>
                @if ($ket)
                    <div style="font-weight: 600; color: var(--text-primary); font-size: var(--fs-sm);">{{ $project->rentangShooting() }}</div>
                    <div style="color: var(--text-muted); font-size: var(--fs-xs); margin-top: 2px;">{{ $ket }}</div>
                @else
                    <span class="tp-kosong" style="font-size: var(--fs-xs);">Belum dijadwalkan</span>
                @endif
            </div>
            <div class="mp-card-box" style="padding: 8px 12px;">
                <span class="mp-label"><i class="ti ti-user-check" style="margin-right: 4px;"></i> Pendaftar / Kuota</span>
                <div style="font-weight: 600; color: var(--text-primary); font-size: var(--fs-sm);">{{ $terisi }} / {{ $kuota }} extras</div>
                @if ($kuota > 0)
                    <div class="tp-bar" style="margin-top: 6px;"><i style="width: {{ min(100, round($terisi / $kuota * 100)) }}%;"></i></div>
                @endif
            </div>
        </div>

        @if ($project->deskripsi)
            <div>
                <span class="mp-label"><i class="ti ti-notes" style="margin-right: 4px;"></i> Deskripsi Proyek</span>
                <div class="mp-card-box" style="font-size: var(--fs-xs); color: var(--text-secondary); line-height: 1.5; max-height: 90px; overflow-y: auto; white-space: pre-wrap;">{{ $project->deskripsi }}</div>
            </div>
        @endif
    </div>
    <div class="mp-foot">
        <button type="button" class="btn btn-sm btn-tonal" data-tutup-modal>Tutup</button>
        <a href="{{ route('admin.projects.show', $project) }}" class="btn btn-sm btn-brand" style="display: inline-flex; align-items: center; gap: 6px;">Buka Halaman Proyek <i class="ti ti-arrow-right"></i></a>
    </div>
</dialog>

<style>
.mp-select {
    width: 100%;
    padding: 6px 8px;
    font-size: var(--fs-xs);
    font-weight: 600;
    color: var(--text-primary);
    background: var(--bg-card-hover, var(--bg-card));
    border: 1px solid var(--border-color);
    border-radius: var(--radius-sm);
    outline: none;
    cursor: pointer;
    transition: border-color .15s ease, background .15s ease;
}
.mp-select:hover {
    border-color: var(--accent);
}
.mp-select:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 2px rgba(13, 148, 136, .2);
}
</style>

<script>
if (!window.__modalProyekSiap) {
    window.__modalProyekSiap = true;
    document.addEventListener('click', function (event) {
        var dialog = event.target.closest('[data-modal-proyek]');
        if (!dialog) return;
        var form = dialog.querySelector('[data-form-pengelola]');
        var selects = form ? form.querySelectorAll('[data-pengelola-select]') : [];
        var status = form ? form.querySelector('[data-status-pengelola]') : null;
        function setMode(edit) {
            selects.forEach(function (sel) { sel.disabled = !edit; });
            var ubah = form.querySelector('[data-ubah-pengelola]');
            var simpan = form.querySelector('[data-simpan-pengelola]');
            var batal = form.querySelector('[data-batal-pengelola]');
            if (ubah) ubah.hidden = edit;
            if (simpan) simpan.hidden = !edit;
            if (batal) batal.hidden = !edit;
            dialog.dataset.kotor = '';
            if (status && !edit) status.textContent = '';
        }
        if (event.target.closest('[data-tutup-modal]')) {
            if (dialog.dataset.kotor === '1' && !window.confirm('Perubahan pengelola belum disimpan. Tutup tanpa menyimpan?')) return;
            dialog.close();
        }
        if (!form) return;
        if (event.target.closest('[data-ubah-pengelola]')) {
            form.querySelectorAll('[data-pengelola-select]').forEach(function (sel) { sel.dataset.awal = sel.value; });
            setMode(true);
        }
        if (event.target.closest('[data-batal-pengelola]')) {
            form.querySelectorAll('[data-pengelola-select]').forEach(function (sel) { if (sel.dataset.awal !== undefined) sel.value = sel.dataset.awal; });
            setMode(false);
        }
    });
    document.addEventListener('change', function (event) {
        var sel = event.target.closest('[data-pengelola-select]');
        if (!sel) return;
        var dialog = sel.closest('[data-modal-proyek]');
        if (dialog) dialog.dataset.kotor = '1';
        var status = dialog ? dialog.querySelector('[data-status-pengelola]') : null;
        if (status) status.textContent = 'Perubahan belum disimpan';
    });
    document.addEventListener('submit', function (event) {
        var form = event.target.closest('[data-form-pengelola]');
        if (!form) return;
        event.preventDefault();
        var dialog = form.closest('[data-modal-proyek]');
        var status = form.querySelector('[data-status-pengelola]');
        var simpan = form.querySelector('[data-simpan-pengelola]');
        if (status) status.textContent = 'Menyimpan...';
        if (simpan) simpan.disabled = true;
        fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        }).then(function (res) {
            if (!res.ok) throw new Error('gagal');
            var jam = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            if (dialog) dialog.dataset.kotor = '';
            form.querySelectorAll('[data-pengelola-select]').forEach(function (sel) { sel.disabled = true; sel.dataset.awal = sel.value; });
            var ubah = form.querySelector('[data-ubah-pengelola]');
            var batal = form.querySelector('[data-batal-pengelola]');
            if (ubah) ubah.hidden = false;
            if (simpan) { simpan.hidden = true; simpan.disabled = false; }
            if (batal) batal.hidden = true;
            if (status) status.textContent = 'Tersimpan ' + jam;
        }).catch(function () {
            if (simpan) simpan.disabled = false;
            if (status) status.textContent = 'Gagal menyimpan, coba lagi';
        });
    });
}
</script>
