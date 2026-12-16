@extends('layouts.app')

@section('title', 'Jadwal Shooting')

@section('content')
<style>
.client-schedule-card { position: relative; padding: 16px 150px 16px 18px; margin-bottom: 12px; }
.client-schedule-action { position: absolute; top: 14px; right: 14px; font-weight: 500; }
@media (max-width: 560px) {
    .client-schedule-card { padding: 16px; }
    .client-schedule-action { position: static; display: inline-flex; margin-top: 10px; }
}
</style>
<div style="font-size: 16px; font-weight: 600; margin-bottom: 16px;">Jadwal Shooting</div>

@if ($projects->isEmpty())
    <div class="card" style="color: var(--text-muted);">Belum ada proyek yang ditugaskan kepada Anda.</div>
@else
    @foreach ($projects as $project)
        <div class="card client-schedule-card">
            <div style="font-size: 14.5px; font-weight: 600; margin-bottom: 8px;">{{ $project->nama_produksi }} <span class="kode-proyek">{{ $project->kode_proyek }}</span></div>
            @if ($project->shootingDates->isEmpty())
                <div style="color: var(--text-muted); font-size: 13px; margin-bottom: 8px;">Belum ada tanggal shooting.</div>
            @else
                <div style="font-size: 12.5px; color: var(--text-muted); margin-bottom: 8px;">
                    {{ $project->shootingDates->count() }} tanggal shooting
                    @php $kosong = $project->shootingDates->whereNull('lokasi')->count(); @endphp
                    @if ($kosong > 0)
                        · <span style="color: var(--color-warning, #b45309);">{{ $kosong }} belum diisi jadwal</span>
                    @endif
                </div>
            @endif
            <a href="{{ route('client.jadwal.show', $project) }}" class="btn btn-sm btn-tonal client-schedule-action">Lengkapi Jadwal</a>
            <div style="font-size: var(--fs-xs); color: var(--text-muted); margin-top: 6px;">Tanggal diisi JBTB, Anda lengkapi lokasi &amp; jam.</div>
        </div>
    @endforeach
@endif
@endsection
