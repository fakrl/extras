@props(['events', 'dari' => null, 'sampai' => null, 'skala' => null])

@php
    $grouped = collect($events)
        ->groupBy(fn ($e) => \Illuminate\Support\Carbon::parse($e->tanggal)->format('Y-m-d'))
        ->sortKeys();
    $weekStart = $dari ? \Illuminate\Support\Carbon::parse($dari)->startOfWeek() : now()->startOfWeek();
    $isWeekly = $skala === 'minggu';
@endphp

@once
@push('styles')
<style>
.agenda-tgl-label { font-size: 12.5px; font-weight: 700; color: var(--text-secondary); margin: 14px 0 6px; display: flex; align-items: center; gap: 8px; }
.agenda-tgl-label:first-child { margin-top: 0; }
.agenda-kosong { margin: 0; }
.agenda-card-row:hover { background: var(--bg-card-hover) !important; border-color: var(--accent) !important; }
.agenda-week { display: grid; grid-template-columns: repeat(7, minmax(150px, 1fr)); gap: 8px; overflow-x: auto; padding-bottom: 6px; }
.agenda-week-day { min-width: 0; min-height: 112px; padding: 8px; border: 1px solid var(--border-color); border-radius: var(--radius-md); background: var(--bg-card); }
.agenda-week-day.is-today { border-color: var(--accent); box-shadow: inset 0 0 0 1px var(--accent); }
.agenda-week-head { display:flex; align-items:baseline; justify-content:space-between; gap:4px; margin-bottom:8px; color:var(--text-secondary); font-size:11px; }
.agenda-week-head strong { color:var(--text-primary); font-size:13px; }
.agenda-project-block { display:block; width:100%; border:0; border-radius:8px; padding:7px; margin:0 0 6px; background:var(--bg-card-hover); color:var(--text-primary); text-align:left; cursor:pointer; transition:transform 180ms ease-out, box-shadow 180ms ease-out; }
.agenda-week .agenda-card-row { display:none !important; }
.agenda-project-block:hover { transform:translateY(-2px); box-shadow:0 5px 14px rgba(0,0,0,.1); }
.agenda-project-block strong { display:block; overflow-wrap:anywhere; font-size:11px; line-height:1.35; }
.agenda-project-block span { display:block; margin-top:3px; color:var(--text-muted); font-size:10px; }
.agenda-week-empty { padding:14px 4px; text-align:center; color:var(--text-muted); font-size:11px; }
@media(max-width:760px) { .agenda-week { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media(max-width:420px) { .agenda-week { grid-template-columns:1fr; } .agenda-week-day { min-height:0; } }
@media(prefers-reduced-motion:reduce) { .agenda-project-block { transition:none; } .agenda-project-block:hover { transform:none; box-shadow:none; } }
</style>
@endpush
@endonce

@if ($isWeekly)
    <div class="agenda-week" data-motion-stagger="jadwal-mingguan" aria-label="Jadwal shooting mingguan">
        @foreach (range(0, 6) as $offset)
            @php $tanggal = $weekStart->copy()->addDays($offset); $key = $tanggal->format('Y-m-d'); $hariEvents = $grouped->get($key, collect()); @endphp
            <section class="agenda-week-day {{ $tanggal->isToday() ? 'is-today' : '' }}" aria-label="{{ $tanggal->translatedFormat('l, d F') }}">
                <div class="agenda-week-head"><span>{{ $tanggal->translatedFormat('D') }}</span><strong>{{ $tanggal->format('d') }}</strong></div>
                @forelse ($hariEvents as $e)
                    @php $modalId = 'modal-agenda-'.($e->id ?? $loop->index); $jam = !empty($e->jam_mulai) ? substr($e->jam_mulai, 0, 5) : null; @endphp
                    <button type="button" class="agenda-project-block" data-motion-stagger-item onclick="document.getElementById('{{ $modalId }}').showModal()" aria-label="{{ $e->nama_produksi }}, {{ $jam ?: 'jadwal shooting' }}">
                        <strong>{{ $e->nama_produksi }}</strong>
                        <span>{{ $jam ?: 'Jadwal shooting' }}@if (!empty($e->lokasi)) · {{ $e->lokasi }}@endif</span>
                    </button>
                    @include('components.agenda-item', ['e' => $e, 'tanggalCarbon' => $tanggal, 'itemIndex' => $offset.'-'.$loop->index])
                @empty
                    <div class="agenda-week-empty">Belum ada jadwal</div>
                @endforelse
            </section>
        @endforeach
    </div>
@else
    <div class="agenda">
        @forelse ($grouped as $tanggal => $daftar)
            @php $t = \Illuminate\Support\Carbon::parse($tanggal); @endphp
            <div class="agenda-tgl-label">
                <span>{{ $t->translatedFormat('l, d F Y') }}</span>
                @if ($t->isToday())<span class="badge badge-aktif">Hari ini</span>@endif
            </div>
            @foreach ($daftar as $e)
                @include('components.agenda-item', ['e' => $e, 'tanggalCarbon' => $t, 'itemIndex' => $loop->parent->index . '-' . $loop->index])
            @endforeach
        @empty
            <p class="dash-sub agenda-kosong">Tidak ada kegiatan di periode ini.</p>
        @endforelse
    </div>
@endif
