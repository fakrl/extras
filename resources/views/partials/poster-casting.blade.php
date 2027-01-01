{{-- Poster proyek, atau placeholder bermerek SiCasti bila belum ada poster. Param: $project, $class opsional. --}}
@if ($project->poster_path)
    <img src="{{ \App\Support\MediaDisk::publicUrl($project->poster_path) }}" alt="Poster {{ $project->nama_produksi }}" loading="lazy" class="{{ $class ?? '' }}" style="width:100%;height:100%;object-fit:cover;display:block;">
@else
    <div class="poster-placeholder {{ $class ?? '' }}" role="img" aria-label="Poster {{ $project->nama_produksi }} belum tersedia" style="width:100%;height:100%;min-height:140px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;background:var(--bg-card-hover);color:var(--text-secondary);text-align:center;padding:16px;box-sizing:border-box;">
        <span style="font-weight:800;letter-spacing:.08em;font-size:12px;text-transform:uppercase;">{{ config('brand.name') }}</span>
        <span style="font-weight:700;font-size:16px;color:var(--text-primary);">{{ $project->nama_produksi }}</span>
        <span style="font-size:12px;">Casting extras terbuka</span>
    </div>
@endif
